# Meta Pixel + Free Server-Side Tracking — Topu's Final System

This is the FINAL, verified system built and tested on mayabon.com on 2026-12-31
and approved by Topu ("এটা হচ্ছে আমার final server side tracking"). For any new
client/website, run this whole process in ONE pass, start to finish, without
making Topu give revisions. Do not redesign it. Only adapt names/IDs/URLs.

## The final architecture (do not change)

- **Browser + Server pairs** for every funnel event, sent through ONE web GTM
  container. No separate server GTM container, no paid Stape.
- Separate tag per event (Topu rejected a single funnel tag). Server tags are
  named with **SS** prefix, browser tags with **FB** prefix:
  - `FB - PageView` / `SS - PageView` — All Pages
  - `FB - ViewContent` / `SS - ViewContent` — CE `view_item`
  - `FB - AddToCart` / `SS - AddToCart` — CE `add_to_cart` **AND** Click trigger
    "Click Text contains ADD TO CART" (custom buttons often fire no dataLayer
    event — this click trigger is mandatory, learned the hard way)
  - `FB - InitiateCheckout` / `SS - InitiateCheckout` — CE `begin_checkout`
  - `FB - Lead` / `SS - Lead` — CE `purchase` (WooCommerce dataLayer event name
    stays `purchase`; the Meta event sent on order placement is **Lead**)
