#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -lt 3 ]; then
  echo "Usage: $0 <target-parent-dir> <plugin-slug> <PhpNamespace> [folder-name]"
  echo "Example (monorepo): $0 /Applications/XAMPP/xamppfiles/htdocs/ide lingua-craft-wp LinguaCraftWP plugin"
  exit 1
fi

PARENT_DIR="$1"
SLUG="$2"
NAMESPACE="$3"
FOLDER_NAME="${4:-$SLUG}"
PLUGIN_DIR="${PARENT_DIR%/}/${FOLDER_NAME}"
PREFIX="$(printf '%s' "$SLUG" | tr '-' '_' | tr '[:upper:]' '[:lower:]')"
CONST_PREFIX="$(printf '%s' "$PREFIX" | tr '[:lower:]' '[:upper:]')"

DIRS=(
  "$PLUGIN_DIR/src/Core"
  "$PLUGIN_DIR/src/Database"
  "$PLUGIN_DIR/src/Providers"
  "$PLUGIN_DIR/src/Engine"
  "$PLUGIN_DIR/src/Integrations"
  "$PLUGIN_DIR/src/Frontend"
  "$PLUGIN_DIR/src/Admin"
  "$PLUGIN_DIR/src/Pro"
  "$PLUGIN_DIR/assets/src"
  "$PLUGIN_DIR/assets/build"
  "$PLUGIN_DIR/assets/flags"
  "$PLUGIN_DIR/languages"
  "$PLUGIN_DIR/tests"
)

for d in "${DIRS[@]}"; do
  mkdir -p "$d"
  cat > "$d/index.php" <<'IDX'
<?php
// Silence is golden.
IDX
done

cat > "$PLUGIN_DIR/index.php" <<'IDX'
<?php
// Silence is golden.
IDX

