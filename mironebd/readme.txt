=== MirOne BD ===
Custom WooCommerce theme — clean rebuild of the mironebd.com WoodMart design.
Requires: WordPress 6.0+, PHP 7.4+, WooCommerce (for shop features)
Elementor-compatible — every page stays editable.

== Installation ==
1. Upload custome-theme.zip via Appearance > Themes > Add New > Upload Theme.
2. Activate "MirOne BD".
3. LiteSpeed Cache: PURGE ALL after every theme update.

== Philosophy (how to customize — non-coder) ==
Theme = frame + design system. Page content = yours.
- Homepage: set Template = "Default". Edit the page with Elementor —
  build any sections you want. The theme's built-in homepage sections
  only appear when the page has NO content (Customizer > Homepage
  Sections > "Homepage content source" controls this).
- Category landing pages: product category archives automatically show
  big sub-category cards ONCE (native WC subcats are suppressed so
  nothing duplicates). Or drop [custom_landing category="slug"] into
  any Elementor page.
- Shop sidebar: Appearance > Widgets > "Shop Sidebar" — drag filters.

== Customizer map ==
- Site Identity — logo
- Top Bar & Header — notice text, sticky
- Typography & Layout — font family (incl. Bangla fonts), base size,
  container width, corner radius
- Colors — primary, dark, body text, sale badge, button bg/text,
  footer bg/text (8 controls)
- Contact Info — phones, email, address
- Social Links — FB / IG / TikTok / YouTube
- Hero Slider — 3 slides (built-in homepage only)
- Homepage Sections — content source (auto/built-in/content),
  headings, product count, promo strip
- Payment & Trust — gateway strip image
- Shop & Catalog — sidebar, sub-category cards, Buy Now text
- Quick Order (COD) — enable + all texts + optional email field toggle
- Product Cards — title/price size + price color, image ratio,
  rating toggle, Buy Now toggle
- Single Product Page — title/price size + color, SKU, categories,
  gallery zoom/lightbox, tab toggles, related count,
  sticky mobile Add to Cart bar, editable trust badges
- Marketing & Tracking — paste Meta Pixel / GA4 / any head snippet;
  automatic UTM + fbclid + gclid + landing-page + _fbp/_fbc capture
  into order meta (shown on the admin order screen as "Ad attribution")
- Order source column — admin orders list gets a "Source" badge
  (Checkout / Quick Order) + a filter dropdown; works on both the
  legacy and HPOS order tables. Quick Order orders are auto-tagged.
