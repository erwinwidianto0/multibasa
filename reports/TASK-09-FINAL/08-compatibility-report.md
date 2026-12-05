# Compatibility Report

| Target | Result |
|---|---|
| WordPress 7.1.5 | Tested locally; activation and frontend probes passed. |
| WordPress 6.4 minimum | Static compatibility strategy tested; no live 6.4 installation available. |
| PHP 8.2.4 | Tested; lint/verifier/tests passed. |
| PHP 8.0 | Not executed; syntax target only. |
| PHP 8.3/8.4 | Not executed; syntax target only. |
| MariaDB 10.4.28 | Clean activation tested. |
| Apache/XAMPP | Local HTTP tested. |
| Nginx | Not tested. |
| Custom uploads | Static storage tests only. |
| Multisite | Not tested. |

Unexecuted environments remain a release blocker under the requested final gate.
