# Tracking integrity checklist — MirOne BD theme

Two checklists: **pre-merge** (run before any change touching tracking
paths) and **post-deploy** (run after every theme upload + LiteSpeed purge).

Tracking paths: `header.php`, `footer.php`, `functions.php`,
`inc/customizer.php` (`ct_head_code`), `inc/quick-order.php`,
`inc/checkout.php`, `inc/woocommerce.php`, `assets/js/main.js`,
`inc/tracking.php` (native module, v1.7.0+).

Baseline: **the native module (`inc/tracking.php`) is the event source of
truth on live** — PYS was deactivated/removed 2026-11-19 and Test Events
confirmed module-fired events (owner-verified). The module still
auto-suppresses if PYS/FB-for-WC/GTM4WP is ever re-activated;
`mironebd_qo_events` stays OFF while a tracking plugin is active — see
`docs/tracking-audit-2026-11-12.md`.

## Native module event map (v1.7.0+)

| Event | Channel | Event ID |
|-------|---------|----------|
| PageView | pixel init (browser) | — |
| ViewContent | browser (fbq + gtag + dataLayer) | `vc-{pid}-{rand}` |
| AddToCart | CAPI: order-CTA click intent (`ct_trk_intent` AJAX) OR first real `woocommerce_add_to_cart` — whichever comes first | `atc-{md5(session\|pid\|date)}` (parent-scoped) |
| InitiateCheckout | CAPI: first QO keystroke intent OR QO submit OR checkout render — whichever comes first | `ic-{md5(session\|date)}` |
| Purchase | browser (thankyou) + CAPI (order created) | `ct-purchase-{order_id}` in `_ct_purchase_event_id` |

GA4/GTM copies are browser-side via gtag/dataLayer; a GTM container takes
over GA4 (direct gtag.js is skipped when a GTM ID is set). With a pixel
ID but no CAPI token the Meta funnel degrades to browser-only
(`window.ctTrk.metaMode === 'browser'`).

Intent events (v1.9.0+, `mironebd_trk_intent`, Meta-only): the single
product page is the landing page, so the funnel leads with intent —
AddToCart fires on the order-CTA click (QO toggle, "Order Now" repeat
CTA, sticky bar in QO mode) and InitiateCheckout once a real name (3+
chars) plus phone (6+ digits) exist in the Quick Order form — the same
"lead-worthy" bar abandoned capture uses. To keep visual-check taps out
of the signal (v1.9.2+), the click only counts when the visitor has spent
≥10s on the page AND interacted once (scroll 35%+, gallery/reviews/
features/variation/qty/delivery). A QO submit force-fires both as the
fallback — a valid order is maximum intent. The deterministic event IDs
are shared with the real funnel: a real add or checkout render later in
the same session+day dedupes against the intent event instead of
recounting. GA4/GTM get no intent copies — they keep the real-funnel
positions (add_to_cart on real adds / QO submit, begin_checkout on QO
submit / checkout render).

Event IDs are session-scoped (v1.7.3+): a bare `atc-{cart_item_key}` /
`ic-{cart_hash}` collides across different visitors buying the same
product — Meta deduped the second shopper's event away. Session suffix
keeps same-visitor resubmits deduped while different visitors never
collide. v1.9.0 scopes ATC/IC to session+day: same-day re-engagement
stays one event, next day counts fresh; a sessionless visitor (cookies
blocked) falls back to a random scope so nobody false-dedupes.

## PYS → native migration — DONE 2026-11-19

Steps 1–4 completed: pixel ID + CAPI token configured, module verified in
Test Events, `test_event_code` cleared, PYS deactivated/removed. The
module is the live event source of truth. Remaining watch: keep
`ct_head_code` free of any pasted pixel; monitor Purchase ≈ real orders
for a few days.

---

## A. Pre-merge checklist (before commit/zip of any change touching tracking paths)

- [ ] **Skeleton intact** — `wp_head()` last call before `</head>`,
      `wp_body_open()` first inside `<body>`, `wp_footer()` before
      `</body>`, `body_class()` on `<body>`. (`header.php`, `footer.php`)
- [ ] **No WC template overrides added** — new `mironebd/woocommerce/*`
      files need explicit owner approval; hooks only.
- [ ] **No `do_action`/`woocommerce_*` hook removed** — reposition OK,
      delete never. Tracking plugins attach to these hooks.
- [ ] **Single event source per funnel step** — if theme code fires
      `fbq`/`gtag`/`dataLayer` for an event a plugin already sends, the
      Customizer toggle must gate it OFF by default when a tracking plugin
      is detected. Never run both.
- [ ] **`eventID` on every theme-fired event** — `fbq('track', X, {...},
      {eventID: '...'})`. Deterministic per action (e.g.
      `qo-purchase-{order_id}`) so reloads dedupe instead of recounting.
- [ ] **QO always ends on the real order-received URL** —
      `get_checkout_order_received_url()`. Never a custom confirmation page
      or inline success; `woocommerce_thankyou` must fire.
