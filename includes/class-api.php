<?php
/**
 * Instagram API client and background sync.
 *
 * Supports both:
 * 1. Instagram API with Unified Login (primary, Meta 2026):
 *    - https://graph.facebook.com/v27.0/me/assigned_instagram_accounts
 *    - https://graph.facebook.com/v27.0/{ig_user_id}/media
 *    - Business Integration System User Access Token (SUAT, typically EAA..., non-expiring)
 * 2. Legacy Instagram API with Instagram Login (fallback):
 *    - https://graph.instagram.com/me
 *    - https://graph.instagram.com/me/media
 *    - https://graph.instagram.com/refresh_access_token
 */

defined( 'ABSPATH' ) || exit;

class IGHF_API {

	const FB_API_BASE            = 'https://graph.facebook.com/v27.0';
	const IG_API_BASE            = 'https://graph.instagram.com';
	const REFRESH_WINDOW_SECONDS = 1296000; // 15 days
	const MIN_REFRESH_AGE        = 86400;   // 24 hours (Meta requirement)

	/**
	 * Determine which API mode to use based on settings and token prefix.
	 *
	 * @param string $token           Plaintext access token.
	 * @param string $configured_mode 'auto', 'unified', or 'instagram_login'.
	 * @return string 'unified' or 'instagram_login'.
	 */
	public static function detect_api_mode( $token, $configured_mode = 'auto' ) {
		$configured_mode = (string) $configured_mode;
		if ( 'unified' === $configured_mode || 'instagram_login' === $configured_mode ) {
			return $configured_mode;
		}

		$trimmed = ltrim( (string) $token );
		if ( 0 === stripos( $trimmed, 'IG' ) ) {
			return 'instagram_login';
		}

		return 'unified';
	}

	/**
	 * Redact any access token or secret from error messages before saving or displaying.
	 *
	 * @param string $message Raw error text.
	 * @param string $token   Active token (optional).
	 * @return string
	 */
	public static function sanitize_error_message( $message, $token = '' ) {
		$message = (string) $message;
		$token   = trim( (string) $token );
		if ( '' !== $token ) {
			$message = str_replace( $token, '[REDACTED]', $message );
			$message = str_replace( rawurlencode( $token ), '[REDACTED]', $message );
		}
		$message = preg_replace( '/(access_token=)[^&\s"\']+/i', '$1[REDACTED]', $message );
		$message = preg_replace( '/\b(?:EAA|IGAA|IGQ)[A-Za-z0-9_-]{12,}\b/', '[REDACTED]', $message );
		return sanitize_text_field( $message );
	}

	/**
	 * Build the media list endpoint URL for the active API mode.
	 *
	 * @param string $mode          'unified' or 'instagram_login'.
	 * @param string $ig_account_id Instagram Account ID (required for unified mode).
	 * @param int    $per_page      Items per page (1-50).
	 * @param string $after         Optional pagination cursor.
	 * @param string $token         Optional access token.
	 * @return string
	 */
	public static function build_media_url( $mode, $ig_account_id, $per_page = 50, $after = '', $token = '' ) {
		$query = array(
			'fields' => 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp',
			'limit'  => max( 1, min( 50, (int) $per_page ) ),
		);
		if ( '' !== $after ) {
			$query['after'] = $after;
		}
		if ( '' !== $token ) {
			$query['access_token'] = $token;
		}

		if ( 'unified' === $mode ) {
			$safe_id = preg_replace( '/[^0-9]/', '', (string) $ig_account_id );
			$base    = self::FB_API_BASE . '/' . $safe_id . '/media';
		} else {
			$base = self::IG_API_BASE . '/me/media';
		}

		return add_query_arg( $query, $base );
	}

	/**
	 * Resolve Instagram account ID and username via Unified Login Graph API.
	 *
	 * @param string $token     Access token.
	 * @param string $manual_id Optional manually configured Instagram Account ID.
	 * @return array{ok: bool, id: string, username: string, error: string}
	 */
	public static function resolve_unified_account( $token, $manual_id = '' ) {
		$manual_id = preg_replace( '/[^0-9]/', '', trim( (string) $manual_id ) );

		if ( '' !== $manual_id ) {
			$username = '';
			$url      = add_query_arg(
				array(
					'fields'       => 'id,username',
					'access_token' => $token,
				),
				self::FB_API_BASE . '/' . $manual_id
			);
			$response = wp_remote_get(
				$url,
				array(
					'timeout'   => 10,
					'sslverify' => true,
				)
			);
			if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
				$body = json_decode( wp_remote_retrieve_body( $response ), true );
				if ( is_array( $body ) && ! empty( $body['username'] ) ) {
					$username = sanitize_text_field( (string) $body['username'] );
				}
			}
			return array(
				'ok'       => true,
				'id'       => $manual_id,
				'username' => $username,
				'error'    => '',
			);
		}

