# Evidence Pack + Task List — CHG-20261112-tracking-dedupe

Handoff document for the theme agent. Read `AGENTS.md` end-to-end first —
it is the execution source. Then `docs/tracking-audit-2026-11-12.md`
(evidence) and `docs/tracking-checklist.md` (verification contract).

## Evidence Pack (full block)

```text
Change ID:    CHG-20261112-tracking-dedupe
Class:        M   (several files, one domain: tracking — no schema)
Elevated:     tracking / checkout-adjacent (QO order creation touched)
Owner:        (who asked)
Approver:     (owner names before code — elevated seat)
Change:       Stop Meta event duplication: deterministic eventID on every
              theme-fired event, once-guard on Purchase, auto-suppress theme
              events when a tracking plugin is active, _fbp/_fbc into order
              meta, fragment-cover .mt-cart-count, drop dead ?qo=success code.
Symptom:      Meta Events Manager counts ~2x Purchase / AddToCart vs real
              orders for Quick Orders; ads optimization degraded.
Signal:       inc/quick-order.php:350-391 (fbq without eventID),
              assets/js/main.js:194-205, header.php:215, quick-order.php:128-132.
Layer:        theme PHP + JS; PixelYourSite + CAPI on live.
Hypothesis:   Theme events and PYS events both fire; theme events carry no
              event_id so Meta cannot dedupe browser+server pairs.
Disproof:     Skeleton hooks verified present; QO already lands on real
              order-received URL; duplication mechanism confirmed in code.
Blast radius: inc/quick-order.php, assets/js/main.js, inc/customizer.php,
              inc/woocommerce.php, header.php, functions.php.
Local files:  the same six files — nothing else.
Invariants:   all AGENTS.md hard invariants + the Tracking invariants
              section — order data preserved, no deps, LiteSpeed-safe,
              no WC template overrides, no merchant hardcode.
Acceptance:   With PYS active and mironebd_qo_events ON, Test Events shows
              exactly ONE deduped Purchase per QO order; reloading the
              order-received page adds none; .mt-cart-count is fresh on a
              cached page; _fbp/_fbc present in order meta.
Verify:       Theme release gate (AGENTS.md) + docs/tracking-checklist.md §B.
Risk:         (1) eventID scheme mismatch with PYS dedupe — test via Test
              Events before ship; (2) fragment change breaks toolbar markup
              with Woo deactivated — must render cleanly when WC() is null;
              (3) plugin-detection false negative re-enables duplicates —
              detection list limited to known plugins, Customizer toggle
              remains the manual kill-switch.
Security:     New reads: $_COOKIE['_fbp'], $_COOKIE['_fbc'] — sanitize_key
              only, never echo raw. No new input surface otherwise.
Deploy:       Theme zip upload via Appearance → Themes; LiteSpeed Purge All.
Rollback:     Re-upload previous zip; set mironebd_qo_events OFF (the
              current safe live state — keep it OFF until P1 ships+verifies).
Exception:    none
```

## Ops state before any code (owner already instructed)

`mironebd_qo_events` should be **OFF** on live (PYS covers everything).
The code below makes theme events safe to re-enable later for
non-plugin merchants — it does NOT require turning the toggle back on.

## Task list — one phase per agent session

### P1 — Event dedupe core (`inc/quick-order.php`, `assets/js/main.js`, `inc/customizer.php`)

1. `custom_theme_qo_purchase_event` (`inc/quick-order.php:350-391`):
   - Add `{ eventID: 'qo-purchase-' + d.orderId }` (4th arg) to the `fbq`
     call; reuse the same id in the `dataLayer`/`gtag` payloads
     (`transaction_id` already = orderId).
   - Once-guard: skip the whole script when `_ct_qo_purchase_fired` order
     meta is set; set it when the script prints.
   - Store the eventID on the order (`_ct_purchase_event_id`) so any
     server-side sender can reuse it later.
2. `fireEvents()` (`assets/js/main.js:175-207`):
   - Generate one id per submit (`'ct-' + Date.now() + '-' + random`) and
     pass it as `eventID` on the fbq calls; reuse for gtag/dataLayer.
   - Guard: fire at most once per form instance (double-submit must not
     re-fire).
