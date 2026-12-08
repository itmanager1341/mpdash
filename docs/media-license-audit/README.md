# MortgagePoint Media License Audit

Read-only audit of the themortgagepoint.com WordPress media library (production,
`mortgagepoint` WP Engine install) to identify potentially unlicensed stock
images ahead of copyright claims. Generated 2026-12-08.

## Background

- ~8,823 media attachments, uploaded Nov 2023 → present.
- Stated norm: images are "original or licensed via Adobe Stock."
- Real exposure surfaced by a copyright claim: images grabbed from stock sites
  the company never had an account with (e.g. Yay Images), **renamed to generic
  filenames** (`2024-1.jpg`) with metadata stripped — invisible to filename/EXIF
  matching. Those offending files are typically pulled one-at-a-time per claim,
  leaving broken images on the article.

## Two-layer method

1. **Metadata fingerprint** (`scripts/mp_media_audit.php`) — classifies each
   attachment by Adobe asset-ID filenames and the IPTC `credit` field WordPress
   captured at upload (`"<contributor> - stock.adobe.com"`, Getty/Shutterstock/
   iStock, etc.). Catches *labeled* stock. Cannot catch renamed/stripped grabs.
2. **Usage + age map** (`scripts/mp_usage_map.php`) — maps every image to the
   article(s) that use it (featured + in-body) and the publish year, so the
   pool can be filtered by "old / unused" for low-risk removal.
   NOTE: does NOT yet scan Elementor layouts (`_elementor_data`); "UNUSED" means
   "not on a standard article body or as a featured image" — verify Elementor
   before deleting anything marked UNUSED.

Reverse-image matching (Google Vision / TinEye) is the third layer needed to
catch the renamed/stripped grabs — not yet run; see project notes.

## Files

| File | Rows | What |
|---|---|---|
| `mp_media_audit_full.csv` | 8,823 | Every attachment: source fingerprint, disposition, credit/copyright/caption, `file_missing` flag |
| `mp_review_pool.csv` | 4,574 | The review pool — non-Adobe, non-obvious-original images, with usage + article year |
| `mp_editor_review.csv` | 4,604 | Editor worklist: thumbnail formula + article link + image URL + empty DECISION/notes columns, sorted UNUSED→oldest, high-confidence classes first |

## Disposition / pool classes

- `likely-licensed-adobe` — Adobe asset ID or `stock.adobe.com` credit (presumed licensed; excluded from pool)
- `stock-looking` — descriptive-sentence filename, no fingerprint (classic stock-photo tell)
- `nonadobe-stock` — Getty / Shutterstock / iStock / Depositphotos / 123rf fingerprint
- `free-stock` — Unsplash / Pexels / Pixabay
- `credited-source` — credited to a name (often photographer/original)
- `ambiguous` — short filename, could be original (headshot/company) or stock — needs eyes
- (excluded from pool: charts, logos, headshots, screenshots, icons/docs — presumed original)

## Caveats

- `likely-licensed-adobe` = Adobe *origin*, not proof of purchase on your account.
  Verify against the Adobe Stock license history export (12,336 licenses).
- Non-Adobe stock (Getty etc.) is flagged, NOT assumed unlicensed — the company
  licensed Getty historically; check provider records / counsel per image.
- `ambiguous` class is noisy; do not bulk-delete on class alone.
- Traffic (GA4) not yet joined — needed for the "old AND low-traffic" filter.
