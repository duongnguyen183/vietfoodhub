# Local fonts

The Theme includes Noto Sans and Noto Serif WOFF2 assets, original and compact extended subsets.

- `r16-4-1/`: original local font pack with Latin, Latin Extended and Vietnamese subsets.
- `r16-4-1-1/`: compact extended subsets, with the original pack retained for fallback coverage.
- Each directory includes its stylesheet, manifest and OFL notices. The original archive is retained as a historical asset.

The Theme selects a complete local pack in `includes/enqueue.php`, preferring the compact pack when all required files are available. Preserve both packs and their relative paths. If local assets are incomplete, the existing enqueue fallback applies.

The manifests document source URLs and hashes; no font regeneration or new binary verification was performed in this documentation update. Keep OFL notices with the fonts and verify redistribution requirements before publishing a modified pack.