cat > "$PLUGIN_DIR/${SLUG}.php" <<EOF
<?php
/**
 * Plugin Name:       ${NAMESPACE} - AI WordPress Translator (BYOK)
 * Plugin URI:        https://example.com/${SLUG}
 * Description:       Full-featured BYOK AI translation plugin for WordPress, WooCommerce, Elementor, SEO metadata, and .po/.mo/.l10n.php strings.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Your Name
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ${SLUG}
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:      9.8
 *
 * @package ${NAMESPACE}
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( '${CONST_PREFIX}_VERSION', '1.0.0' );
define( '${CONST_PREFIX}_FILE', __FILE__ );
define( '${CONST_PREFIX}_DIR', plugin_dir_path( __FILE__ ) );
define( '${CONST_PREFIX}_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	static function ( string \$class_name ): void {
		\$prefix   = '${NAMESPACE}\\\\';
		\$base_dir = ${CONST_PREFIX}_DIR . 'src/';
		\$len      = strlen( \$prefix );
		if ( 0 !== strncmp( \$prefix, \$class_name, \$len ) ) {
			return;
		}
		\$relative_class = substr( \$class_name, \$len );
		\$file           = \$base_dir . str_replace( '\\\\', '/', \$relative_class ) . '.php';
		if ( file_exists( \$file ) ) {
			require \$file;
		}
	}
);

register_activation_hook( __FILE__, array( '${NAMESPACE}\\Core\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( '${NAMESPACE}\\Core\\Deactivator', 'deactivate' ) );

// Declare WooCommerce High-Performance Order Storage (HPOS) compatibility.
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				__FILE__,
				true
			);
		}
	}
);

// WordPress 6.7+ rule: load plugin textdomain on 'init' (never earlier on 'plugins_loaded').
add_action(
	'init',
	static function (): void {
		load_plugin_textdomain(
			'${SLUG}',
			false,
			dirname( plugin_basename( __FILE__ ) ) . '/languages'
		);
	},
	1
);

add_action(
	'plugins_loaded',
	static function (): void {
		if ( class_exists( '${NAMESPACE}\\Core\\Plugin' ) ) {
			\\${NAMESPACE}\\Core\\Plugin::instance()->boot();
		}
	}
);
EOF

cat > "$PLUGIN_DIR/uninstall.php" <<EOF
<?php
/**
 * Multisite-safe uninstall cleanup for ${NAMESPACE}.
 *
 * @package ${NAMESPACE}
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

\$cleanup_site = static function (): void {
	\$settings = get_option( '${PREFIX}_settings', array() );
	if ( ! is_array( \$settings ) || empty( \$settings['delete_data_on_uninstall'] ) ) {
		return;
	}

	global \$wpdb;
	\$tables = array(
		\$wpdb->prefix . '${PREFIX}_translations',
		\$wpdb->prefix . '${PREFIX}_glossary',
		\$wpdb->prefix . '${PREFIX}_jobs',
		\$wpdb->prefix . '${PREFIX}_logs',
	);

	foreach ( \$tables as \$table ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		\$wpdb->query( "DROP TABLE IF EXISTS {\$table}" );
	}

	delete_option( '${PREFIX}_settings' );
	delete_option( '${PREFIX}_db_version' );
	delete_option( '${PREFIX}_api_keys' );
};

if ( is_multisite() ) {
	\$site_ids = get_sites( array( 'fields' => 'ids' ) );
	foreach ( \$site_ids as \$site_id ) {
		switch_to_blog( (int) \$site_id );
		\$cleanup_site();
		restore_current_blog();
	}
} else {
	\$cleanup_site();
}
EOF

cat > "$PLUGIN_DIR/readme.txt" <<EOF
=== ${NAMESPACE} - AI WordPress Translator (BYOK) ===
Contributors: yourusername
Tags: translate, multilingual, ai translator, woocommerce, po mo
Requires at least: 6.4
Tested up to: 6.8
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Full-featured Bring-Your-Own-Key (BYOK) AI translation plugin for WordPress, WooCommerce, Elementor, SEO metadata, and .po/.mo/.l10n.php files.

== Description ==

Translate WordPress posts, pages, custom post types, Gutenberg blocks, Elementor layouts, WooCommerce products (HPOS-compatible), Yoast/Rank Math SEO metadata, and theme/plugin .po/.mo/.l10n.php strings using your own API key (Google Gemini, DeepL, OpenAI/OpenRouter, or self-hosted LibreTranslate).

== Third-Party Services ==

This plugin connects to external AI translation APIs **only** when triggered by an administrator using their own configured API key (BYOK):

* **Google Gemini API** — Used to translate selected text segments when Google Gemini is chosen as provider. Terms: https://ai.google.dev/gemini-api/terms | Privacy: https://policies.google.com/privacy
* **DeepL API** — Used to translate selected text segments when DeepL is chosen. Terms: https://www.deepl.com/en/pro-license | Privacy: https://www.deepl.com/en/privacy
* **OpenAI / OpenAI-Compatible API** — Used to translate selected text segments when configured by the site owner. Terms: https://openai.com/policies/terms-of-use | Privacy: https://openai.com/policies/privacy-policy

No data is transmitted to the plugin author's servers. All translations are cached locally in your WordPress database.

== Installation ==

1. Upload the plugin folder to \`/wp-content/plugins/${SLUG}\` or install via the WordPress Plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Open **${NAMESPACE}** in WP Admin, select target languages, and enter your preferred BYOK API key.

== Changelog ==

= 1.0.0 =
* Initial production release.
EOF

cat > "$PLUGIN_DIR/phpcs.xml.dist" <<EOF
<?xml version="1.0"?>
<ruleset name="${NAMESPACE} WordPress Coding Standards">
	<description>WPCS + PHP 8.0-8.4+ Compatibility ruleset.</description>
	<file>.</file>
	<exclude-pattern>/vendor/*</exclude-pattern>
	<exclude-pattern>/node_modules/*</exclude-pattern>
	<exclude-pattern>/assets/build/*</exclude-pattern>
	<exclude-pattern>/tests/*</exclude-pattern>

	<arg value="ps"/>
	<arg name="extensions" value="php"/>
	<arg name="colors"/>

	<config name="minimum_wp_version" value="6.4"/>
	<config name="testVersion" value="8.0-"/>

	<rule ref="WordPress-Core"/>
	<rule ref="WordPress-Extra"/>
	<rule ref="WordPress.WP.I18n">
		<properties>
			<property name="text_domain" type="array">
				<element value="${SLUG}"/>
			</property>
		</properties>
	</rule>
	<rule ref="WordPress.NamingConventions.PrefixAllGlobals">
		<properties>
			<property name="prefixes" type="array">
				<element value="${PREFIX}"/>
				<element value="${NAMESPACE}"/>
			</property>
		</properties>
	</rule>
</ruleset>
EOF

cat > "$PLUGIN_DIR/tests/run-tests.php" <<EOF
<?php
/**
 * Zero-dependency strict E_ALL PHP 8.0-8.4+ unit test runner for ${NAMESPACE}.
 *
 * Run: php -d error_reporting=32767 -d display_errors=1 tests/run-tests.php
 *
 * @package ${NAMESPACE}\\Tests
 */

