# Plugin Check Report

Tool: WP-CLI 3.0.1 with the installed Plugin Check 2.2.0 plugin.

Command executed against the current Free plugin:

```text
wp plugin check multibasa --path=wordpress --allow-root
```

Actual result:

```text
Success: Checks complete. No errors found.
```

The earlier attempt to force obsolete check slugs (`plugin_repo`, `security`) was rejected by this Plugin Check version because those slugs do not exist. It is not counted as a pass. The Free plugin's normal Plugin Check command is the valid result recorded above.

The internal verifier also reported `0 failure(s), 0 warning(s)` for Free and Pro.
