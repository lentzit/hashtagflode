<?php
/**
 * Token encryption and masking helper.
 *
 * Uses AES-256-GCM when available, with authenticated AES-256-CBC (HMAC-SHA256) fallback.
 * Also supports defining IGHF_ACCESS_TOKEN in wp-config.php, which overrides DB storage.
 */

defined( 'ABSPATH' ) || exit;

class IGHF_Crypto {

	/**
	 * Whether a wp-config.php constant token is configured.
	 *
	 * @return bool
	 */
	public static function has_constant_token() {
		return defined( 'IGHF_ACCESS_TOKEN' ) && is_string( IGHF_ACCESS_TOKEN ) && '' !== trim( IGHF_ACCESS_TOKEN );
	}

	/**
	 * Get the active plaintext Instagram access token (constant takes precedence).
	 *
	 * @return string
	 */
	public static function get_token() {
		if ( self::has_constant_token() ) {
			return trim( IGHF_ACCESS_TOKEN );
		}

		$settings = ighf_get_settings();
		if ( empty( $settings['access_token_enc'] ) ) {
			return '';
		}

		$decrypted = self::decrypt( (string) $settings['access_token_enc'] );
		return is_string( $decrypted ) ? trim( $decrypted ) : '';
	}

	/**
	 * Mask a token for safe display in admin UI (never exposes full secret).
	 *
	 * @param string $token Plaintext token.
	 * @return string
	 */
	public static function mask_token( $token ) {
		$token = trim( (string) $token );
		$len   = strlen( $token );
		if ( 0 === $len ) {
			return '';
		}
		if ( $len <= 8 ) {
			return '••••••••';
		}
		return '••••••••' . substr( $token, -4 );
	}

	/**
	 * Derive a 32-byte encryption key from WordPress security keys.
	 *
	 * @return string Binary 32-byte key.
	 */
	private static function get_key() {
		$parts = array(
			defined( 'AUTH_KEY' ) ? AUTH_KEY : '',
			defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : '',
			defined( 'AUTH_SALT' ) ? AUTH_SALT : '',
			'instagram-hashtag-v1', // Unchanged so existing encrypted tokens still decrypt after the rename.
		);
		return hash( 'sha256', implode( '|', $parts ), true );
	}

	/**
	 * Encrypt a plaintext string.
	 *
	 * @param string $plaintext Secret value.
	 * @return string Encoded ciphertext or empty string on failure.
	 */
	public static function encrypt( $plaintext ) {
		$plaintext = (string) $plaintext;
		if ( '' === $plaintext || ! function_exists( 'openssl_encrypt' ) ) {
			return '';
		}

		$key     = self::get_key();
		$methods = openssl_get_cipher_methods();

		if ( in_array( 'aes-256-gcm', $methods, true ) ) {
			$iv_len = openssl_cipher_iv_length( 'aes-256-gcm' );
			try {
				$iv = random_bytes( $iv_len );
			} catch ( Exception $e ) {
				return '';
			}
			$tag        = '';
			$ciphertext = openssl_encrypt( $plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'ighf-v1', 16 );
			if ( false === $ciphertext || '' === $tag ) {
				return '';
			}
			return 'v1:gcm:' . base64_encode( $iv . $tag . $ciphertext );
		}

		if ( in_array( 'aes-256-cbc', $methods, true ) ) {
			$iv_len = openssl_cipher_iv_length( 'aes-256-cbc' );
			try {
				$iv = random_bytes( $iv_len );
			} catch ( Exception $e ) {
				return '';
			}
			$ciphertext = openssl_encrypt( $plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
			if ( false === $ciphertext ) {
				return '';
			}
			$mac = hash_hmac( 'sha256', $iv . $ciphertext, $key, true );
			return 'v1:cbc:' . base64_encode( $iv . $mac . $ciphertext );
		}

		return '';
	}

	/**
	 * Decrypt a previously encrypted string.
	 *
	 * @param string $encoded Ciphertext produced by encrypt().
	 * @return string Plaintext or empty string on failure.
	 */
	public static function decrypt( $encoded ) {
		$encoded = (string) $encoded;
		if ( '' === $encoded || ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}

		$key = self::get_key();

		if ( 0 === strpos( $encoded, 'v1:gcm:' ) ) {
			$raw = base64_decode( substr( $encoded, 7 ), true );
			if ( false === $raw ) {
				return '';
			}
			$iv_len = openssl_cipher_iv_length( 'aes-256-gcm' );
			if ( strlen( $raw ) <= $iv_len + 16 ) {
				return '';
			}
			$iv         = substr( $raw, 0, $iv_len );
			$tag        = substr( $raw, $iv_len, 16 );
			$ciphertext = substr( $raw, $iv_len + 16 );
			$plaintext  = openssl_decrypt( $ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'ighf-v1' );
			return false === $plaintext ? '' : $plaintext;
		}

		if ( 0 === strpos( $encoded, 'v1:cbc:' ) ) {
			$raw = base64_decode( substr( $encoded, 7 ), true );
			if ( false === $raw ) {
				return '';
			}
			$iv_len = openssl_cipher_iv_length( 'aes-256-cbc' );
			if ( strlen( $raw ) <= $iv_len + 32 ) {
				return '';
			}
			$iv         = substr( $raw, 0, $iv_len );
			$mac        = substr( $raw, $iv_len, 32 );
			$ciphertext = substr( $raw, $iv_len + 32 );
			$expected   = hash_hmac( 'sha256', $iv . $ciphertext, $key, true );
			if ( ! hash_equals( $expected, $mac ) ) {
				return '';
			}
			$plaintext = openssl_decrypt( $ciphertext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
			return false === $plaintext ? '' : $plaintext;
		}

		return '';
	}
}
