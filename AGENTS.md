# MirOne BD custom theme — agent contract

Standalone WP/WooCommerce theme (replaces the removed WoodMart build). Output zip: `custome-theme.zip` (root = `mironebd/`). This file is the **execution source** — any agent MUST read it fully before editing, and MUST finish every task through the release gate below. User-facing updates in Bangla; code/commits/docs in English.

Product goal (never lose sight): a **malware-free, lightweight, low-resource-hosting** theme preserving the **black / orange / white** identity, with WooCommerce + Elementor compatibility, no-code Customizer control, and COD-first conversion UX for BD merchants.

## Hard invariants — never break these

1. **No dependencies.** No frameworks, no build step, no Composer/npm in the theme, no external CDN fonts/icons, no required plugins. Single `assets/css/main.css` + `assets/js/main.js`, vanilla only.
2. **WooCommerce-optional.** Every WC call sits behind `class_exists('WooCommerce')` / `function_exists('wc_*')` guards. Site must render with Woo deactivated.
3. **No Woo template overrides** except `woocommerce/global/wrapper-*.php`. Everything through hooks.
4. **Escape everything.** Output: `esc_html__`, `esc_attr`, `esc_url`, `esc_js`. Input: `sanitize_text_field`, `sanitize_hex_color`, `absint`, `wp_unslash`. SQL: `$wpdb->prepare` always — no interpolated variables.
5. **No secrets** — never hardcode keys, tokens, webhook URLs. Pixels/tracking scripts are merchant-pasted Customizer textarea fields only.
6. **Capability + nonce** on every admin handler (`manage_woocommerce`/`manage_options` + `wp_nonce_field`/`check_admin_referer`).
7. **Public/AJAX endpoints: no WP nonces** — LiteSpeed serves cached pages with expired nonces. Use honeypot + server-side validation + rate-sanity instead. (This is deliberate, not a gap — do not "fix" it by adding nonces to public forms.)
8. **Preserve order data.** Never auto-delete posts/meta/statuses. Slugs that orders already carry must stay registered or seeded — an order never loses its label.
9. **HPOS + legacy dual-path.** Order queries must handle `wc_orders` and `shop_order`/`shop_order_placehold` — check the table exists before querying it.
10. **Bangla-aware string handling** — `mb_strlen`/`mb_` fallbacks wherever user text is measured (Quick Order address = 15+ non-whitespace chars, NOT word counts).
11. **Boundaries:** NEVER touch `E:\Project-1` (MirOne app) or `/var/www/mirone`. Bridge plugin lives in `E:\Project-1\scripts\wp\` under that repo's Evidence Pack flow — not here. Theme must not import, reference, or modify any mail-app file.

## Tracking invariants — Meta Pixel / CAPI / GTM

Event source of truth on live = **theme-native module `inc/tracking.php`** (PYS removed 2026-11-19, Test Events confirmed). The module auto-suppresses if PYS/FB-for-WC/GTM4WP is ever re-activated; `mironebd_qo_events` must stay OFF while any tracking plugin is active — otherwise every Quick Order double-counts (audit: `docs/tracking-audit-2026-11-12.md`). Verification runs through `docs/tracking-checklist.md`.

1. **Single pixel source** — the pixel comes from EITHER a tracking plugin OR `ct_head_code` merchant paste, never both. One `fbq('init'` per page.
2. **`eventID` mandatory** — any theme-fired `fbq`/`gtag`/`dataLayer` call must carry a deterministic `eventID` (e.g. `qo-purchase-{order_id}`). An event without `event_id` can never dedupe against CAPI → duplicates.
3. **QO ends on the real order-received URL** — `get_checkout_order_received_url()`, never a custom confirmation. `woocommerce_thankyou` must fire or Purchase tracking dies.
4. **Purchase fires once** — order-received reload must not re-count (deterministic eventID or an order-meta once-guard).
5. **Never remove a `do_action`/`woocommerce_*` hook** — tracking plugins, payment gateways and CAPI pipelines attach there. Reposition OK, delete never. No new `mironebd/woocommerce/` overrides without owner approval.
6. **No per-user data in cached regions** — cart counts/session/notices via WC fragments or AJAX only; never server-rendered into LiteSpeed-cached HTML. (Known violation on record: `.mt-cart-count`.)
7. **Attribution stays captured** — UTM/`fbclid`/`gclid`/landing → order meta, always saved regardless of display toggles. `content_ids` must match the catalog feed ID space.

## Security rules

- Every `$_GET`/`$_POST`/`$_COOKIE` read → `wp_unslash` + sanitize before use; never echo raw.
- Redirects: `wp_safe_redirect` + `exit` only.
- `register_post_status`, AJAX actions, REST routes — validate inputs; no `unserialize` on untrusted data.
- AJAX endpoints: check `DOING_AJAX`, sanitize, respond with `wp_send_json_*`, `wp_die` at end. Log nothing sensitive.
- admin-post handlers: capability check BEFORE any state change.
- Transients/option writes: bounded size, safe keys (`ct_`/`cf_`/`mironebd_` prefix).
- Read code you inherit suspiciously — this theme exists BECAUSE the old one shipped malware. Any eval/base64/gzinflate/remote-include pattern = red flag, report, never copy.

## Performance rules

- **One request budget:** no new CSS/JS files without strong reason — extend `main.css`/`main.js`. No fonts, no icon libraries, no tracking pixels loaded by the theme itself.
- **No frontend DB queries** beyond WP/WC core loops. Admin-side queries only, and cache expensive scans in transients (see `ct_order_status_seed`).
- `wp_enqueue_*` with `MIRONEBD_VERSION` for cache-busting; dequeue nothing core; defer where safe.
- **LiteSpeed-aware:** page cache + ESI compatibility — never render per-user data (cart count, session, notices) in cached template regions; use WC fragments/AJAX instead.
- Images: `loading="lazy"`, explicit width/height, `srcset` via `wp_get_attachment_image` — never raw `<img src>` to full-size uploads.
- Admin pages must stay light too — BD merchants manage on low-RAM phones. New admin UIs: plain `.widefat` tables + native inputs (`<input type="color">` etc.), no JS frameworks.
- Mobile-first CSS — the theme is responsive, single HTML for all devices; no device-sniffed markup forks.

## Design rules

- Palette: near-black `#111`/`#1a1a1a` surfaces, orange accent (brand), white background — check `main.css` custom properties before inventing a color.
- Keep the visual identity pixel-consistent: topbar strip, MirOne header, browse-categories bar, product cards, footer.
- Merchant-facing strings → `get_theme_mod` + Customizer control (`inc/customizer.php`) — nothing hardcoded a merchant might want changed.
- Status/badge colors come from the status config, not scattered hex literals.
- No visual change without before/after thinking: check desktop + tablet + mobile breakpoints (`main.css` media queries) — a desktop-only check is NOT verification.

## WooCommerce flow rules (learned the hard way — read before touching)

- **Buy Now:** hidden `add-to-cart` input (browsers only submit the clicked button's name/value) + `woocommerce_add_to_cart_redirect` filter + `wp_loaded:25` fallback + `wp_loaded:15` stale-notice clear. Do NOT exit inside `woocommerce_add_to_cart` — it skips `calculate_totals`/session save.
- **Quick Order:** 15+ non-whitespace chars on address (mb_strlen). On validation fail: `WC()->session->set_customer_session_cookie(true)` BEFORE `set()` — or guest prefill silently dies. Form stays open on `?qo=error`, shows `.qo-error` banner, re-fills fields. Variable products must carry `variation_id` + `attribute_*` from the WC form into the QO form at submit (JS) — PHP rejects missing/mismatched variations. Creates real WC COD orders.
- **Main checkout ≠ Quick Order:** the 15-char rule is `inc/quick-order.php` only. Checkout keeps standard WC required-fields + BD phone validation (`custom_theme_checkout_phone_validation`, BD/empty country only).
- **Custom order statuses** (`inc/order-statuses.php`): single source of truth = `cf_order_statuses` theme_mod (`slug | Label | #color` lines). Auto-seeded from leftover `custom_order_status` posts + `wc-*` status scan of real orders (transient `ct_order_status_seed`, weekly). Slug cap 17 chars. Two UIs edit the same data: Customizer textarea (raw) + `WooCommerce → Order Statuses` page (table). Slugs are immutable after creation — label/color editable, removal never touches orders.
- **Attribution:** UTM/`fbclid`/`gclid` captured to order meta; admin display behind `cf_show_attribution` toggle — display-only, data always saved.

## Release gate — every task ends here, no exceptions

1. `cmd //c lint.bat` — blank output required (LocalWP PHP 8.2).
2. Version bump: `functions.php` `MIRONEBD_VERSION` == `style.css` `Version:` — same change.
3. Rebuild zip — do NOT use `Compress-Archive` (backslash paths → "missing style.css" on WP upload). Use:
   `python -c "import zipfile,os; z=zipfile.ZipFile('custome-theme.zip','w',zipfile.ZIP_DEFLATED); [z.write(os.path.join(r,f).replace(os.sep,'/'),os.path.join(r,f).replace(os.sep,'/')) for r,_,fs in os.walk('mironebd') for f in fs]; z.close()"`
   Confirm file count grew only by files you added.
4. Local staging: copy `mironebd/*` → `C:\Users\<you>\Local Sites\mironebd-test\app\public\wp-content\themes\mironebd\`, then:
   `/`, `/shop/`, `/?s=test` = 200; `/wp-admin/` = 302; no `Fatal`/`Parse` in homepage HTML; `debug.log` clean.
5. Browser smoke (ask owner when auth needed): Quick Order <15-char → open form + prefilled + red banner; resubmit OK. Variable-product QO → variation lands in order. New Customizer controls render. `WooCommerce → Order Statuses` table loads.
6. Live upload → auto-purge via LiteSpeed "Purge All On Upgrade"; manual Purge All only after FTP replace. Confirm Appearance → Themes shows new version.
7. Post-upload smoke: one Quick Order end-to-end + order edit page + status labels intact.

Report honestly — "clean smoke" ≠ "regression-free". State what was NOT verified.

## Session start checklist

1. Read this file end-to-end.
2. `git status` / file mtimes — know what's already changed before you touch anything.
3. Match existing style: `ct_`/`custom_theme_`/`mironebd_` prefixes, WP coding standards, tabs, docblocks.
4. One feature per change-set; keep diffs minimal — no drive-by refactors.
5. New merchant-facing behavior → Customizer control; new admin behavior → capability-gated admin page. Never silently hardcode.
