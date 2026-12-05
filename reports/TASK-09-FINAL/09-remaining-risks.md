# Remaining Risks

1. WPCS/PHPCS is not clean: 433 errors and 167 warnings remain.
2. Full npm audit reports 78 development/build dependency advisories; runtime-only dependency audit is clean, but build provenance still needs remediation or documented owner decision.
3. PHP 8.0, 8.3, and 8.4, Nginx, multisite, custom upload layouts, and complete authenticated browser role matrix were not executed.
4. The final clean ZIP was activated, but the temporary instance shared the local uploads/debug-log path, preventing a pristine WP_DEBUG log claim.
5. Direct third-party AI integration remains a WordPress.org compatibility consideration. The email calls it a recommendation to consider WordPress AI Client migration; it was not treated as an automatic false positive.
