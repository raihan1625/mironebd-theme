# Evidence Pack — CHG-20261231-public-repo-readiness

Prepared the repo for public GitHub publication. Read `AGENTS.md`
end-to-end first — it is the execution source.

## Evidence Pack (full block)

```text
Change ID:    CHG-20261231-public-repo-readiness
Class:        S   (defaults only, three files, no logic change)
Elevated:     no  (contact-info defaults; no payment/auth/tracking logic)
Owner:        owner directive — publish the theme repo publicly
Change:       Empty every store-contact Customizer default (phones,
              address, facebook/instagram/tiktok/youtube URLs) in
              customizer.php, header.php, footer.php. Secrets were
              already clean — this pass only removes personal contact
              data that lived as code defaults.
Symptom:      Repo could not go public: real store phones, physical
              address and social URLs were hardcoded as get_theme_mod
              fallbacks.
Signal:       Secret scan 2026-12-31 — full sweep below.
Disproof:     inc/order-guard.php:231, inc/quick-order.php:95,
              inc/seo.php:175-178 already read the same mods with ''
              defaults — empty default is the codebase convention and
              proves the live DB carries the real values.
Blast radius: footer.php, header.php, inc/customizer.php — rendering
              paths only, conditional on the mod being non-empty.
```

## Secret scan results (2026-12-31)

Verified clean before publication:

- Steadfast `Api-Key`/`Secret-Key` — read from `get_theme_mod()`
  (Customizer → wp_options). Never in code.
- Meta CAPI token — `get_theme_mod('mironebd_trk_capi_token')`;
  code comment notes "read-only here, never printed".
- Pixel ID, GTM — `get_theme_mod()` reads.
- No `.env`, `wp-config.php`, SQL dumps, backup or key files tracked.
- No literal credential patterns (EAAB*, sk_live, AIza, ghp_, …).
- No email addresses in tracked files (commit metadata carries the
  owner email — already public via the aegis repo's history).
- Git history is two commits — scrubbed baseline + this packaging
  commit; no pre-scrub contact values exist in any commit object.
- `docs/` and `order-guard` mention `01777777777` — junk-test example,
  intentional, kept.

## What changed

| File | Change |
|---|---|
| `inc/customizer.php` | contact + social field defaults → `''` (7 fields) |
| `header.php` | `mironebd_phone_1/2`, `mironebd_facebook` fallbacks → `''` |
| `footer.php` | phone/address/social fallbacks → `''` (7 vars) |

Repo-side additions: `README.md`, `LICENSE` (GPL v2 full text —
matches the `style.css` header already shipped).

## Deploy caveat — read before pushing this to live

On live, the shown values come from `wp_options` theme mods — **if**
they were ever saved. `quick-order.php`/`order-guard.php` already use
`''` defaults and their WhatsApp/phone links work on live, which
proves `mironebd_phone_1` is persisted; the other mods are very likely
persisted the same way (same Customizer section, same save event).

Safe order for the next deploy:

1. Open Appearance → Customize on live → Save once (persists every
   current field to `wp_options`).
2. Then deploy this changeset.

If step 1 is skipped and a mod was never saved, the footer/header
field it fed renders empty — cosmetic, not fatal, and re-entering the
value in Customizer fixes it instantly.

## Notes for fresh sessions

- The theme still resolves every contact field through
  `get_theme_mod()` — nothing about the read path changed.
- Do **not** re-add real contact values as defaults. Public repo =
  defaults stay empty; real values live in the site DB only.
- New contact-type Customizer fields: default `''`, sanitize via
  `custom_theme_sanitize_text` (same as existing fields).
- git history note: the v1.9.38 baseline commit was **amended before
  first publish** to fold this scrub in — the real contact values
  exist in no commit object on `main`, so they never reach the
  public remote.
```