		$url      = add_query_arg(
			array(
				'fields'       => 'id,username',
				'access_token' => $token,
			),
			self::FB_API_BASE . '/me/assigned_instagram_accounts'
		);
		$response = wp_remote_get(
			$url,
			array(
				'timeout'   => 15,
				'sslverify' => true,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'ok'       => false,
				'id'       => '',
				'username' => '',
				'error'    => self::sanitize_error_message( 'Kunde inte nå Graph API: ' . $response->get_error_message(), $token ),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || ! is_array( $body ) || empty( $body['data'] ) || ! is_array( $body['data'] ) ) {
			$api_err = isset( $body['error']['message'] )
				? (string) $body['error']['message']
				: ( 200 === $code ? 'Inga tilldelade Instagram-konton hittades för denna token.' : 'HTTP ' . $code );
			return array(
				'ok'       => false,
				'id'       => '',
				'username' => '',
				'error'    => self::sanitize_error_message( 'Unified Login-uppslag misslyckades: ' . $api_err, $token ),
			);
		}

		$first = $body['data'][0];
		$id    = isset( $first['id'] ) ? preg_replace( '/[^0-9]/', '', (string) $first['id'] ) : '';
		if ( '' === $id ) {
			return array(
				'ok'       => false,
				'id'       => '',
				'username' => '',
				'error'    => 'Ogiltigt Instagram Account ID i svaret från /me/assigned_instagram_accounts.',
			);
		}

		return array(
			'ok'       => true,
			'id'       => $id,
			'username' => ! empty( $first['username'] ) ? sanitize_text_field( (string) $first['username'] ) : '',
			'error'    => '',
		);
	}

	/**
	 * Perform a full sync of Instagram posts and local image cache.
	 *
	 * Never wipes previously cached posts if a transient API error occurs.
	 *
	 * @param bool $force Whether triggered manually by an admin.
	 * @return array{ok: bool, message: string, count: int}
	 */
	public static function sync( $force = false ) {
		$settings = ighf_get_settings();
		$data     = self::get_feed_data();
		$token    = IGHF_Crypto::get_token();

		if ( '' === $token ) {
			$msg = 'Ingen Instagram Access Token är konfigurerad ännu.';
			self::record_error( $data, $msg );
			return array(
				'ok'      => false,
				'message' => $msg,
				'count'   => count( $data['posts'] ),
			);
		}

		$configured_mode = isset( $settings['api_mode'] ) ? (string) $settings['api_mode'] : 'auto';
		$active_mode     = self::detect_api_mode( $token, $configured_mode );
		$ig_account_id   = '';

		if ( 'unified' === $active_mode ) {
			$manual_id = isset( $settings['ig_account_id'] ) ? (string) $settings['ig_account_id'] : '';
			$resolved  = self::resolve_unified_account( $token, $manual_id );

			if ( $resolved['ok'] ) {
				$ig_account_id               = $resolved['id'];
				$data['resolved_account_id'] = $ig_account_id;
				if ( '' !== $resolved['username'] ) {
					$data['account_username'] = $resolved['username'];
				}
			} elseif ( 'auto' === $configured_mode ) {
				// Seamless fallback to legacy Instagram Login when in auto mode.
				$fallback = self::fetch_media_pages( 'instagram_login', '', $token, $settings, $data );
				if ( $fallback['ok'] ) {
					return self::finalize_sync( $fallback['raw_posts'], $fallback['data'], 'instagram_login' );
				}
				$msg = $resolved['error'] . ' (Fallback till Instagram Login misslyckades också: ' . $fallback['error'] . ')';
				$msg = self::sanitize_error_message( $msg, $token );
				self::record_error( $data, $msg );
				return array(
					'ok'      => false,
					'message' => $msg,
					'count'   => count( $data['posts'] ),
				);
			} else {
				$msg = self::sanitize_error_message( $resolved['error'], $token );
				self::record_error( $data, $msg );
				return array(
					'ok'      => false,
					'message' => $msg,
					'count'   => count( $data['posts'] ),
				);
			}
		} else {
			// Legacy Instagram Login: refresh 60-day token when < 15 days remain.
			$refreshed = self::maybe_refresh_token( $token, $settings );
			if ( is_string( $refreshed ) && '' !== $refreshed ) {
				$token = $refreshed;
			}

			$username = self::fetch_ig_login_username( $token );
			if ( '' !== $username ) {
				$data['account_username'] = $username;
			}
		}

		$fetched = self::fetch_media_pages( $active_mode, $ig_account_id, $token, $settings, $data );
		if ( ! $fetched['ok'] ) {
			$msg = self::sanitize_error_message( $fetched['error'], $token );
			self::record_error( $data, $msg );
			return array(
				'ok'      => false,
				'message' => $msg,
				'count'   => count( $data['posts'] ),
			);
		}

		return self::finalize_sync( $fetched['raw_posts'], $fetched['data'], $active_mode );
	}

