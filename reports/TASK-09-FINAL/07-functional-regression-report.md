# Functional Regression Report

| Feature | Result |
|---|---|
| Unlimited target languages | Pass: regression test |
| Routing, RTL, hreflang, switcher | Pass: regression tests and HTTP frontend probes |
| Posts/pages/CPT translation paths | Pass: static and regression coverage |
| Menus/taxonomies/widgets/shortcodes | Pass: regression coverage |
| Gettext editor/import/export/compiler | Pass: sanitizer and round-trip tests |
| Live visual translator/media picker | Pass: object-level regression tests; authenticated UI matrix incomplete |
| BYOK providers | Pass: adapter/payload tests; live provider calls not performed with credentials |
| Glossary/roles/RBAC | Pass: unit/static coverage; all live roles not browser-tested |
| Elementor/WooCommerce | Pass: source/unit coverage; broad authenticated browser coverage incomplete |
| Uninstall cleanup | Pass on isolated test database |

Overall: functional regression suite passed, but the complete acceptance matrix is not fully evidenced.
