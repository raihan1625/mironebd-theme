# MirOne BD — custom WooCommerce theme

Production theme for **mironebd.com**, a COD-first fashion store in
Bangladesh. Replaces roughly a dozen commercial plugins with
purpose-built modules tuned for BD commerce: cash-on-delivery quick
orders, courier fraud checks, fake-order guards, server-side Meta CAPI
tracking, review automation, and a custom product-landing builder.

**License:** GPL-2.0-or-later (see `LICENSE`). This is a store-specific
theme, not a general-purpose starter — shared as reference code.

## Why this repo exists

This theme is the second reference deployment of the
[Aegis](https://github.com/raihan1625/aegis) governance method — the
contract/evidence/release-gate discipline applied to a PHP/WordPress
stack (the first is a Python SaaS). It carries **no runtime hooks**:
`AGENTS.md` plus the `docs/` evidence-pack convention and the release
gate are the whole enforcement surface, which is the point — the
method is the product; hooks are only where it gets teeth.

## Layout

- `AGENTS.md` — the governing contract: hard invariants (tracking,
  security, WooCommerce flow), the release gate, session-start
  checklist. Read it before touching anything.
- `docs/` — evidence packs, audits, and per-domain notes
  (`tracking-audit-2026-11-12.md`, `fake-order-guard.md`,
  `courier-providers.md`, …).
- `mironebd/` — the theme itself. `inc/` holds the feature modules;
  `assets/` the JS/CSS; templates at the root.

## Module map (inc/)

| Module | Replaces / does |
|---|---|
| `quick-order` | COD quick-order flow (plugin-class functionality) |
| `tracking` | Meta Pixel + native CAPI (replaces PixelYourSite) |
| `courier-check` | Steadfast courier API fraud/delivery checks |
| `order-guard` | fake-order / junk-input guards |
| `abandoned` | abandoned-checkout capture |
| `auto-reviews`, `real-reviews` | review solicitation + display |
| `spin-wheel` | gamified discount capture |
| `order-statuses` | custom WC order states |
| `product-landing`, `top-products`, `live-search` | merchandising |
| `customizer` | ~3.5K-LOC store settings surface |

`woocommerce.php` is the glue layer; `template-functions.php` the
helpers.

## Pipeline context

Storefront orders here flow through the companion bridge plugin
`mirone-woo-courier-bridge` (v1.8.4) — courier metadata → WooCommerce
REST — into the MirOne AI operations stack (courier AI / OMS /
marketing). That downstream repo is private; this theme is its public
evidence of the storefront side.

## Working in this repo

Every task ends at the release gate in `AGENTS.md` — lint clean,
checklist green, evidence updated. Contact-info Customizer defaults
stay empty by design (see
`docs/CHG-20261231-public-repo-readiness.md`); real values live in the
site database, never in code.
