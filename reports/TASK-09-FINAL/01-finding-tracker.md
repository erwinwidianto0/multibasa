# Complete Finding Tracker

| Review finding | Evidence/status |
|---|---|
| Guideline 5 trialware / language cap | Closed in current Free source and ZIP. Unlimited locale tests pass; no `license` provider or Pro source files in Free ZIP. Extension hooks remain, but no bundled Pro implementation. |
| Arbitrary CSS/JS/PHP insertion | Closed for gettext/custom CSS paths by sanitizer and regression tests. Current source scan finds no user-saved arbitrary JS/PHP; `custom_css` only appears as an Elementor field excluded from translation. |
| REST permission callbacks / IDOR | Closed in regression tests and unauthenticated probes (`401`). Object-level media and post checks are present. Authenticated all-role E2E remains incomplete. |
| Stored XSS / unsafe URLs | Closed for covered translation, visual URL, CSS URL, shortcode, and catalog paths; regression suite passes. Full browser payload matrix remains incomplete. |
| Language file storage | Current production resolver uses `uploads/multibasa/languages`; test-only direct writes are guarded. Official WordPress language directories are read/fallback paths, not MultiBasa write targets. |
| Unclosed output buffer | Legacy fallback has shutdown flush and a regression test. Runtime frontend no longer creates the Elementor missing-callback fatal. |
| Activation/schema failure | Clean final ZIP activation created `translations`, `glossary`, and `logs`; Pro activation separately created `jobs` and `analytics`. |
| URLs/documentation | URLs were verified with real HTTP requests in Task 07; legal/provider documentation is present. |
| PHPCS/WPCS | **Open blocker:** 433 errors and 167 warnings under project `phpcs.xml`. |
| Full npm audit | **Open blocker:** 78 dev/build-tree advisories, including high/critical. Runtime-only audit is 0. |
| Compatibility/E2E | **Open evidence gap:** PHP 8.0/8.3/8.4, Nginx, multisite, and authenticated role/browser tests not run. |
