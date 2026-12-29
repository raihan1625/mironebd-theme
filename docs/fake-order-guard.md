# Fake Order Guard + Courier Check — ops guide (v1.7.5)

Why this exists: ad campaigns attract click-farm and bot traffic that
POSTs straight at the public order endpoints (`admin-post.php` Quick
Order, the WC checkout). PixelYourSite was never the cause — it cannot
create orders — and removing it does not stop bots. The guard blocks
them at order creation, which also keeps fake Purchases out of the CAPI
pipeline (fake orders poisoned Meta optimization as well).

## Layers (Customize > Fake Order Guard)

| Layer | Setting | Default | Notes |
|-------|---------|---------|-------|
| IP rate limit | `mironebd_guard_ip_max` / `mironebd_guard_ip_window` | 5 / 60 min | Counts every submit. BD mobile CGNAT means real buyers share IPs — do not set below ~3. |
| JS-presence token | `mironebd_guard_jstoken` | ON | Hidden `ct_ts` filled by `main.js`; headless POSTs arrive empty. Blocks JS-off visitors — acceptable tradeoff, disable to relax. |
| Junk patterns | always on | — | Repeated-digit phones (`01777777777`), names with no letters (Bangla-safe `\p{L}`). |
| Phone+product window | `mironebd_guard_phone_hours` | 6 h | Same phone re-ordering the same product inside the window = resubmit. QO: redirected to the EXISTING order's thankyou (idempotent). Checkout: error notice. Cancelled/failed orders do not count. 0 = off. |

- Blocked attempts increment `ct_guard_blocked` — shown on
  `WooCommerce > Order Statuses` footer.
- Failure UX (v1.7.2+): honeypot bounces silently (bots only). Rate-limit,
  JS-token and junk failures redirect `?qo=error` with a merchant-editable
  message (`busy`/`reload`/default) + prefilled fields — real buyers on
  shared CGNAT IPs or stale cached pages see what to do instead of a form
  that "does nothing". The error URL also busts the stale cached page.
- If QO appears dead right after a deploy: LiteSpeed **Purge All** — old
  cached product pages lack the `ct_ts` field and will fail the token
  check until the cache refreshes.
- QO rejections bounce silently (like the honeypot) — bots learn nothing.
- The checkout hook is `woocommerce_checkout_process` — failures become
  `wc_add_notice` errors and never create an order.

## Courier Check (WooCommerce > Courier Check)

- Configure Steadfast API key + secret in `Customize > Courier Check`
  (portal API settings). Without keys the module hides its surfaces.
- Orders list → "Delivery record" column: cached badge, or a **Check**
  button that calls the API on demand (a page of orders never fires 20
  API calls). Order edit screen shows an auto-loading metabox.
- Results cache `mironebd_courier_cache_hours` (default 24) per phone —
  repeat views are instant and rate-limit friendly.
- Badge: `delivered/total` + ratio; ≥70% green, 40–69% amber, <40% red,
  "No record" for new customers — a null record is NOT a verdict.
- Provider-pluggable via `custom_theme_courier_providers` — another
  courier can be added without touching the admin UI.

## Abandoned → Processing recovery

- `WooCommerce > Abandoned` rows now capture structured product data,
  UTM attribution and `_fbp`/`_fbc` cookies (schema v2+).
- **Phone dedupe (v1.7.5):** the same normalized phone retrying inside
  48h updates ONE pending row — `attempts` counts the retries (a "Sojol
  ×13" storm becomes one row) and `meta.history` keeps the last 5
  `{name, address, ts}` snapshots, shown as "Earlier tries:" under the
  address. The trail is the evidence — keep it before judging:
  - **Real customer retrying:** fields CHANGE across attempts (address
    gets shorter/sloppier, typos appear) — frustration, not automation.
  - **Bot spam:** identical payload resent verbatim, junk/sequential
    names, address never varies.
  - The phone call remains the final verdict — courier ratio is a risk
    hint, never proof (60% is a passing customer, not a fraudster).
- **Delivery record column:** the same courier Check button / cached
  badge as the orders list — score the lead BEFORE spending a call.
- **Lead status select:** per-row dropdown populated from
  `cf_order_statuses` (follow up, phone call done…) — stored in
  `meta.lead_status`, so the row stays pending and recoverable.
- **Send to Processing** creates a real COD order in `processing`,
  marks the lead converted (matched by session AND by billing phone —
  deduped rows keep the first session key), keeps the original ad
  attribution on the order, and fires
  `woocommerce_checkout_order_processed` — the CAPI Purchase attributes
  the recovery to the ad that brought the lead.
- Recovered orders show a green **Recovered** badge in the Source column
  (filter dropdown includes it).
- Rows captured before v1.7.0 show "No product data" — create manually.

## Retry floods ≠ bots — reading the IP limit

- An IP-hit spike alone does not prove a bot. BD mobile CGNAT puts many
  real buyers on one IP, and a frustrated shopper whose address keeps
  failing validation burns attempts fast — every retried submit counts
  against the same transient.
- 3/hr is aggressive: a real buyer who mistypes twice, gets bounced,
  retries and hits "busy" now sees the message + the store phone
  (v1.7.5) so they can call instead of vanishing. 5/hr is the safer
  floor; do not go below 3 — shared IPs would block strangers.
- Bots rotate IPs anyway, so the IP cap never fully stops them — the
  phone+product window, junk patterns and Courier Check are the layers
  that actually catch repeat offenders.

## What this does NOT stop

- Human click-farm fraud placed through a real browser — phone-call
  confirmation remains the last line. Courier Check exists exactly to
  score those calls.
- Bots that run full JS and rotate IPs/phones below the limits —
  consider Cloudflare Bot Fight Mode at the edge, or an OTP gateway
  (future option) if volume justifies it.