declare(strict_types=1);

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}

// Convert every Warning, Notice, and E_DEPRECATED into an exception.
set_error_handler(
	static function ( int \$severity, string \$message, string \$file, int \$line ): bool {
		if ( 0 === ( error_reporting() & \$severity ) ) {
			return false;
		}
		throw new \\ErrorException( \$message, 0, \$severity, \$file, \$line );
	}
);

spl_autoload_register(
	static function ( string \$class_name ): void {
		\$prefix   = '${NAMESPACE}\\\\';
		\$base_dir = dirname( __DIR__ ) . '/src/';
		\$len      = strlen( \$prefix );
		if ( 0 !== strncmp( \$prefix, \$class_name, \$len ) ) {
			return;
		}
		\$file = \$base_dir . str_replace( '\\\\', '/', substr( \$class_name, \$len ) ) . '.php';
		if ( file_exists( \$file ) ) {
			require \$file;
		}
	}
);

\$passed = 0;
\$failed = 0;
\$files  = glob( __DIR__ . '/*Test.php' );
if ( is_array( \$files ) ) {
	foreach ( \$files as \$test_file ) {
		require_once \$test_file;
		\$class_name = basename( \$test_file, '.php' );
		if ( ! class_exists( \$class_name ) ) {
			continue;
		}
		\$instance = new \$class_name();
		foreach ( get_class_methods( \$instance ) as \$method ) {
			if ( ! str_starts_with( \$method, 'test_' ) ) {
				continue;
			}
			try {
				\$instance->\$method();
				echo "PASS: {\$class_name}::{\$method}\\n";
				++\$passed;
			} catch ( \\Throwable \$e ) {
				fwrite( STDERR, "FAIL: {\$class_name}::{\$method} — {\$e->getMessage()} ({\$e->getFile()}:{\$e->getLine()})\\n" );
				++\$failed;
			}
		}
	}
}

echo "----------------------------------------\\n";
echo "PHP " . PHP_VERSION . " Test Summary: {\$passed} passed, {\$failed} failed.\\n";
exit( \$failed > 0 ? 1 : 0 );
EOF

cat > "$PLUGIN_DIR/.distignore" <<'EOF'
.git
.gitignore
.distignore
node_modules
assets/src
tests
phpunit.xml
phpunit.xml.dist
phpcs.xml
phpcs.xml.dist
phpstan.neon
composer.lock
package-lock.json
*.log
.DS_Store
EOF

cat > "$PLUGIN_DIR/composer.json" <<EOF
{
  "name": "local/${SLUG}",
  "description": "Full BYOK AI WordPress Translation Plugin (PHP 8.0-8.4+ compatible)",
  "type": "wordpress-plugin",
  "license": "GPL-2.0-or-later",
  "require": {
    "php": ">=8.0"
  },
  "autoload": {
    "psr-4": {
      "${NAMESPACE}\\\\": "src/"
    }
  },
  "scripts": {
    "lint": "find src tests -name '*.php' -print0 | xargs -0 -n1 php -l",
    "test": "php -d error_reporting=32767 -d display_errors=1 tests/run-tests.php"
  }
}
EOF

cat > "$PLUGIN_DIR/package.json" <<EOF
{
  "name": "${SLUG}",
  "version": "1.0.0",
  "private": true,
  "scripts": {
    "start": "wp-scripts start assets/src/admin/index.js --output-path=assets/build/admin",
    "build": "wp-scripts build assets/src/admin/index.js --output-path=assets/build/admin",
    "build:blocks": "wp-scripts build --webpack-src-dir=assets/src/blocks --output-path=assets/build/blocks"
  },
  "devDependencies": {
    "@wordpress/scripts": "^30.0.0"
  }
}
EOF

echo "Scaffolded full PHP 8.0-8.4+ / WP 6.4-6.8+ AI Translator plugin at: $PLUGIN_DIR"