3. Plugin auto-suppress (`inc/quick-order.php` + `inc/customizer.php`):
   - New helper `custom_theme_tracking_plugin_active()` — returns true when
     a known tracker is active (PixelYourSite free/pro, Facebook for
     WooCommerce, GTM4WP). VERIFY the detection symbols on the test site
     (`is_plugin_active()` slugs or plugin constants) — do not guess.
   - When true: skip `data-track` attributes AND the thankyou script even
     if the toggle is on; update the Customizer description to say
     "auto-disabled while a tracking plugin is active".
4. `_fbp`/`_fbc` capture (`inc/woocommerce.php` `custom_theme_capture_attribution`):
   - Read `$_COOKIE['_fbp']` / `$_COOKIE['_fbc']` → `sanitize_key`-style
     sanitize → `_fbp`/`_fbc` order meta (runs for checkout AND QO).
   - Show them in the admin attribution block alongside the UTM rows.

Verify: `cmd //c lint.bat` blank; LocalWP staging — QO order →
`view-source` on order-received shows one script with eventID; reload →
script absent (once-guard). Commit scope: the 4 named files only.

### P2 — Cached cart count + dead code (`header.php`, `functions.php`, `inc/quick-order.php`)

1. `.mt-cart-count` fix: register the mobile toolbar cart in
   `woocommerce_add_to_cart_fragments`. Cleanest minimal diff — extract the
   toolbar cart link markup from `header.php:212-216` into
   `mironebd_mt_cart_link()` in `functions.php`, call it in header.php,
   and add `$fragments['a.mt-cart'] = <that markup>` in
   `mironebd_cart_fragment`. Must render `0` safely when `WC()->cart` is
   null (Woo deactivated).
2. Remove the dead `?qo=success` block (`inc/quick-order.php:128-132`) —
   grep first that nothing sets `qo=success` anymore (submit now redirects
   to `get_checkout_order_received_url()`).

Verify: `lint.bat` blank; staging — add to cart → both header and mobile
toolbar counts update via fragments; hard-reload cached page → count
recovers after `wc-cart-fragments` runs (brief 0-state acceptable, note it).
Commit scope: the 3 named files only.

### P3 — Release gate (whole task)

1. `MIRONEBD_VERSION` bump in `functions.php` == `style.css` `Version:`.
2. `lint.bat` blank → rebuild `custome-theme.zip` with the documented
   Python zipfile one-liner (never Compress-Archive).
3. Copy to LocalWP staging → 200s/302 checks, no Fatal, debug.log clean.
4. Browser smoke per AGENTS.md gate + `docs/tracking-checklist.md` §B
   (ask owner where Pixel Helper / live auth is needed).
5. Update `docs/tracking-audit-2026-11-12.md` deferred-fix list → mark
   shipped items. Update readme.txt features if behavior changed.

## Do NOT touch

- `E:\Project-1` (MirOne app) and `/var/www/mirone` — AGENTS.md boundary.
- No new files under `mironebd/woocommerce/` (template overrides forbidden).
- `inc/order-statuses.php`, `inc/abandoned.php`, `inc/checkout.php`,
  `inc/landing.php`, `inc/live-search.php` — out of scope.
- Do not re-enable `mironebd_qo_events` on live — owner decision only.

## NEXT CHAT (copy-paste for the theme agent)

```text
proceed local P1 — CHG-20261112-tracking-dedupe event dedupe core.

Read first: AGENTS.md → docs/tracking-fix-pack.md (this file) →
docs/tracking-audit-2026-11-12.md → docs/tracking-checklist.md.

Scope P1: inc/quick-order.php (purchase eventID + once-guard + plugin
auto-suppress helper), assets/js/main.js (fireEvents eventID + once per
submit), inc/customizer.php (toggle description), inc/woocommerce.php
(_fbp/_fbc → order meta + admin display). Nothing else.
Verify: lint.bat blank + LocalWP staging order-received shows eventID,
reload shows no script. Commit P1 files only; do NOT bump version yet
(that is P3). Report honestly — state what was NOT verified.
```