	/**
	 * Fetch paginated media objects from either Unified Login or Instagram Login endpoint.
	 *
	 * @param string $mode          'unified' or 'instagram_login'.
	 * @param string $ig_account_id Instagram Account ID (for unified mode).
	 * @param string $token         Access token.
	 * @param array  $settings      Plugin settings.
	 * @param array  $data          Current feed data.
	 * @return array{ok: bool, raw_posts: array, data: array, error: string}
	 */
	private static function fetch_media_pages( $mode, $ig_account_id, $token, $settings, $data ) {
		$max_fetch = max( 10, min( 200, (int) $settings['max_fetch'] ) );
		$raw_posts = array();
		$after     = '';
		$pages     = 0;
		$max_pages = 6;

		if ( 'instagram_login' === $mode && empty( $data['account_username'] ) ) {
			$username = self::fetch_ig_login_username( $token );
			if ( '' !== $username ) {
				$data['account_username'] = $username;
			}
		}

		while ( count( $raw_posts ) < $max_fetch && $pages < $max_pages ) {
			$pages++;
			$per_page = min( 50, $max_fetch - count( $raw_posts ) );
			$url      = self::build_media_url( $mode, $ig_account_id, $per_page, $after, $token );

			$response = wp_remote_get(
				$url,
				array(
					'timeout'   => 15,
					'sslverify' => true,
				)
			);

			if ( is_wp_error( $response ) ) {
				return array(
					'ok'        => false,
					'raw_posts' => array(),
					'data'      => $data,
					'error'     => self::sanitize_error_message( 'Kunde inte nå Instagram API: ' . $response->get_error_message(), $token ),
				);
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( 200 !== $code || ! is_array( $body ) || ! isset( $body['data'] ) || ! is_array( $body['data'] ) ) {
				$api_err = isset( $body['error']['message'] ) ? (string) $body['error']['message'] : 'HTTP ' . $code;
				return array(
					'ok'        => false,
					'raw_posts' => array(),
					'data'      => $data,
					'error'     => self::sanitize_error_message( 'Instagram API svarade med fel: ' . $api_err, $token ),
				);
			}

			foreach ( $body['data'] as $item ) {
				if ( is_array( $item ) && ! empty( $item['id'] ) ) {
					$raw_posts[] = $item;
				}
				if ( count( $raw_posts ) >= $max_fetch ) {
					break;
				}
			}

			if ( ! empty( $body['paging']['cursors']['after'] ) && ! empty( $body['paging']['next'] ) ) {
				$after = (string) $body['paging']['cursors']['after'];
			} else {
				break;
			}
		}

		return array(
			'ok'        => true,
			'raw_posts' => $raw_posts,
			'data'      => $data,
			'error'     => '',
		);
	}

	/**
	 * Cache local images, prune unused files, and persist feed data.
	 *
	 * @param array  $raw_posts   Raw media items from API.
	 * @param array  $data        Feed data array.
	 * @param string $active_mode Resolved API mode.
	 * @return array{ok: bool, message: string, count: int}
	 */
	private static function finalize_sync( $raw_posts, $data, $active_mode ) {
		$normalized = array();
		$active_ids = array();

		foreach ( $raw_posts as $item ) {
			$id         = IGHF_Image_Cache::sanitize_media_id( $item['id'] );
			$media_type = isset( $item['media_type'] ) ? strtoupper( (string) $item['media_type'] ) : 'IMAGE';
			if ( '' === $id ) {
				continue;
			}

			$remote_img = '';
			if ( 'VIDEO' === $media_type ) {
				$remote_img = isset( $item['thumbnail_url'] ) ? (string) $item['thumbnail_url'] : '';
			} else {
				$remote_img = isset( $item['media_url'] ) ? (string) $item['media_url'] : '';
			}

			if ( '' === $remote_img ) {
				continue;
			}

			$cached = IGHF_Image_Cache::cache_image( $id, $remote_img );
			if ( null === $cached ) {
				continue;
			}

			$active_ids[] = $id;
			$permalink    = isset( $item['permalink'] ) ? esc_url_raw( (string) $item['permalink'] ) : '';
			if ( '' !== $permalink && 0 !== strpos( $permalink, 'https://www.instagram.com/' ) && 0 !== strpos( $permalink, 'https://instagram.com/' ) ) {
				$permalink = '';
			}

			$normalized[] = array(
				'id'           => $id,
				'caption'      => isset( $item['caption'] ) ? wp_strip_all_tags( (string) $item['caption'] ) : '',
				'media_type'   => in_array( $media_type, array( 'IMAGE', 'CAROUSEL_ALBUM', 'VIDEO' ), true ) ? $media_type : 'IMAGE',
				'image_url'    => $cached['url'],
				'image_width'  => (int) $cached['width'],
				'image_height' => (int) $cached['height'],
				'permalink'    => $permalink,
				'timestamp'    => isset( $item['timestamp'] ) ? sanitize_text_field( (string) $item['timestamp'] ) : '',
			);
		}

		IGHF_Image_Cache::prune_unused( $active_ids );

		$data['posts']             = $normalized;
		$data['last_sync']         = time();
		$data['last_error']        = '';
		$data['last_error_at']     = 0;
		$data['resolved_api_mode'] = $active_mode;

		update_option( IGHF_OPTION_DATA, $data, false );

		return array(
			'ok'      => true,
			'message' => sprintf( 'Synk klar! %d inlägg hämtades och sparades lokalt.', count( $normalized ) ),
			'count'   => count( $normalized ),
		);
	}

	/**
	 * Fetch Instagram username via legacy Instagram Login /me endpoint.
	 *
	 * @param string $token Access token.
	 * @return string
	 */
	private static function fetch_ig_login_username( $token ) {
		$url      = add_query_arg(
			array(
				'fields'       => 'user_id,username',
				'access_token' => $token,
			),
			self::IG_API_BASE . '/me'
		);
		$response = wp_remote_get(
			$url,
			array(
				'timeout'   => 10,
				'sslverify' => true,
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return '';
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			return '';
		}

		if ( ! empty( $body['username'] ) ) {
			return sanitize_text_field( (string) $body['username'] );
		}
		if ( ! empty( $body['data'][0]['username'] ) ) {
			return sanitize_text_field( (string) $body['data'][0]['username'] );
		}

		return '';
	}

	/**
	 * Refresh legacy Instagram Login 60-day access token when < 15 days remain and token is at least 24h old.
	 *
	 * Not called for Unified Login SUAT tokens (which do not expire).
	 *
	 * @param string $token    Current plaintext token.
	 * @param array  $settings Plugin settings.
	 * @return string|null New token if refreshed, null otherwise.
	 */
	public static function maybe_refresh_token( $token, $settings ) {
		if ( IGHF_Crypto::has_constant_token() ) {
			return null;
		}

		$now        = time();
		$updated_at = isset( $settings['token_updated_at'] ) ? (int) $settings['token_updated_at'] : 0;
		$expires_at = isset( $settings['token_expires_at'] ) ? (int) $settings['token_expires_at'] : 0;

		if ( $updated_at > 0 && ( $now - $updated_at ) < self::MIN_REFRESH_AGE ) {
			return null;
		}

		if ( $expires_at > 0 && ( $expires_at - $now ) > self::REFRESH_WINDOW_SECONDS ) {
			return null;
		}

		$url      = add_query_arg(
			array(
				'grant_type'   => 'ig_refresh_token',
				'access_token' => $token,
			),
			self::IG_API_BASE . '/refresh_access_token'
		);
		$response = wp_remote_get(
			$url,
			array(
				'timeout'   => 15,
				'sslverify' => true,
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || empty( $body['access_token'] ) ) {
			return null;
		}

		$new_token  = trim( (string) $body['access_token'] );
		$expires_in = ! empty( $body['expires_in'] ) ? (int) $body['expires_in'] : ( 60 * DAY_IN_SECONDS );
		$encrypted  = IGHF_Crypto::encrypt( $new_token );

		if ( '' !== $encrypted ) {
			$settings['access_token_enc'] = $encrypted;
			$settings['token_updated_at'] = $now;
			$settings['token_expires_at'] = $now + $expires_in;
			update_option( IGHF_OPTION_SETTINGS, $settings, false );
			return $new_token;
		}

		return null;
	}

	/**
	 * Retrieve stored feed data with defaults.
	 *
	 * @return array
	 */
	public static function get_feed_data() {
		$defaults = array(
			'posts'               => array(),
			'last_sync'           => 0,
			'last_error'          => '',
			'last_error_at'       => 0,
			'account_username'    => '',
			'resolved_account_id' => '',
			'resolved_api_mode'   => '',
		);
		$saved = get_option( IGHF_OPTION_DATA, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( $defaults, $saved );
	}

	/**
	 * Save a sanitized error message while keeping existing cached posts intact.
	 *
	 * @param array  $data    Current feed data.
	 * @param string $message Error message.
	 * @return void
	 */
	private static function record_error( $data, $message ) {
		$data['last_error']    = self::sanitize_error_message( (string) $message );
		$data['last_error_at'] = time();
		update_option( IGHF_OPTION_DATA, $data, false );
	}
}
