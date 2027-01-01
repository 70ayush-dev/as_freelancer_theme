# Visual regression (reference HTML vs TYPO3)

Compares `Build/ReferenceDesign/demo/index.html` (hash routes) with the seeded demo site (`as-freelancer:seed-demo`) on viewports **1440**, **1024**, **768**, and **390**. Screenshots target the `<main>` region; the language switcher is hidden in TYPO3 captures (intentional deviation — not in reference SPA).

## Local run

```bash
composer test:functional   # optional sanity
npm ci
npm run e2e:prepare        # seeds TYPO3 functional instance + writes Build/E2E/runtime-env.json
npm run test:e2e
```

Artifacts: `Build/E2E/artifacts/` (side-by-side PNGs + `diff-report.txt`). HTML report: `Build/E2E/report/`.

Reference PNG baselines for `toHaveScreenshot` (if enabled) live under `Tests/E2E/snapshots/` (git `export-ignore`).