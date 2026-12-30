# Meta Pixel + Free Server-Side Tracking Skill

A complete, live-tested system for setting up Meta Pixel + server-side
(Conversions API) tracking on a WooCommerce COD store — **100% free**
(no Stape, no paid server GTM container), from creating the pixel in
Events Manager to final live verification, in one pass.

## What you get

- **Browser + Server event pairs** through one web GTM container:
  PageView, ViewContent, AddToCart, InitiateCheckout, Lead —
  deduplicated with shared `event_id`s.
- **COD-correct funnel**: order placed = **Lead** (not Purchase);
  **Purchase** is sent server-side only when the order status becomes
  **Completed** in WordPress.
- **Advanced Matching 9/9**: email, phone, first/last name, city, state,
  postcode, country, external ID — captured from checkout fields and
  hashed (SHA-256) before sending.
- **Free Cloudflare Worker** as the CAPI forwarder. The Meta access token
  stays in a Cloudflare secret — never in browser code.

## Contents

| File | Purpose |
|---|---|
| `SKILL.md` | The full step-by-step playbook (for an AI agent or a human) |
| `skill.yaml` | Skill descriptor (name/title/description) |
| `templates/gtm-import-template.json` | Ready GTM container import — replace `__PIXEL_ID__` + `__WORKER_URL__` |
| `templates/cloudflare-worker.js` | Cloudflare Worker code — paste & deploy |
| `templates/order-completed-purchase.php` | WPCode snippet — Purchase on order Completed |

## Quick start

1. Create the dataset/pixel in Meta Events Manager, connect the ad account,
   turn Automatic Advanced Matching ON.
2. Create a GTM web container, install it on the site, import the template
   (fill in Pixel ID + Worker URL), Preview-test, publish.
3. Deploy the Cloudflare Worker; set `META_PIXEL_ID`, `META_ACCESS_TOKEN`
   (secret), `WEBHOOK_SECRET` (secret), `TEST_EVENT_CODE` (testing only).
4. Install the WPCode snippet (fill in Worker URL + webhook secret).
5. Verify in Test Events: Lead on order, one server Purchase on Completed.
6. Go live: delete `TEST_EVENT_CODE` in Cloudflare and click **Deploy**.

Full detail, warnings explained, and troubleshooting notes are in `SKILL.md`.

## Requirements

WooCommerce store · Meta business portfolio + ad account · Google Tag
Manager · free Cloudflare account · WPCode (or any snippet plugin).

## License

Choose before publishing/selling: add a `LICENSE` file (e.g. MIT for
open source, or your own commercial terms for paid distribution).