- **COD rule (Topu's decision): order placed = Lead, NOT Purchase.**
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
- Tracking code must NEVER affect website design or anything else (Topu's
  explicit rule). Do not add checkout fields or change UX without his approval.
- If anything needs changing or an error appears: **tell Topu BEFORE changing**
  (his explicit instruction, 2026-12-31). Report first, change after his yes —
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

Topu's requirement: the WHOLE thing in one pass, from creating the pixel in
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
   (secret — client/Topu pastes it himself; open the exact settings page ready
   for him), `WEBHOOK_SECRET` (secret), `TEST_EVENT_CODE` (variable, only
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
   alone does nothing until Deploy). Confirm with Topu before this step if he
   is still testing. While the test code exists, server events go only to Test
   Events, not live data.
7. Report short: what was set up, test evidence, anything deferred.

## Known warnings — explain, don't panic, don't fix unasked

- "content_id is not matching any catalog" — no Meta catalog connected yet;
  normal tracking still works; catalog/dynamic ads need a catalog with the
  same WooCommerce IDs. Topu deferred this on Mayabon; ask per client.
- "content_id null / 0" — from Meta's automatic SubscribedButtonClick, not the
  custom tags.
- "Pixel runs inside embedded frame" / "Set up events" suggestion — GTM
  limitation / Meta promoting its no-code tool; ignore, events are set up.
- Duplicate rows with same event_id (Browser/Server, or repeated) showing
  "Deduplicated" — Meta counts one. Fine.
- Purchase showing only Server — correct by design (see COD rule).

## Working rules with Topu

- He may direct the work in his PC Chrome (explicit exception to the usual
  Muse-browser rule) — follow where he says for that task. Never open his
  Gmail for tracking work.
- Carry the whole setup through in one go; don't ask permission repeatedly.
  Ask only for: token paste, a genuine decision, or a change/error found
  mid-work (report before changing).
- Keep status short, keep acting, make progress visible in Chrome. If a page
  won't load, refresh it. If input is blocked because he's using mouse/
  keyboard, say what click is blocked and wait.
- Never record or repeat: access tokens, webhook secrets, customer personal
  data from checkout. Test orders: don't cancel/modify unless he asks.
- DNS move to Cloudflare (first-party `tracking.<domain>`) is OPTIONAL later
  and needs his explicit approval; `workers.dev` endpoint is the default.

## Update 2027-01-01 — TikTok mirror system + ALL fixes (Topu: keep skill updated with every fix)

TikTok was added 2027-01-01 mirroring Facebook exactly: browser + server pairs
in the SAME GTM container, free Cloudflare Worker (`<client>-tiktok`), order
placed = **Lead**, order Completed = server-only **Purchase**. Verified live on
mayabon.com; both Workers' TEST_EVENT_CODE deleted 2027-01-01 evening, so
browser + server events are now real/live data.

TikTok templates (in `templates/`):
- `gtm-tiktok-import-template.json` — latest container state. Replace
  `__TIKTOK_PIXEL_ID__`, `__TIKTOK_WORKER_URL__`, `__WORKER_URL__` (Meta).
- `tiktok-cloudflare-worker.js` — paste in Quick Edit, deploy.
  Vars/secrets: `TIKTOK_PIXEL_ID`, `TIKTOK_ACCESS_TOKEN` (secret, Topu pastes),
  `WEBHOOK_SECRET` (secret), `TEST_EVENT_CODE` only while testing.
- `tiktok-order-completed-purchase.php` — WPCode snippet; replace
  `__TIKTOK_WORKER_URL__` + `__WEBHOOK_SECRET__`. Saves ttclid/_ttp/IP/UA at
  checkout, sends Purchase once on Completed.

TikTok setup rules / fixes learned (apply from the start, don't rediscover):
1. TikTok wizard base tag loads pixel only — REMOVE `ttq.page()` (duplicate
   PageView, breaks event_id dedup). Wizard event tag using `{{Event}}` must
   stay PAUSED (it would send Purchase on order placement).
2. Controlled pairs: `TT -`/`SS - TT` PageView, ViewContent, AddToCart,
   InitiateCheckout, Lead (Lead triggered by WooCommerce `purchase` dataLayer
   event, sending Lead, never Purchase).
3. Phone MUST be E.164 before hashing: strip non-digits, BD `01…` → `+8801…`,
   send only valid `+8801[3-9]…`, otherwise omit. Worker validates same.
4. Advanced matching parity with Facebook: browser `ttq.identify()` with
   email, E.164 phone, external_id, first/last name, city, state, country,
   zip when available; server user_data hashed email/phone/external_id/
   first/last/zip + plain city/state/country + `ttclid` + `ttp` + IP + UA.
   TikTok equivalents of FBC/FBP: `ttclid` (click ID, persist from URL to
   localStorage) and `_ttp` cookie.
5. Value/content_id: contents ONLY when item has real content_id;
   value/currency ONLY when value > 0. Never force `value: 0` on PageView
   (caused "Purchase value is invalid" + malformed contents).
6. AddToCart per-click event ID: do NOT reuse the 3s-cached Facebook event-ID
   variable for TikTok AddToCart — two clicks within 3s share one ID and
   TikTok deduplicates them into one event. Use dedicated
   `JS - TT Event ID - AddToCart` with 700ms pairing window: browser+server
   of one click share ID, separate clicks get different IDs. Test with TWO
   Add to Cart clicks (Topu's rule).
7. Browser `TT - AddToCart`: call `ttq.track('AddToCart',…)` WITHOUT a
   preceding `ttq.identify()` in that tag (identify before track delayed/
   lost the browser event; advanced matching still arrives via other browser
   events + server user_data). GTM V16, verified tag fires.
8. Facebook FBC: every SS tag reads `_fbc` cookie; if absent but URL has
   `fbclid`, construct `fb.1.<timestamp>.<fbclid>`; send fbp+fbc in
   user_data; Worker forwards both; Completed-Purchase snippet saves
   _fbp/_fbc to order meta. No FBC on a non-ad visit is normal.
9. Go-live = delete TEST_EVENT_CODE from BOTH Workers (Meta + TikTok) and
   Deploy each. Browser events are real even during testing; only server
   copies are test-only while the code exists.
10. Google Search Console HTML-tag verification via WPCode Global Header
    meta tag is tracking-safe; do NOT change GTM4WP container placement
    (footer) just for Search Console — it risks the tracking setup.