- Custom order statuses — lightweight replacement for status plugins:
  Customizer textarea (slug | Label | #color), auto-seeded from the
  previous plugin's leftover posts plus statuses already on orders,
  so existing orders never lose their labels. Colored badges in the
  orders list; HPOS-safe. "Ad attribution" block has a show/hide
  toggle in Customize > Checkout.
- Abandoned checkouts — customers who type name/phone/address but
  never place the order are saved to WooCommerce > Abandoned
  (checkout form + quick-order form). Same phone retrying within 48h
  merges into one row: an attempts counter shows the retry count and
  the last-5 attempt trail ("Earlier tries") keeps the evidence for
  telling a frustrated buyer from a bot. Delivery record courier
  Check column, per-row lead-status dropdown (uses the custom order
  statuses list), CSV export. Converted rows auto-marked by session
  or billing phone; stale rows purge daily.
  Toggle: Customize > Checkout > "Capture abandoned checkouts".
- Checkout — layout (2-column/stacked), EVERY field:
  visibility (default/optional/required/hidden), custom label,
  placeholder, WIDTH (default / full / half-left / half-right).
  Product image thumbnails in the order-review table
  (on/off + size). Place-order button text.

== Menus — where to edit links ==
Appearance > Menus (or Customize > Menus). Registered locations:
- "Top Bar Menu" — the small links in the black top bar.
- "Main Menu" — the dark nav bar links.
- "Footer - Quick Links" / "Footer - Customer Service" — footer cols.
- "Mobile Menu" — the mobile drawer links.
Create a menu, add items, tick the location checkbox, Save.
The orange BROWSE CATEGORIES dropdown is auto-built from your
WooCommerce product categories — manage them under
Products > Categories (no menu needed).

== Shortcodes (drop into any Elementor/page shortcode block) ==
- [ct_products type="featured|new|sale|top_rated|best_selling"
    limit="8" columns="4" title="My Heading" link="auto"]
  Product row for the homepage. Examples:
    [ct_products type="featured" title="Featured Products"]
    [ct_products type="sale" title="Top Sale" limit="4"]
- [custom_landing category="slug"] — sub-category cards + products.

== Features ==
- Header: topbar, logo, LIVE AJAX search (image+price suggestions
  while typing, no nonce so LiteSpeed cache cannot break it),
  account/compare/cart.
- Nav: BROWSE CATEGORIES dropdown, sticky nav.
- Shop: sidebar filters, % sale badges, Buy Now on cards.
- Product: gallery with arrows + thumbnails + zoom/lightbox, tabs,
  Buy Now → checkout, Quick Order COD form. All three actions can
  stay active together.
- Footer: feature strip, payment image, columns, social.
- Mobile: drawer + sticky bottom toolbar, no horizontal scroll.
- Lightweight: no frameworks, one CSS + one JS file.

== Notes ==
- Quick Order creates a real WooCommerce order (status: processing)
  and lands on the order-received thank-you page. It fires the same
  funnel events as a normal checkout: AddToCart + InitiateCheckout on
  submit, woocommerce_add_to_cart / woocommerce_checkout_order_processed
  server-side for tracking plugins, and Purchase on the thank-you page.
  Theme-fired events carry deterministic eventIDs and Purchase fires
  once per order; everything auto-suppresses while a known tracking
  plugin (PixelYourSite, Facebook for WooCommerce, GTM4WP) is active.
  Toggle + all texts (incl. error messages): Customize > Quick Order.
- Built-in tracking (Customize > Marketing & Tracking): Meta Pixel ID +
  CAPI token replace a tracking plugin — browser PageView/ViewContent,
  server-side AddToCart/InitiateCheckout/Purchase via the Conversions API
  with deterministic event IDs, plus GA4/GTM loaders. Auto-pauses while a
  tracking plugin is active. Event match quality is maximised with
  hashed external_id/country on every event and name/city/state/zip/
  email on Purchase; ViewContent on variable products sends parent +
  variation IDs so catalog sets always match.
- Fake Order Guard (Customize > Fake Order Guard): IP rate limit, JS
  check, junk patterns and a duplicate phone+product window protect both
  Quick Order and the standard checkout. Blocked-count shows on the
  WooCommerce > Order Statuses page.
- Courier Check: delivery success ratio per phone via courier API
  (Steadfast keys in Customize > Courier Check; classic + score endpoint
  fallback) — orders-list column, order-edit metabox, WooCommerce >
  Courier Check tool with raw-response diagnostics.
- Abandoned Checkouts now capture structured items + attribution, and a
  "Send to Processing" button converts a recovered lead into a real
  processing order — firing the same Purchase event as a live checkout.
  Retry storms group by phone (attempts badge + last-5 trail); a courier
  Check column and lead-status dropdown sit on the same page. Rate-limit
  "busy" errors on QO and checkout now print the store phone so a
  throttled real buyer can call.
- SEO & Search (Customizer): Search Console verification, meta
  descriptions (with a dedicated front-page description + title
  override), Open Graph cards, Organization/sitelinks JSON-LD.
  WooCommerce already emits Product + Breadcrumb schema.
- "Ship to billing address only" (Checkout, default ON) removes the
  separate shipping-fields section — prevents "Please enter an
  address to continue" errors for COD stores.
- Buy Now: simple products go straight to checkout; variable products
  open the product page to pick options. Toggle: Product Cards section.
- "Broken block" errors under Appearance > Widgets are leftover
  WoodMart widget blocks — delete them, they are not theme bugs.
- After each theme update: LiteSpeed Cache > Purge All.
- Custom order statuses: manage at WooCommerce > Order Statuses
  (table UI) or raw lines in Customize > Checkout. Removing a
  status never deletes orders.
- Text domain: custom-theme.

Developer/agent contract (security, performance, release gate):
see ../AGENTS.md at the project root.
