# block_aiplugin_nav — "Quick Links" (AI Dashboard Quick Links block)

## What it does
A Moodle block that gives site admins and teachers one dashboard showing every LMS Labs
plugin installed on the site: settings/manage/report shortcuts, a Plugin Manager grid
(install/update cards with live version checks), a credits/spend UI, a docs lookup, and
several bundled reports (attendance, course, guardian/parent-link, student). It is
internal LMS Labs infrastructure, not a sold Marketplace plugin — it ties the whole
plugin ecosystem together on one page.

## Architecture / key files
- `block_aiplugin_nav.php` (repo root, ~1700 lines) — the block class. Three registries
  must stay in sync for a plugin to show up correctly:
  - `get_master_plugin_registry()` (~line 135) — drives the Settings/Manage dropdowns and,
    when an entry has a `report_url` key, the **Reports** dropdown too. Add a report link
    for an already-registered plugin by adding `'report_url' => '/local/<component>/<file>.php'`
    to its existing entry — no new top-level entry needed.
  - `get_complete_plugin_registry()` (~line 825) — drives the Plugin Manager install/update
    grid; needs its own entry even for a plugin already in the master registry.
  - A docs-URL lookup table near the bottom of the file — drives each card's Docs button.
  - `PLUGIN_ZIP_CONFIG` is NOT in this repo — it's server-side in the lms-labs.com Replit
    app (`server/routes.ts`, ~line 24600+). Every component in `PLUGIN_ZIP_CONFIG` must also
    appear in `get_complete_plugin_registry()` here, or a Quick Links ZIP upload fails the
    `PIPELINE-CROSS-REGISTRY` safeguard (added after a past incident where an installed
    plugin showed a stale version because the registries had drifted apart).
- `check_versions.php` — server-side proxy for "Check for updates". Calls
  `https://lms-labs.com/api/plugins/versions`, validates the JSON shape, caches it via
  `\block_aiplugin_nav\local\live_feed::store()`, and returns it to the client. Keeps
  prices/versions/spotlight readiness current even without a page reload.
- `amd/src/ui.js` — the big client-side module (Plugin Manager grid, credits UI, spend
  charts, spotlight carousel, unlock flows). The version-compare helper `cmpVersions()`
  (~line 2947) splits a numeric version into its `YYYYMMDD` date prefix and trailing
  sequence and compares those two parts as strings/ints — **never** a naive
  `Number(a) > Number(b)`, which is what the skill's "must use numeric versions, never
  JS numbers" warning is about. Don't simplify this back to a bare numeric comparison.
- `amd/src/spotlight.js`, `amd/src/finder.js` — spotlight carousel and plugin finder/search.
- `attendance_report.php`, `course_report*.php`, `guardian_*.php`, `student_report.php`,
  `management_hub.php` — the bundled report pages the block's Reports dropdown links to.
- `tests/` — `course_report_metrics_test.php`, `guardian_reports_test.php`,
  `plugin_updater_test.php`.

## Release quirks
- Not sold on lms-labs.com's storefront or Moodle Marketplace — it's bundled/internal, so
  `pluginConfig.ts` on the Replit app has no `'block_aiplugin_nav'` entry and there's no
  public plugin/docs page to update on a release. Both are N/A for every release of this
  component, not oversights.
- A release of **any other** LMS Labs plugin that isn't yet in the promoted Quick Links
  ZIP auto-queues a Quick Links companion release (see `replit` skill, "Companion rule").
  Only one Quick Links ZIP can be pending at a time.
- AMD (`amd/build/*.min.js`) only needs rebuilding when `amd/src/*.js` changed. A
  PHP-only change (e.g. a new registry entry/report link) ships with no AMD diff — don't
  assume every release touched the JS.
- Numeric version and release date have matched whichever plugin triggered the companion
  release in every case seen so far (e.g. 23 Dec 2026: `format_aicourse` 3.4.7 and
  `block_aiplugin_nav` 2.7.24 both landed with `numericVersion 2026122300`) — a useful
  signal when diagnosing "why isn't X showing in Quick Links": check whether Quick Links
  itself is installed at that same numeric version on the site in question first.

## How to test
- Test site: `moodle.cbplugins.com` (admin). Log in, land on a course/site dashboard with
  the Quick Links block, open Plugin Manager grid, Settings/Manage/Reports dropdowns.
