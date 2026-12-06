<?php
/**
 * Zero-dependency strict E_ALL PHP 8.0-8.4+ unit test runner for MultiBasa.
 *
 * Run: php -d error_reporting=32767 -d display_errors=1 tests/multibasa/run-tests.php
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$mlbs_plugin_dir = dirname( __DIR__, 2 ) . '/wordpress/wp-content/plugins/multibasa/';
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', $mlbs_plugin_dir );
}

require_once __DIR__ . '/fs-stub.php';

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( string $text, bool $remove_breaks = false ): string {
		$text = preg_replace( '@<(script|style)[^>]*?>.*?</\1>@si', '', $text ) ?? '';
		$text = strip_tags( $text );
		if ( $remove_breaks ) {
			$text = preg_replace( '/[\r\n\t ]+/', ' ', $text ) ?? '';
		}
		return trim( $text );
	}
}
if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( mixed $value ): mixed {
		if ( is_string( $value ) ) {
			return stripslashes( $value );
		}
		if ( is_array( $value ) ) {
			return array_map( 'wp_unslash', $value );
		}
		return $value;
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( string $str ): string {
		return wp_strip_all_tags( $str, true );
	}
}
if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( string $text ): string {
		$clean = strip_tags( $text, '<a><strong><b><em><i><span><br><code><small><abbr><p><div><ul><ol><li>' );
		$clean = (string) preg_replace( '/\s(?:on[a-z]+|style)\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean );
		$clean = (string) preg_replace( '/\b(href|src)\s*=\s*("|\')\s*(?:javascript|vbscript|data):[^"\']*\2/i', '$1=$2#$2', $clean );
		return $clean;
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( string $key ): string {
		return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) );
	}
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( string $url, int $component = -1 ): mixed {
		return parse_url( $url, $component );
	}
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8', false );
	}
}
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8', false );
	}
}
if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( string $url ): string {
		$url = trim( $url );
		if ( '' === $url || preg_match( '/^\s*(?:javascript|vbscript|data|file|filesystem|blob):/i', $url ) ) {
			return '';
		}
		return $url;
	}
}
if ( ! function_exists( 'wp_add_inline_script' ) ) {
	function wp_add_inline_script( string $handle, string $data, string $position = 'after' ): bool {
		$GLOBALS['mlbs_test_inline_scripts'][ $handle ][ $position ][] = $data;
		return true;
	}
}

// Convert every Warning, Notice, and E_DEPRECATED into an exception.
set_error_handler(
	static function ( int $severity, string $message, string $file, int $line ): bool {
		if ( 0 === ( error_reporting() & $severity ) ) {
			return false;
		}
		throw new \ErrorException( $message, 0, $severity, $file, $line );
	}
);

spl_autoload_register(
	static function ( string $class_name ): void {
		$pro_prefix = 'MultiBasa\\Pro\\';
		$pro_len    = strlen( $pro_prefix );
		if ( 0 === strncmp( $pro_prefix, $class_name, $pro_len ) ) {
			$pro_dir = dirname( ABSPATH ) . '/multibasa-pro/src/';
			$file    = $pro_dir . str_replace( '\\', '/', substr( $class_name, $pro_len ) ) . '.php';
			if ( file_exists( $file ) ) {
				require $file;
			}
			return;
		}
		$prefix   = 'MultiBasa\\';
		$base_dir = ABSPATH . 'src/';
		$len      = strlen( $prefix );
		if ( 0 !== strncmp( $prefix, $class_name, $len ) ) {
			return;
		}
		$file = $base_dir . str_replace( '\\', '/', substr( $class_name, $len ) ) . '.php';
		if ( file_exists( $file ) ) {
			require $file;
		}
	}
);

$passed = 0;
$failed = 0;
$files  = glob( __DIR__ . '/*Test.php' );
if ( is_array( $files ) ) {
	foreach ( $files as $test_file ) {
		require_once $test_file;
		$class_name = basename( $test_file, '.php' );
		if ( ! class_exists( $class_name ) ) {
			continue;
		}
		$instance = new $class_name();
		foreach ( get_class_methods( $instance ) as $method ) {
			if ( ! str_starts_with( $method, 'test_' ) ) {
				continue;
			}
			try {
				$instance->$method();
				echo "PASS: {$class_name}::{$method}\n";
				++$passed;
			} catch ( \Throwable $e ) {
				fwrite( STDERR, "FAIL: {$class_name}::{$method} — {$e->getMessage()} ({$e->getFile()}:{$e->getLine()})\n" );
				++$failed;
			}
		}
	}
}

echo "----------------------------------------\n";
echo "PHP " . PHP_VERSION . " Test Summary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
