# Meta Pixel + Free Server-Side Tracking — Final System

A complete, verified Meta Pixel + free server-side (Conversions API) tracking
system for WooCommerce COD stores, built and live-tested end to end. For any
new client/website, run this whole process in ONE pass, start to finish.
Do not redesign it. Only adapt names/IDs/URLs.

## The final architecture (do not change)

- **Browser + Server pairs** for every funnel event, sent through ONE web GTM
  container. No separate server GTM container, no paid Stape.
- Separate tag per event (a single funnel tag is not used a single funnel tag). Server tags are
  named with **SS** prefix, browser tags with **FB** prefix:
  - `FB - PageView` / `SS - PageView` — All Pages
  - `FB - ViewContent` / `SS - ViewContent` — CE `view_item`
  - `FB - AddToCart` / `SS - AddToCart` — CE `add_to_cart` **AND** Click trigger
    "Click Text contains ADD TO CART" (custom buttons often fire no dataLayer
    event — this click trigger is mandatory, learned the hard way)
  - `FB - InitiateCheckout` / `SS - InitiateCheckout` — CE `begin_checkout`
  - `FB - Lead` / `SS - Lead` — CE `purchase` (WooCommerce dataLayer event name
    stays `purchase`; the Meta event sent on order placement is **Lead**)
- **COD rule (the COD rule): order placed = Lead, NOT Purchase.**
  **Purchase is sent only when the order status becomes Completed** in
  WordPress (not Processing). Purchase is **server-only** — the customer is not
  on the site when the order is completed, so there is no browser copy. That is
  correct, not an error. One server Purchase is enough for Meta.
- Browser and server copies of the same event share ONE `event_id`
  (event-specific ID variables, cached 3s by event name + pathname) so Meta
  deduplicates. Different event types must never share an ID.
- SS tags POST JSON to a **free Cloudflare Worker**, which hashes user data
  (SHA-256), adds IP/user-agent, and forwards to Meta CAPI (Graph API v21.0).
  The Meta access token lives ONLY as a Cloudflare secret — never in GTM,
  browser code, chat, or memory.
- **Advanced Matching target: 9/9** — em, ph, fn, ln, ct, st, zp, country,
  external_id, captured by the `JS - FB Advanced Matching JSON` variable:
  label-based checkout-field scanning (ID/name/placeholder/autocomplete/label
  text), dataLayer scan, full-name split, BD city/district parsing from the
  delivery address, 4-digit postcode extraction, BD phone `01…` → `88…`,
  country default `bd`, persisted external_id. Turn ON "Automatic advanced
  matching" in Events Manager Settings too.
- Tracking code must NEVER affect website design or anything else. Do not add checkout fields or change UX without his approval.
- If anything needs changing or an error appears: **tell the client BEFORE changing**.
  Report first, change after their yes —
  except inside this playbook's own steps.

## Templates in this skill (use them, don't rewrite from scratch)

`templates/` beside this file:
- `gtm-import-template.json` — full GTM container import (10 tags, triggers,
  variables). Replace `__PIXEL_ID__` and `__WORKER_URL__`, rename `site_`
  prefixes to the client's slug if desired, then import into GTM with
  **Overwrite**, Preview-test, publish.
- `cloudflare-worker.js` — the Worker. Paste into Cloudflare Quick Edit, deploy.
  Normal POST `/` forwards the given `event_name`; POST `/order-completed`
  forces Purchase and requires header `X-Site-Secret` = `WEBHOOK_SECRET`.
- `order-completed-purchase.php` — WPCode PHP snippet. Replace
  `__WORKER_URL__` and `__WEBHOOK_SECRET__` (generate a fresh secret per site;
  same value in Worker secret + snippet; never record it in chat/memory).
  Saves `_fbp/_fbc/IP/UA` to order meta at checkout, sends Purchase once on
  Completed (guarded by `_site_purchase_sent` meta), with value, currency,
  content_ids, contents, num_items, order_id, hashed customer data.

## One-pass setup order — from scratch, start to finish

The WHOLE thing in one pass, from creating the pixel in
Events Manager to the final live verification — not just templates. Assume
nothing exists yet for a new client and build every layer:

0. **Intake (ask once, together)**: client/site URL, business portfolio,
   ad account, WordPress/WooCommerce admin access, GTM account, Cloudflare
   account. Confirm where to work (Muse browser vs his PC Chrome).
1. **Meta dataset/pixel from scratch**: Events Manager → Connect data →
   create dataset/pixel named for the client in their business portfolio,
   connect it to their ad account (verify "connected successfully"), note the
   pixel ID. Leave the portfolio-wide automatic CAPI checkbox UNCHECKED
   (manual setup, no duplicates). In dataset Settings turn Automatic Advanced
   Matching ON (also first-party cookies / detailed page info ON).
2. **GTM from scratch**: create web container (country Bangladesh, named for
   the site), install on the site (GTM4WP on WooCommerce: Track e-commerce +
   cart/customer/order data layer ON; verify container ID on site). Import
   the template with pixel ID + worker URL filled in, Preview-test every tag,
   publish.
3. **Cloudflare Worker** (free): create worker `<client>-capi`, paste template,
   deploy. Variables/secrets: `META_PIXEL_ID` (variable), `META_ACCESS_TOKEN`
   (secret — the account owner pastes it; open the exact settings page ready
   for them), `WEBHOOK_SECRET` (secret), `TEST_EVENT_CODE` (variable, only
   during testing).
4. **WordPress snippet**: WPCode PHP snippet from template, activate, confirm
   homepage still loads (HTTP 200) and design is untouched.
5. **Test in Events Manager → Test Events** (Clear activity first):
   - Product view → ViewContent Browser + Server deduplicated
   - Add to cart → AddToCart fires (check the named tag, not just Pixel Helper)
   - Checkout → InitiateCheckout with correct value/currency/content_ids
   - Place COD order → **Lead** Browser + Server, NO Purchase
   - Change order to Completed → **one Server Purchase**, correct value
   - Check advanced-matching keys (name/phone/email/address) actually arrive
6. **Go live**: delete `TEST_EVENT_CODE` in Cloudflare → **Deploy** (delete
   alone does nothing until Deploy). Confirm with the client before this step if they
   are still testing. While the test code exists, server events go only to Test
   Events, not live data.
7. Report short: what was set up, test evidence, anything deferred.

## Known warnings — explain, don't panic, don't fix unasked

- "content_id is not matching any catalog" — no Meta catalog connected yet;
  normal tracking still works; catalog/dynamic ads need a catalog with the
  same WooCommerce IDs. Ask the client.
- "content_id null / 0" — from Meta's automatic SubscribedButtonClick, not the
  custom tags.
- "Pixel runs inside embedded frame" / "Set up events" suggestion — GTM
  limitation / Meta promoting its no-code tool; ignore, events are set up.
- Duplicate rows with same event_id (Browser/Server, or repeated) showing
  "Deduplicated" — Meta counts one. Fine.
- Purchase showing only Server — correct by design (see COD rule).

## Working rules

- Carry the whole setup through in one go; don't ask permission repeatedly.
  Ask only for: token paste, a genuine decision, or a change/error found
  mid-work (report before changing).
- Keep status short and make progress visible. If a page won't load, refresh.
- Never record or repeat: access tokens, webhook secrets, or customer
  personal data from checkout. Don't cancel/modify test orders unasked.
- DNS move to Cloudflare (first-party `tracking.<domain>`) is OPTIONAL later
  and needs explicit approval; the `workers.dev` endpoint is the default.
