<?php
/**
 * Site: send Meta Purchase (server-side) only when an order is Completed.
 * Install via WPCode as a PHP snippet, run everywhere.
 * Before activating, replace __WEBHOOK_SECRET__ with the same
 * secret saved in the Cloudflare Worker as WEBHOOK_SECRET.
 */
add_action('woocommerce_checkout_create_order', function ($order) {
    if (isset($_COOKIE['_fbp'])) $order->update_meta_data('_site_fbp', sanitize_text_field(wp_unslash($_COOKIE['_fbp'])));
    if (isset($_COOKIE['_fbc'])) $order->update_meta_data('_site_fbc', sanitize_text_field(wp_unslash($_COOKIE['_fbc'])));
    $order->update_meta_data('_site_ip', isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '');
    $order->update_meta_data('_site_ua', isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '');
});

add_action('woocommerce_order_status_completed', function ($order_id) {
    $order = wc_get_order($order_id);
    if (!$order || $order->get_meta('_site_purchase_sent')) return;

    $contents = [];
    $content_ids = [];
    $num_items = 0;
    foreach ($order->get_items() as $item) {
        $qty = $item->get_quantity();
        $num_items += $qty;
        $content_ids[] = (string) $item->get_product_id();
        $contents[] = [
            'id' => (string) $item->get_product_id(),
            'quantity' => $qty,
            'item_price' => $qty ? (float) $item->get_total() / $qty : 0,
        ];
    }

    $name = trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
    $parts = preg_split('/\s+/', $name);
    $payload = [
        'event_id' => 'site_purchase_order_' . $order_id,
        'event_source_url' => 'https://site.com/checkout/',
        'user_data' => [
            'em' => $order->get_billing_email(),
            'ph' => $order->get_billing_phone(),
            'fn' => $parts[0] ?? '',
            'ln' => count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '',
            'ct' => $order->get_billing_city(),
            'st' => $order->get_billing_state(),
            'zp' => $order->get_billing_postcode(),
            'country' => strtolower($order->get_billing_country() ?: 'BD'),
            'external_id' => 'site_order_' . $order_id,
            'fbp' => $order->get_meta('_site_fbp'),
            'fbc' => $order->get_meta('_site_fbc'),
            'client_ip_address' => $order->get_meta('_site_ip'),
            'client_user_agent' => $order->get_meta('_site_ua'),
        ],
        'custom_data' => [
            'value' => (float) $order->get_total(),
            'currency' => $order->get_currency(),
            'content_ids' => $content_ids,
            'contents' => $contents,
            'content_type' => 'product',
            'num_items' => $num_items,
            'order_id' => (string) $order_id,
        ],
    ];

    $res = wp_remote_post('__WORKER_URL__/order-completed', [
        'timeout' => 15,
        'headers' => [
            'Content-Type' => 'application/json',
            'X-Site-Secret' => '__WEBHOOK_SECRET__',
        ],
        'body' => wp_json_encode($payload),
    ]);

    if (!is_wp_error($res) && wp_remote_retrieve_response_code($res) === 200) {
        $order->update_meta_data('_site_purchase_sent', current_time('mysql'));
        $order->save();
    }
});
