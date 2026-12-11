<?php
/**
 * Standalone WP_Filesystem-compatible test stub for CLI unit tests.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Mlbs_Test_WP_Filesystem' ) ) {
	class Mlbs_Test_WP_Filesystem {
		public function put_contents( string $file, string $contents, int|false $mode = false ): bool {
			$ok = false !== file_put_contents( $file, $contents );
			if ( $ok && is_int( $mode ) ) {
				@chmod( $file, $mode );
			}
			return $ok;
		}
		public function get_contents( string $file ): string|false {
			return is_file( $file ) ? file_get_contents( $file ) : false;
		}
		public function copy( string $source, string $destination, bool $overwrite = false, int|false $mode = false ): bool {
			if ( ! $overwrite && file_exists( $destination ) ) {
				return false;
			}
			$ok = copy( $source, $destination );
			if ( $ok && is_int( $mode ) ) {
				@chmod( $destination, $mode );
			}
			return $ok;
		}
		public function move( string $source, string $destination, bool $overwrite = false ): bool {
			if ( ! $overwrite && file_exists( $destination ) ) {
				return false;
			}
			return rename( $source, $destination );
		}
		public function delete( string $file, bool $recursive = false, string|false $type = false ): bool {
			if ( 'd' === $type || ( $recursive && is_dir( $file ) && ! is_link( $file ) ) ) {
				return $this->rmdir( $file, $recursive );
			}
			return file_exists( $file ) ? unlink( $file ) : true;
		}
		public function mkdir( string $path, int|false $chmod = false ): bool {
			$mode = is_int( $chmod ) ? $chmod : 0755;
			return is_dir( $path ) || mkdir( $path, $mode );
		}
		public function rmdir( string $path, bool $recursive = false ): bool {
			if ( ! is_dir( $path ) ) {
				return false;
			}
			if ( $recursive ) {
				$entries = $this->dirlist( $path, true, false );
				if ( is_array( $entries ) ) {
					foreach ( $entries as $name => $meta ) {
						$child = rtrim( $path, '/\\' ) . DIRECTORY_SEPARATOR . $name;
						if ( is_dir( $child ) && ! is_link( $child ) ) {
							$this->rmdir( $child, true );
						} else {
							@unlink( $child );
						}
					}
				}
			}
			return rmdir( $path );
		}
		public function chmod( string $file, int|false $mode = false ): bool {
			return is_int( $mode ) ? @chmod( $file, $mode ) : true;
		}
		public function is_writable( string $path ): bool {
			return is_writable( $path );
		}
		public function is_readable( string $path ): bool {
			return is_readable( $path );
		}
		public function exists( string $path ): bool {
			return file_exists( $path );
		}
		public function is_dir( string $path ): bool {
			return is_dir( $path );
		}
		public function is_file( string $path ): bool {
			return is_file( $path );
		}
		public function dirlist( string $path, bool $include_hidden = true, bool $recursive = false ): array|false {
			if ( ! is_dir( $path ) ) {
				return false;
			}
			$items = array();
			$it    = new \FilesystemIterator( $path, \FilesystemIterator::SKIP_DOTS );
			foreach ( $it as $fileinfo ) {
				$name = $fileinfo->getFilename();
				if ( ! $include_hidden && str_starts_with( $name, '.' ) ) {
					continue;
				}
				$full  = $fileinfo->getPathname();
				$type  = is_link( $full ) ? 'l' : ( $fileinfo->isDir() ? 'd' : 'f' );
				$entry = array(
					'name' => $name,
					'type' => $type,
				);
				if ( $recursive && 'd' === $type ) {
					$entry['files'] = $this->dirlist( $full, $include_hidden, true );
				}
				$items[ $name ] = $entry;
			}
			return $items;
		}
	}
}
$GLOBALS['wp_filesystem'] = new Mlbs_Test_WP_Filesystem();

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( mixed $value ): mixed {
		return is_string( $value ) ? stripslashes( $value ) : $value;
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( string $str ): string {
		$clean = preg_replace( '@<(script|style)[^>]*?>.*?</\1>@si', '', $str ) ?? '';
		$clean = preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( $clean ) ) ?? '';
		return trim( $clean );
	}
}
if ( ! function_exists( 'wp_upload_dir' ) ) {
	$GLOBALS['mlbs_test_uploads']     = sys_get_temp_dir() . '/mlbs-uploads-' . bin2hex( random_bytes( 4 ) );
	$GLOBALS['mlbs_test_uploads_url'] = 'https://example.com/wp-content/uploads';
	mkdir( $GLOBALS['mlbs_test_uploads'], 0755, true );
	function wp_upload_dir( ?string $time = null, bool $refresh_cache = false ): array {
		return array(
			'basedir' => (string) $GLOBALS['mlbs_test_uploads'],
			'baseurl' => (string) ( $GLOBALS['mlbs_test_uploads_url'] ?? 'https://example.com/wp-content/uploads' ),
		);
	}
}
if ( ! function_exists( 'wp_mkdir_p' ) ) {
	function wp_mkdir_p( string $target ): bool {
		return is_dir( $target ) || ( is_writable( dirname( $target ) ) && mkdir( $target, 0755, true ) );
	}
}
if ( ! function_exists( 'get_transient' ) ) {
	$GLOBALS['mlbs_test_transients'] = array();
	function get_transient( string $transient ): mixed {
		return $GLOBALS['mlbs_test_transients'][ $transient ] ?? false;
	}
}
if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( string $transient, mixed $value, int $expiration = 0 ): bool {
		$GLOBALS['mlbs_test_transients'][ $transient ] = $value;
		return true;
	}
}
if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( string $transient ): bool {
		unset( $GLOBALS['mlbs_test_transients'][ $transient ] );
		return true;
	}
}
if ( ! function_exists( 'wp_tempnam' ) ) {
	function wp_tempnam( string $filename = '', string $dir = '' ): string {
		$base = '' !== $dir ? $dir : sys_get_temp_dir();
		$tmp  = rtrim( $base, '/\\' ) . DIRECTORY_SEPARATOR . 'mlbs-wp-tmp-' . bin2hex( random_bytes( 4 ) ) . '-' . basename( $filename );
		touch( $tmp );
		return $tmp;
	}
}
if ( ! function_exists( 'wp_delete_file' ) ) {
	function wp_delete_file( string $file ): void {
		if ( file_exists( $file ) && ! is_link( $file ) ) {
			unlink( $file );
		}
	}
}
if ( ! function_exists( 'wp_is_writable' ) ) {
	function wp_is_writable( string $path ): bool {
		return is_writable( $path );
	}
}
