<?php
/**
 * Local GDPR-safe image cache under wp-content/uploads/instagram-hashtag/.
 */

defined( 'ABSPATH' ) || exit;

class IGHF_Image_Cache {

	const SUBDIR         = 'instagram-hashtag';
	const MAX_FILE_BYTES = 10485760; // 10 MB

	/**
	 * Get cache directory path and base URL.
	 *
	 * @return array{dir: string, url: string}
	 */
	public static function get_paths() {
		$upload = wp_upload_dir();
		return array(
			'dir' => trailingslashit( $upload['basedir'] ) . self::SUBDIR,
			'url' => trailingslashit( $upload['baseurl'] ) . self::SUBDIR,
		);
	}

	/**
	 * Ensure the upload cache directory exists and is hardened against directory listing and script execution.
	 *
	 * @return bool
	 */
	public static function ensure_directory() {
		$paths = self::get_paths();
		$dir   = $paths['dir'];

		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return false;
		}

		$index_file = trailingslashit( $dir ) . 'index.php';
		if ( ! file_exists( $index_file ) ) {
			@file_put_contents( $index_file, "<?php
// Silence is golden.
" );
		}

		$htaccess_file = trailingslashit( $dir ) . '.htaccess';
		if ( ! file_exists( $htaccess_file ) ) {
			$rules  = "Options -Indexes\n";
			$rules .= '<FilesMatch "\.(php|phtml|php3|php4|php5|phar)$">' . "\n";
			$rules .= "  <IfModule mod_authz_core.c>\n";
			$rules .= "    Require all denied\n";
			$rules .= "  </IfModule>\n";
			$rules .= "  <IfModule !mod_authz_core.c>\n";
			$rules .= "    Order allow,deny\n";
			$rules .= "    Deny from all\n";
			$rules .= "  </IfModule>\n";
			$rules .= "</FilesMatch>\n";
			@file_put_contents( $htaccess_file, $rules );
		}

		return is_dir( $dir ) && wp_is_writable( $dir );
	}

