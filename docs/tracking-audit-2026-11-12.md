# Tracking audit — 2026-11-12

Full-theme audit for the Meta-ads regression the owner reported ("tracking
issue hocche, ads result kharap"). Scope: every file under `mironebd/`,
`functions.php`, `assets/js/main.js`. Live stack context supplied by owner:
**PixelYourSite (PYS) plugin active + Meta Conversions API enabled.**

## Verdict

The theme skeleton is healthy — this is NOT a broken-hooks case. The real
problem is **event duplication**: the theme fires its own
`fbq`/`gtag`/`dataLayer` events for Quick Orders **without `eventID`**, while
PixelYourSite fires its own deduped browser + CAPI events for the same
orders. Meta cannot merge an event that has no `event_id` → every Quick
Order Purchase and AddToCart is counted (at least) twice, and
order-received page reloads fire again.

## Confirmed healthy — do NOT "fix" (future agents: preserve)

| Pattern | Evidence |
|---------|----------|
| `wp_head()` / `wp_body_open()` / `wp_footer()` / `body_class()` | `header.php:17-20`, `footer.php:158` |
| Zero `woocommerce/` template overrides — all hooks | `inc/woocommerce.php` (only safe `remove_action`s: wrapper swap, sidebar, rating, breadcrumb) |
| QO creates real WC COD orders, fires `woocommerce_checkout_order_processed`, redirects to real `get_checkout_order_received_url()` → `woocommerce_thankyou` fires | `inc/quick-order.php:321-325` |
| Cart-parity trick so server-side `woocommerce_add_to_cart` hooks (PYS CAPI) see the QO add | `inc/quick-order.php:243-256` |
| UTM / `fbclid` / `gclid` → order meta via hidden fields + localStorage | `inc/woocommerce.php:345-368`, `assets/js/main.js:331-345` |
| Pixel injection = merchant-pasted Customizer textarea at `wp_head` (admin-only, single source) | `inc/customizer.php:1237-1283` |
| BD-phone + 15-char QO validation, honeypot, sanitized inputs, HPOS dual-path | `inc/quick-order.php`, `inc/checkout.php`, `inc/order-statuses.php` |

## Conflicts found

| # | Severity | Conflict | Evidence |
|---|----------|----------|----------|
| C1 | **HIGH** | **Double Purchase on every QO order.** `custom_theme_qo_purchase_event` fires browser `fbq('track','Purchase')` on `woocommerce_thankyou` for `_order_source=quick_order` with **no `eventID`**. PYS fires its deduped browser+CAPI Purchase for *all* orders on the same page → Meta sees PYS's deduped pair + the theme's ID-less event = 2 counted purchases per QO order. | `inc/quick-order.php:350-391`; `mironebd_qo_events` defaults ON (`inc/customizer.php:711-712`, whose own description warns about this) |
| C2 | MED | **Double AddToCart.** `main.js` `fireEvents()` fires browser AddToCart (+InitiateCheckout) on QO submit; the cart-parity trick fires server `woocommerce_add_to_cart` → PYS sends CAPI AddToCart with its own event_id. Browser event without ID + CAPI event with ID → duplicate. | `assets/js/main.js:175-207`; `inc/quick-order.php:243-256` |
| C3 | MED | **Reload re-fire.** The order-received page re-runs the theme Purchase script on every view — no once-guard, no eventID → each refresh adds another purchase. | `inc/quick-order.php:376-388` |
| C4 | MED | **Double pixel init (ops risk).** If a pixel is pasted in `ct_head_code` *while* PYS injects the same pixel → double PageView and double everything. | `inc/customizer.php:1277-1283` — verify on live which source is active |
| C5 | LOW | `_fbp`/`_fbc` cookies not captured into order meta — weakens any future theme-side CAPI match quality (PYS handles its own today). | `inc/woocommerce.php:346` param list |
| C6 | LOW | `.mt-cart-count` rendered server-side inside a LiteSpeed-cached region and NOT covered by `woocommerce_add_to_cart_fragments` (`a.mbd-cart` only) → stale mobile cart count; violates the cached-region invariant. | `header.php:215`, `functions.php:158-167` |
| C7 | INFO | Dead `?qo=success` block — submit now redirects to order-received, so the success div is unreachable. | `inc/quick-order.php:128-132` |

## Immediate recovery — zero code (owner, on live)

1. **Appearance → Customize → Quick Order → "Fire tracking events for Quick Orders" → OFF.**
   PYS already covers QO purchases: the order lands on the real
   order-received URL, `woocommerce_thankyou` + `woocommerce_add_to_cart` +
   `woocommerce_checkout_order_processed` all fire — PYS's browser+CAPI
   pipeline sees the full funnel.
2. Events Manager → **Test Events**: place one Quick Order, confirm exactly
   ONE `Purchase` (browser + server deduped pair), not two.
3. Confirm **one** pixel source: either PYS injection or `ct_head_code`
   paste — never both.
4. LiteSpeed → **Purge All** after any theme/plugin change.

## Deferred code fixes — SHIPPED in 1.5.2 (CHG-20261112-tracking-dedupe)

- ~~Add `eventID` to every theme-fired `fbq`/`gtag`/`dataLayer` call
  (deterministic, e.g. `qo-purchase-{order_id}`) so Meta can dedupe.~~
  Done — `qo-purchase-{order_number}` on the thankyou script; per-submit
  `ct-{ts}-{rand}-atc/-ic` on `fireEvents()` in `main.js`.
- ~~Once-guard for the Purchase script (order meta flag or the deterministic
  eventID alone) so order-received reloads don't re-fire.~~
  Done — `_ct_qo_purchase_fired` order meta; `_ct_purchase_event_id` stored
  for any server-side sender.
- ~~Capture `_fbp`/`_fbc` cookies into order meta alongside UTM params.~~
  Done — dot-preserving whitelist sanitize; shown in the admin attribution
  block.
- ~~Register `.mt-cart` (or the toolbar link) in `woocommerce_add_to_cart_fragments`
  so the mobile toolbar count is fragment-updated like the header cart.~~
  Done — `mironebd_mt_cart_link()` + `a.mt-cart` fragment.
- ~~Remove the dead `?qo=success` block in `inc/quick-order.php:128-132`.~~
  Done.
- ~~Optional: auto-suppress theme events when a known tracking plugin
  (PixelYourSite / Facebook-for-WooCommerce / GTM4WP) is active.~~
  Done — `custom_theme_tracking_plugin_active()`; suppresses `data-track`
  and the thankyou script even when the toggle is ON; Customizer
  description updated.

## NOT verified (state honestly)

- Live plugin list + PYS configuration (which events PYS fires, event_id
  scheme, CAPI token) — inferred from standard PYS behavior; confirm via
  Test Events.
- Live Events Manager data (actual duplication rate).
- LiteSpeed cache settings on the live site.
- Whether `ct_head_code` currently holds a pasted pixel (double-init risk).
