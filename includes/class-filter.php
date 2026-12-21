<?php
/**
 * Unicode-safe hashtag and hidden-post filtering.
 */

defined( 'ABSPATH' ) || exit;

class IGHF_Filter {

	/**
	 * Lowercase a UTF-8 string safely across PHP 7.4-8.4.
	 *
	 * @param string $value Input string.
	 * @return string
	 */
	public static function to_lower( $value ) {
		$value = (string) $value;
		if ( function_exists( 'mb_strtolower' ) ) {
			return mb_strtolower( $value, 'UTF-8' );
		}
		return strtolower( $value );
	}

	/**
	 * Parse comma-separated hashtags into clean lowercase tags without leading #.
	 *
	 * @param string|array $input Hashtag list.
	 * @return array
	 */
	public static function parse_hashtags( $input ) {
		if ( is_string( $input ) ) {
			$parts = preg_split( '/[\s,;]+/u', $input );
		} elseif ( is_array( $input ) ) {
			$parts = $input;
		} else {
			return array();
		}

		$clean = array();
		foreach ( (array) $parts as $part ) {
			$tag = trim( (string) $part );
			$tag = ltrim( $tag, '#' );
			$tag = trim( $tag );
			if ( '' === $tag ) {
				continue;
			}
			// Keep only valid hashtag characters (Unicode letters, digits, underscore).
			if ( ! preg_match( '/^[\p{L}\p{N}_]+$/u', $tag ) ) {
				continue;
			}
			$lower = self::to_lower( $tag );
			if ( ! in_array( $lower, $clean, true ) ) {
				$clean[] = $lower;
			}
		}

		return $clean;
	}

	/**
	 * Parse hidden post IDs from newline or comma-separated string.
	 *
	 * @param string|array $input Raw hidden IDs.
	 * @return array
	 */
	public static function parse_hidden_ids( $input ) {
		if ( is_string( $input ) ) {
			$parts = preg_split( '/[\s,;]+/', $input );
		} elseif ( is_array( $input ) ) {
			$parts = $input;
		} else {
			return array();
		}

		$ids = array();
		foreach ( (array) $parts as $part ) {
			$id = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) $part ) );
			if ( '' !== $id && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}

	/**
	 * Check if a post caption contains any of the specified hashtags (whole-word Unicode match).
	 *
	 * @param string $caption  Post caption text.
	 * @param array  $hashtags Normalized lowercase hashtags without #.
	 * @return bool
	 */
	public static function caption_matches( $caption, $hashtags ) {
		if ( empty( $hashtags ) ) {
			return true;
		}
		$caption = (string) $caption;
		if ( '' === trim( $caption ) ) {
			return false;
		}

		foreach ( $hashtags as $tag ) {
			$pattern = '/(?:^|[^\p{L}\p{N}_])#' . preg_quote( $tag, '/' ) . '(?![\p{L}\p{N}_])/iu';
			if ( 1 === preg_match( $pattern, $caption ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Filter an array of cached Instagram posts by hashtags, hidden IDs, and count.
	 *
	 * @param array        $posts      Posts array.
	 * @param string|array $hashtags   Hashtag filter (empty = all posts).
	 * @param string|array $hidden_ids Post IDs to exclude.
	 * @param int          $limit      Maximum posts to return.
	 * @return array
	 */
	public static function filter_posts( $posts, $hashtags = '', $hidden_ids = '', $limit = 8 ) {
		if ( ! is_array( $posts ) || empty( $posts ) ) {
			return array();
		}

		$tags   = self::parse_hashtags( $hashtags );
		$hidden = self::parse_hidden_ids( $hidden_ids );
		$limit  = max( 1, min( 50, (int) $limit ) );
		$result = array();

		foreach ( $posts as $post ) {
			if ( ! is_array( $post ) || empty( $post['id'] ) ) {
				continue;
			}
			$id = (string) $post['id'];
			if ( in_array( $id, $hidden, true ) ) {
				continue;
			}
			$caption = isset( $post['caption'] ) ? (string) $post['caption'] : '';
			if ( ! self::caption_matches( $caption, $tags ) ) {
				continue;
			}
			$result[] = $post;
			if ( count( $result ) >= $limit ) {
				break;
			}
		}

		return $result;
	}
}