	/**
	 * Initialize the WordPress filesystem API when available.
	 *
	 * @return object|null WP_Filesystem instance or null.
	 */
	private static function get_filesystem() {
		global $wp_filesystem;

		if ( ! $wp_filesystem ) {
			if ( ! function_exists( 'WP_Filesystem' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			WP_Filesystem();
		}

		return $wp_filesystem ? $wp_filesystem : null;
	}

	/**
	 * Delete a cache file via WP_Filesystem or wp_delete_file().
	 *
	 * @param string $filepath Absolute file path.
	 * @return bool True when the file is gone afterwards.
	 */
	private static function delete_file( $filepath ) {
		$filepath = (string) $filepath;
		if ( '' === $filepath || ! file_exists( $filepath ) ) {
			return false;
		}

		$filesystem = self::get_filesystem();
		if ( $filesystem ) {
			$filesystem->delete( $filepath );
		} else {
			wp_delete_file( $filepath );
		}

		return ! file_exists( $filepath );
	}

	/**
	 * Move a temp cache file into place via WP_Filesystem, with a rename fallback.
	 *
	 * @param string $from Source path.
	 * @param string $to   Destination path.
	 * @return bool
	 */
	private static function move_file( $from, $to ) {
		$filesystem = self::get_filesystem();
		if ( $filesystem && $filesystem->move( $from, $to, true ) ) {
			return true;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Fallback when WP_Filesystem is unavailable so cache writes keep working.
		return (bool) @rename( $from, $to );
	}

	/**
	 * Sanitize Instagram media ID for safe filenames.
	 *
	 * @param string $media_id Raw media ID.
	 * @return string
	 */
	public static function sanitize_media_id( $media_id ) {
		return preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $media_id );
	}

	/**
	 * Validate that a remote image URL belongs to Instagram/Meta CDN over HTTPS.
	 *
	 * @param string $url Remote URL.
	 * @return bool
	 */
	public static function is_allowed_remote_url( $url ) {
		$parsed = wp_parse_url( (string) $url );
		if ( ! is_array( $parsed ) || empty( $parsed['scheme'] ) || empty( $parsed['host'] ) ) {
			return false;
		}
		if ( 'https' !== strtolower( $parsed['scheme'] ) ) {
			return false;
		}
		$host    = strtolower( $parsed['host'] );
		$allowed = array( 'cdninstagram.com', 'fbcdn.net', 'instagram.com' );
		foreach ( $allowed as $domain ) {
			if ( $host === $domain || substr( $host, -( strlen( $domain ) + 1 ) ) === '.' . $domain ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Find an existing cached image for a given media ID.
	 *
	 * @param string $media_id Media ID.
	 * @return array|null
	 */
	public static function get_cached( $media_id ) {
		$safe_id = self::sanitize_media_id( $media_id );
		if ( '' === $safe_id ) {
			return null;
		}

		$paths = self::get_paths();
		foreach ( array( 'jpg', 'webp', 'png' ) as $ext ) {
			$filename = 'ig-' . $safe_id . '.' . $ext;
			$filepath = trailingslashit( $paths['dir'] ) . $filename;
			if ( is_file( $filepath ) && filesize( $filepath ) > 0 ) {
				$info = @getimagesize( $filepath );
				return array(
					'url'    => trailingslashit( $paths['url'] ) . $filename,
					'file'   => $filename,
					'width'  => ( is_array( $info ) && ! empty( $info[0] ) ) ? (int) $info[0] : 0,
					'height' => ( is_array( $info ) && ! empty( $info[1] ) ) ? (int) $info[1] : 0,
				);
			}
		}

		return null;
	}

	/**
	 * Download and validate an image from Instagram CDN into the local cache.
	 *
	 * @param string $media_id   Instagram media ID.
	 * @param string $remote_url Remote image URL.
	 * @return array|null Local image metadata or null on failure.
	 */
	public static function cache_image( $media_id, $remote_url ) {
		$existing = self::get_cached( $media_id );
		if ( null !== $existing ) {
			return $existing;
		}

		$safe_id = self::sanitize_media_id( $media_id );
		if ( '' === $safe_id || ! self::is_allowed_remote_url( $remote_url ) ) {
			return null;
		}

		if ( ! self::ensure_directory() ) {
			return null;
		}

		$response = wp_remote_get(
			$remote_url,
			array(
				'timeout'     => 15,
				'redirection' => 3,
				'sslverify'   => true,
				'user-agent'  => 'LentzitHashtagflode/' . IGHF_VERSION . '; ' . home_url( '/' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return null;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return null;
		}

		$body = wp_remote_retrieve_body( $response );
		if ( '' === $body || strlen( $body ) > self::MAX_FILE_BYTES ) {
			return null;
		}

		$paths    = self::get_paths();
		$tmp_path = trailingslashit( $paths['dir'] ) . '.tmp-' . $safe_id . '-' . uniqid( '', true );
		if ( false === @file_put_contents( $tmp_path, $body ) ) {
			return null;
		}

		$info = @getimagesize( $tmp_path );
		if ( ! is_array( $info ) || empty( $info[0] ) || empty( $info[1] ) || empty( $info['mime'] ) ) {
			self::delete_file( $tmp_path );
			return null;
		}

		$mime_map = array(
			'image/jpeg' => 'jpg',
			'image/png'  => 'png',
			'image/webp' => 'webp',
		);

		$mime = strtolower( (string) $info['mime'] );
		if ( ! isset( $mime_map[ $mime ] ) ) {
			self::delete_file( $tmp_path );
			return null;
		}

		$ext      = $mime_map[ $mime ];
		$filename = 'ig-' . $safe_id . '.' . $ext;

		if ( function_exists( 'wp_check_filetype_and_ext' ) ) {
			$checked = wp_check_filetype_and_ext( $tmp_path, $filename, array(
				'jpg'  => 'image/jpeg',
				'png'  => 'image/png',
				'webp' => 'image/webp',
			) );
			if ( empty( $checked['type'] ) || ! isset( $mime_map[ $checked['type'] ] ) ) {
				self::delete_file( $tmp_path );
				return null;
			}
		}

		$final_path = trailingslashit( $paths['dir'] ) . $filename;
		if ( ! self::move_file( $tmp_path, $final_path ) ) {
			self::delete_file( $tmp_path );
			return null;
		}

		return array(
			'url'    => trailingslashit( $paths['url'] ) . $filename,
			'file'   => $filename,
			'width'  => (int) $info[0],
			'height' => (int) $info[1],
		);
	}

	/**
	 * Remove cached image files that are no longer referenced by active posts.
	 *
	 * @param array $active_media_ids List of active media IDs.
	 * @return int Number of deleted files.
	 */
	public static function prune_unused( $active_media_ids ) {
		$paths = self::get_paths();
		$dir   = $paths['dir'];
		if ( ! is_dir( $dir ) ) {
			return 0;
		}

		$keep = array();
		foreach ( (array) $active_media_ids as $id ) {
			$safe = self::sanitize_media_id( $id );
			if ( '' !== $safe ) {
				$keep[ $safe ] = true;
			}
		}

		$deleted = 0;
		$files   = glob( trailingslashit( $dir ) . 'ig-*.*' );
		if ( ! is_array( $files ) ) {
			return 0;
		}

		foreach ( $files as $filepath ) {
			$base = basename( $filepath );
			if ( preg_match( '/^ig-([a-zA-Z0-9_-]+)\.(jpg|png|webp)$/', $base, $m ) ) {
				if ( ! isset( $keep[ $m[1] ] ) && self::delete_file( $filepath ) ) {
					$deleted++;
				}
			}
		}

		return $deleted;
	}

	/**
	 * Delete all cached image files (keeps .htaccess and index.php).
	 *
	 * @return int Number of deleted files.
	 */
	public static function clear_all() {
		$paths = self::get_paths();
		$dir   = $paths['dir'];
		if ( ! is_dir( $dir ) ) {
			return 0;
		}

		$deleted = 0;
		$files   = glob( trailingslashit( $dir ) . 'ig-*.*' );
		if ( is_array( $files ) ) {
			foreach ( $files as $filepath ) {
				if ( is_file( $filepath ) && self::delete_file( $filepath ) ) {
					$deleted++;
				}
			}
		}
		return $deleted;
	}

	/**
	 * Return local cache file count and total size in bytes.
	 *
	 * @return array{count: int, bytes: int}
	 */
	public static function get_stats() {
		$paths = self::get_paths();
		$dir   = $paths['dir'];
		$count = 0;
		$bytes = 0;

		if ( is_dir( $dir ) ) {
			$files = glob( trailingslashit( $dir ) . 'ig-*.*' );
			if ( is_array( $files ) ) {
				foreach ( $files as $filepath ) {
					if ( is_file( $filepath ) ) {
						$count++;
						$bytes += (int) filesize( $filepath );
					}
				}
			}
		}

		return array(
			'count' => $count,
			'bytes' => $bytes,
		);
	}
}
