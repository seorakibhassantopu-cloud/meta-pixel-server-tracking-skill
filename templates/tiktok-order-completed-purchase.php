// Site TikTok Purchase on Order Completed - server only, COD rule
add_action('woocommerce_checkout_create_order', function($order) {
    foreach (['_site_ttclid'=>'site_ttclid','_site_ttp'=>'_ttp'] as $meta=>$cookie) {
        if (!empty($_COOKIE[$cookie])) $order->update_meta_data($meta, sanitize_text_field(wp_unslash($_COOKIE[$cookie])));
    }
    if (!empty($_GET['ttclid'])) $order->update_meta_data('_site_ttclid', sanitize_text_field(wp_unslash($_GET['ttclid'])));
    $order->update_meta_data('_site_tt_ip', isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '');
    $order->update_meta_data('_site_tt_ua', isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '');
});
add_action('woocommerce_order_status_completed', function($order_id) {
    $order = wc_get_order($order_id);
    if (!$order || $order->get_meta('_site_tt_purchase_sent')) return;
    $contents = [];
    foreach ($order->get_items() as $item) {
        $qty = max(1, (int)$item->get_quantity());
        $contents[] = ['content_id'=>(string)$item->get_product_id(),'content_type'=>'product','quantity'=>$qty,'price'=>round(((float)$item->get_total())/$qty,2)];
    }
    $payload = [
        'event_name'=>'Purchase',
        'event_id'=>'site_tt_purchase_order_'.$order_id,
        'event_source_url'=>home_url('/'),
        'user_data'=>[
            'em'=>$order->get_billing_email(),
            'ph'=>$order->get_billing_phone(),
            'external_id'=>'site_order_'.$order_id,
            'ttclid'=>$order->get_meta('_site_ttclid'),
            'ttp'=>$order->get_meta('_site_ttp'),
            'ip'=>$order->get_meta('_site_tt_ip'),
            'ua'=>$order->get_meta('_site_tt_ua'),
        ],
        'custom_data'=>[
            'contents'=>$contents,
            'content_type'=>'product',
            'value'=>(float)$order->get_total(),
            'currency'=>$order->get_currency(),
            'order_id'=>(string)$order_id,
        ],
    ];
    $res = wp_remote_post('__TIKTOK_WORKER_URL__/order-completed', [
        'timeout'=>15,
        'headers'=>['Content-Type'=>'application/json','X-Site-Secret => '__WEBHOOK_SECRET__'],
        'body'=>wp_json_encode($payload),
    ]);
    if (!is_wp_error($res) && wp_remote_retrieve_response_code($res) === 200) {
        $order->update_meta_data('_site_tt_purchase_sent', current_time('mysql'));
        $order->save();
    }
});