- `/admin/plugins.php` → search "block_aiplugin_nav" → confirms installed version/numeric
  version. This is the proof of what's actually installed; "Check for updates" via
  `check_versions.php` can lag a few minutes after a release (5-minute HTTP cache + 1-hour
  server cache on the live feed side), so prefer the plugins-overview version for release
  verification.
- Exercise: open the block, confirm every registered plugin's card shows the right
  version/status, and (after a report-link change) confirm the new report appears in the
  Reports dropdown only for sites that also have that plugin at the version the
  `report_url` logic expects (it's left out automatically on an older version, by design
  — not a bug if a brand-new report link doesn't show everywhere at once).

- 25 Dec 2026: `.ainav2-spend` (the "credits deducted" receipt, `amd/src/ui.js` `renderSpend()`)
  had `margin: 0 0 14px` in `styles.css` — no left/right/top margin at all. It sits as a plain
  sibling `<div>` between `.ainav2-core` and `.ainav2-cards`, both of which are `display:grid`
  and get their own 18px left/right inset from padding on the grid container itself; `.ainav2-home`
  has no padding of its own. Because `.ainav2-spend` isn't a grid, it had nothing giving it a
  matching inset, so it rendered flush with the block's outer edges while the tile/card rows
  above and below stayed indented — visibly misaligned. Fixed by giving `.ainav2-spend` itself
  `margin: 14px 18px 14px` to match. Released as 2.7.30. Lesson: any one-off non-grid section
  dropped between `.ainav2-core`/`.ainav2-cards`/`.ainav2-strip` needs its own explicit 18px
  left/right margin — it won't inherit the grid siblings' inset for free.

## Client sites
Internal nav/dashboard block — likely present on most/all client sites running LMS Labs
plugins, not a short named list. No definitive per-client install-version inventory kept
here yet; ask Jamie before assuming a specific client site is or isn't current.

## Gotchas / past fixes
- **24 Dec 2026**: `block_aiplugin_nav.php`'s `get_master_plugin_registry()` and `get_complete_plugin_registry()` each have an early `return require(__DIR__ . '/generated/...')` followed by hundreds of lines of a literal PHP array that look like the real registry (comments, inline docs, even a `'status' => 'testing'` entry) but are **100% dead code** — unreachable after the early return. Don't read or edit that array thinking it's authoritative; it never runs. The real registries are the base64-encoded JSON blobs in `generated/master_registry.php` and `generated/complete_registry.php`, built by `scripts/generate-plugin-catalogue.ts` — which isn't checked into this repo (lives in separate tooling, not found as of this writing). `mod_certificatepro` was in `complete_registry.php` (so it showed in the Plugin Manager grid) but missing entirely from `master_registry.php` (no Settings/Reports dropdown entry) — added by hand-patching the decoded JSON and re-encoding, since the generator script wasn't available. If you ever find the real generator, regenerate from source instead of hand-patching base64 again. Also fixed `classes/payload.php`'s `DOCS_OVERRIDE['Certificate Pro']`, which pointed at the `rto-compliance` docs slug instead of its own `certificate-pro` page (confirmed with the lms-labs.com Replit agent, which named the real slug) — a stale leftover from before Certificate Pro had its own docs page.
- `PIPELINE-CROSS-REGISTRY` safeguard: a plugin in `PLUGIN_ZIP_CONFIG` (Replit) but missing
  from `get_complete_plugin_registry()` (here) fails a Quick Links ZIP upload. Keep both
  in sync whenever a brand-new plugin type is added anywhere in the ecosystem.
- 23 Dec 2026: Jamie asked why a newly-released `format_aicourse` version wasn't showing
  in Quick Links. Root cause was not a registry bug (both PHP registries were correct) —
  it was that the installed copy of Quick Links itself on the site being checked was one
  release behind (2.7.23 vs the live 2.7.24), so it had no idea the new version existed.
  Lesson: when a plugin "isn't showing" in Quick Links, check the installed version of
  `block_aiplugin_nav` on that exact site before suspecting the registries or the compare
  logic.
- 24 Dec 2026: on one client site, `local_chirpvoice` 1.2.14 was
  installed and correctly detected (`is_plugin_installed()` true, settings page resolved),
  but its coverage report still never appeared in the Reports dropdown even on the current
  Quick Links 2.7.24, with caches purged and the exact same report.php URL returning 200
  when fetched directly. Initial diagnosis (wrongly) assumed `local_chirpvoice`'s entry in
  `get_master_plugin_registry()` *did* carry a `report_url` (it's right there in the file,
  with `'report_url' => '/local/chirpvoice/report.php'`) and that the live `is_file()` check
  in `build_settings_manage_reports()` (classes/payload.php) was returning a stale false
  negative from PHP's realpath/stat cache — shipped as 2.7.26's `clearstatcache(true,
  $reportfile)` fix. That fix is harmless but **could never have solved the actual bug**: as
  the entry above (24 Dec 2026, dead-code discovery) explains, `get_master_plugin_registry()`
  never reaches that literal array at all — it early-returns the decoded
  `generated/master_registry.php` catalogue blob instead. Decoding that blob (both in this
  repo and in the actual downloaded 2.7.24 release ZIP) showed `local_chirpvoice` with a
  `settings_url` but **no `report_url` key whatsoever** — so the Reports dropdown never had
  anything to gate on `is_file()` in the first place; nothing was stale, the key was simply
  missing from the data that's actually live. The literal array's `report_url` for
  `local_chirpvoice` is years of accumulated dead code that never shipped. Fix (2.7.27):
  added `report_url` + `report_name` to `local_chirpvoice`'s entry in the base64 JSON blob in
  `generated/master_registry.php` (hand-patched, same method used for `mod_certificatepro`
  above — the real generator script isn't in this repo). Lesson: when a report/settings/manage
  entry seems "correctly registered but still missing" from Quick Links, **decode the actual
  `generated/master_registry.php` blob and check the field is really there** before trusting
  anything read from the literal array further down the file, and before assuming a caching
  bug — the literal array will confidently show you a field that was never live.
- 24 Dec 2026: Jamie asked to double check the "AI Visual Learning has no Quick Links entry"
  finding before trusting it ("are you sure?????"). Re-checking turned up something worse than
  "zero entry": `grep -i visuallearning block_aiplugin_nav.php` genuinely found nothing in the
  **literal** `get_master_plugin_registry()`/`get_complete_plugin_registry()` arrays further
  down the file — but those literal arrays are long-dead code (both functions
  `return require(__DIR__ . '/generated/...registry.php')` several lines **before** reaching
  them; see the 24 Dec entry above about `local_chirpvoice` for the same trap). The real,
  live data is the base64 JSON blob in `generated/master_registry.php` and
  `generated/complete_registry.php`, and mod_visuallearning **did** have an entry there — just
  a broken, stale one: no `plugin_type`/`plugin_name` keys in `master_registry.php` (added
  circa the 1.15.0 era, before those keys were required), a settings-page URL wrongly stuffed
  into `report_url` instead of `settings_url`, an icon (`puzzle-piece`) that was never in
  `amd/src/ui.js`'s `ICONS` map, category `ai_content` instead of `ai_media`, and a stale
  description referencing long-gone 1.15.0 "Try it practice" copy. Net effect: because
  `build_settings_manage_reports()` calls `is_plugin_installed($plugin['plugin_type'],
  $plugin['plugin_name'])` and both were missing/null, the plugin was silently `continue`d out
  of the Settings/Manage/Reports dropdowns entirely — and even if that hadn't skipped it, the
  mislabelled `report_url` would have shown it as a fake "Report" linking to its own settings
  page. The well-formed `complete_registry.php` entry meant it likely still rendered as a tile
  in the Plugin Manager grid, which is probably why a first pass could look "mostly fine".
  Fixed by hand-patching both base64 blobs (same method as the `local_chirpvoice`/
  `mod_certificatepro` fixes above — the real generator, `scripts/generate-plugin-catalogue.ts`,
  isn't in this repo) to a correct, matching entry in both: `plugin_type: mod`,
  `plugin_name: visuallearning`, `settings_url` (not `report_url`) pointing at
  `modsettingvisuallearning`, icon `image` (a real `ICONS` key), category `ai_media` (already
  mapped to the new contract category `media`), and a current description. Also added the
  `DOCS_OVERRIDE` entry ('AI Visual Learning' => 'ai-visual-learning') in `classes/payload.php`
  — confirmed `lms-labs.com/docs/ai-visual-learning` returns 200 — so the Docs pill now
  resolves too. Also added matching entries to the **literal** dead-code arrays in
  `block_aiplugin_nav.php` for human readers/future greps, even though they never execute.
  Released as 2.7.28. **Lesson, stated twice now so it sticks: never grep or edit the literal
  arrays in `block_aiplugin_nav.php` as if they were live — always decode and patch the
  `generated/*.php` base64 blobs, and when a plugin "isn't showing up", check for a
  malformed/stale entry in the blob before concluding there is no entry at all.**
