# Google setup guide — GA4, GTM, Search Console

All fields live in **Appearance > Customize**. Fill only what you use;
everything is optional and off by default.

## 1. GA4 (Google Analytics 4) — measurement

1. Go to https://analytics.google.com → **Admin** (gear icon).
2. Under your property: **Data Streams** → **Add stream** → **Web** →
   enter `https://mironebd.com`.
3. Copy the **Measurement ID** — looks like `G-XXXXXXXXXX`.
4. Paste it into **Customize > Marketing & Tracking > GA4 Measurement ID**.

Done — the theme loads gtag and already pushes these events to it:
`view_item` (product page), `add_to_cart`, `begin_checkout` (checkout +
Quick Order submit), `purchase` (thank-you page, deduped by
`ct-purchase-{order_id}`).

In GA4 itself, turn on **Enhanced Measurement** (Data Stream settings) for
scroll/outbound-click/video stats — no theme work needed.

## 2. GTM (Google Tag Manager) — optional container, alternative to GA4 ID

Use this only if you want to manage Google (or other) tags centrally.

1. Go to https://tagmanager.google.com → create an account + **Web**
   container for mironebd.com.
2. Copy the container ID — `GTM-XXXXXXX`.
3. Paste into **Customize > Marketing & Tracking > GTM Container ID**.

Rule: set **either** the GTM container **or** the GA4 Measurement ID, not
both — when GTM is set the theme skips the GA4 loader (attach GA4 inside
GTM instead). The theme still pushes `view_item` / `add_to_cart` /
`begin_checkout` / `purchase` into `dataLayer`, so GTM tags pick them up
via the standard GA4-event-tag setup.

## 3. Google Search Console — verification + sitemap (the "ranking" piece)

1. Go to https://search.google.com/search-console → **Add property** →
   choose **URL prefix** → enter `https://mironebd.com`.
2. Pick the **HTML tag** verification method. Google shows:
   `<meta name="google-site-verification" content="TOKEN">`
3. Copy only the **TOKEN** (the content value) and paste it into
   **Customize > SEO & Search > Search Console verification** → Publish.
4. Back in Search Console, click **Verify**.
5. Then submit the sitemap: left menu **Sitemaps** → enter
   `wp-sitemap.xml` (full URL `https://mironebd.com/wp-sitemap.xml`) →
   Submit. WordPress core generates this automatically — product, page,
   post and category URLs are all included.

## 4. What is already handled in the theme (SEO & Search section)

- Meta description per page (product excerpt → post excerpt → tagline,
  Bangla-safe truncation) — toggle `mironebd_seo_desc`.
- Open Graph + Twitter cards: product pages get image, price, currency.
- JSON-LD: Organization + WebSite sitelinks-searchbox on the front page.
  WooCommerce itself already emits Product + BreadcrumbList schema, so we
  deliberately do not duplicate them.

## How Google builds your search snippet (v1.7.4+)

The sitemap only tells Google **which URLs exist** — it does not control
the text under your result. Google builds the snippet from:

1. **Your meta description** — if it exists and is relevant/long enough.
2. **Scraped page text** — when the description is missing or too thin
   (a 3-word tagline gets ignored), Google picks visible text it likes:
   category names, nav, footer lines. That is how a homepage can show
   "Watch · Ornaments · Skincare…" when you mainly sell bags.

Where to set each piece:

- **Homepage description** → Customize > SEO & Search > **Front page
  meta description** (new). Write ~155 chars saying what you actually
  sell, e.g. *"Men's leather bags, wallets & accessories in Bangladesh.
  Cash on delivery nationwide."*
- **Homepage title** → **Front page title tag (optional)** in the same
  section — e.g. *"MirOne – Men's Bags & Accessories in Bangladesh"*.
  Empty = default `Site Title – Tagline`.
- **Tagline** → Settings > General — still feeds the default title and is
  the description fallback everywhere else.
- **Category pages** → Products > Categories > edit each > Description —
  feeds the snippet for that category's archive page.
- After filling them, Search Console > URL Inspection > **Request
  indexing** on the homepage speeds up the refresh (otherwise days).

Honest caveat: Google can still rewrite a snippet when it judges page
text more relevant to the query. A description fix changes the snippet;
the durable ranking fix is making the homepage itself lead with what you
sell — if the top of the page shows watches and skincare, Google keeps
seeing those no matter what the meta says.

## Honest expectations

GA4, GTM and Search Console **measure and report** — they do not raise
rankings by themselves. Rankings come from content quality, page speed
(the theme is already light), schema coverage (done above), reviews, and
backlinks. What these tools give you: GSC shows which queries bring
impressions/clicks and flags indexing problems; GA4 shows what visitors
do after arriving.