- [ ] **Purchase fires once** — guard against order-received reload
      (deterministic eventID and/or order-meta flag).
- [ ] **No pixel base code in theme PHP/JS** — pixel lives in
      `ct_head_code` (merchant paste) or a plugin, never hardcoded.
- [ ] **`ct_head_code` single-source check** — if a tracking plugin is
      active, the pasted snippet must not inject the same pixel
      (double init = double PageView).
- [ ] **No per-user data in cached regions** — cart counts, session data,
      notices must be fragment/AJAX-updated, not server-rendered into
      LiteSpeed-cached HTML. (Current violation on record:
      `.mt-cart-count` in `header.php` — fix pending.)
- [ ] **Attribution fields preserved** — `ct_utm_*` hidden inputs +
      `custom_theme_capture_attribution` keep writing order meta
      (`_utm_*`, `_fbclid`, `_gclid`, `_ct_landing`).
- [ ] **content_ids consistency** — event `content_ids` must use the same
      ID space as the Meta catalog feed (product/variation ID vs SKU —
      mismatch breaks dynamic ads).

## B. Post-deploy verification runbook (after theme upload + LiteSpeed Purge All)

- [ ] **Pixel Helper** on `/`, a product page, `/checkout/` — each event
      fires exactly once; no duplicate `PageView` (double pixel init).
- [ ] **Events Manager → Test Events** — place one **Quick Order**
      end-to-end: exactly ONE `Purchase` (browser+server deduped pair).
      Order value == order total; `currency` correct.
- [ ] **Reload the order-received page** → no second `Purchase`.
- [ ] **Normal checkout order** → single `Purchase`, deduped pair.
- [ ] **AddToCart once per session+day, engagement-gated** — an
      instant CTA tap (no scroll/interaction, <10s) fires NOTHING;
      ≥10s + one interaction → exactly one AddToCart. Repeat clicks, a
      later real add and the QO submit all dedupe against it (same event
      ID). Two different products = separate ATCs; a different variation
      of the SAME product stays one ATC (parent-scoped ID).
- [ ] **InitiateCheckout once per session+day** — one keystroke fires
      nothing; name ≥3 chars + phone ≥6 digits → one IC. QO submit and a
      later real checkout render dedupe against it. A Buy-Now-first
      journey fires its IC on checkout render instead — still one IC
      for the day.
- [ ] **Order meta** on the new order: `_utm_*`/`_fbclid`/`_ct_landing`
      populated when the visit came from an ad click (`?fbclid=test`).
- [ ] **Mobile toolbar cart count** updates after add-to-cart (fragments),
      and is not stale on a cached page load.
- [ ] LiteSpeed → **Purge All** done AFTER upload (not before).
- [ ] **order-received page excluded from LiteSpeed cache** — PYS's own
      WooCommerce-tab notice: a cached order-received page reuses an old
      `event_id` and breaks Purchase dedup (QO lands there too).
- [ ] **PYS "Fetch visitor data via REST API"** — needed only if LiteSpeed
      serves cached pages to logged-in users (default: it doesn't);
      otherwise one visitor's Advanced-Matching `em`/`ph` can be served
      to another visitor from cached HTML.
- [ ] 24–48h watch: Events Manager event counts sane vs order count
      (Purchase ≈ real orders, not ~2×).

## C. If numbers look wrong — recovery order

1. Check Customizer → *Fire tracking events for Quick Orders* is **OFF**
   while a tracking plugin is active (C1).
2. Check for two pixel sources: `view-source` → count `fbq('init'` →
   must be 1 (C4).
3. Check LiteSpeed/optimization exclusions: pixel scripts must not be
   deferred/combined into a broken bundle.
4. Meta Diagnostics "duplicate client emails/phones" on *server*
   PageView/ViewContent → almost always a small-sample artifact, not a
   theme bug (verified 2026-11-13, CHG-20261113-meta-dup-em-diag). The
   theme sends no server events; PYS CAPI attaches the WP-user/WC-session
   identity to every server event for EMQ, and LiteSpeed cache-hit guests
   never reach PHP — so on a quiet dataset the server stream is dominated
   by logged-in owner/test traffic carrying one `em`/`ph`. Fix at the
   plugin: set PageView/ViewContent to browser-only in PYS and/or exclude
   admin roles. Do not patch theme code.
5. Browser-side events labelled "Automatically logged" / "Custom event"
   (e.g. SubscribedButtonClick, stray InitiateCheckout) come from the
   pixel's **Automatic Events** feature, not theme code — in server mode
   the theme sends ATC/IC/Purchase via CAPI only. Turn OFF "Track events
   automatically without code" in pixel Settings to keep funnel counts
   clean. Verified live 2026-11-19: server IC (`ic-`/`ic-qo-`) + deduped
   Purchase pair confirmed in Test Events.
6. Reproduce in Test Events before touching code — do not patch on
   suspicion.
