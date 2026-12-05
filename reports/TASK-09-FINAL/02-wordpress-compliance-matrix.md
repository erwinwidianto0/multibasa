# WordPress Compliance Matrix

| Area | Result | Evidence |
|---|---|---|
| Slug/version | Pass | `multibasa`, version `1.0.0` preserved. |
| GPL metadata | Pass | GPL-2.0-or-later metadata and third-party notice present. |
| Free/Pro boundary | Pass with review caveat | Free ZIP contains no `multibasa-pro` source; only external integration hooks. |
| Permission callbacks | Pass for static/unauthenticated checks | REST inventory and regression suite; authenticated matrix incomplete. |
| Upload/storage | Pass in source tests | Uploads resolver, traversal/symlink checks, raster validation, and ZIP inventory verified. |
| Activation | Pass on clean isolated DB | Final ZIP activated without plugin activation error. |
| Plugin Check | Pass for Free | WP-CLI result: `Success: Checks complete. No errors found.` |
| WPCS | Fail | 433 errors, 167 warnings. |
| Release ZIP | Pass integrity | `unzip -t` passed for Free and Pro. |
| Submission | Not performed | No WordPress.org upload or email reply. |
