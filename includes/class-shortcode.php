<?php
/**
 * Shortcode [hashtagflode] renderer, [hashtag_instagram] alias, and conditional asset loader.
 */

defined( 'ABSPATH' ) || exit;

class IGHF_Shortcode {

	/**
	 * Instance counter for unique ARIA IDs when multiple feeds appear on one page.
	 *
	 * @var int
	 */
	private static $instance_count = 0;

	/**
	 * Register shortcode and assets.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'hashtagflode', array( __CLASS__, 'render' ) );
		add_shortcode( 'hashtag_instagram', array( __CLASS__, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register CSS/JS without enqueuing globally.
	 *
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style(
			'ighf-styles',
			IGHF_URL . 'assets/css/hashtagflode.css',
			array(),
			IGHF_VERSION
		);
		wp_register_script(
			'ighf-script',
			IGHF_URL . 'assets/js/hashtagflode.js',
			array(),
			IGHF_VERSION,
			true
		);
	}

	/**
	 * Build clean, accessible Swedish alt text from caption with word-boundary truncation.
	 *
	 * @param string $caption Post caption.
	 * @param int    $max_len Maximum length in characters.
	 * @return string
	 */
	public static function build_alt_text( $caption, $max_len = 120 ) {
		$text = wp_strip_all_tags( (string) $caption );
		$text = preg_replace( '/\s+/u', ' ', trim( $text ) );
		if ( '' === $text ) {
			return 'Instagram-inlägg';
		}

		$len = function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
		if ( $len <= $max_len ) {
			return $text;
		}

		$cut = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max_len, 'UTF-8' ) : substr( $text, 0, $max_len );
		$cut = preg_replace( '/\s+\S*$/u', '', $cut );
		$cut = rtrim( (string) $cut, " \t\n\r\0\x0B.,;:!?" );

		return '' !== $cut ? $cut . '…' : 'Instagram-inlägg';
	}

	/**
	 * Format ISO 8601 timestamp into Swedish readable date (e.g. "18 dec 2026").
	 *
	 * @param string $timestamp ISO timestamp.
	 * @return string
	 */
	public static function format_date_sv( $timestamp ) {
		$ts = strtotime( (string) $timestamp );
		if ( false === $ts ) {
			return '';
		}
		$months = array(
			1  => 'jan',
			2  => 'feb',
			3  => 'mar',
			4  => 'apr',
			5  => 'maj',
			6  => 'jun',
			7  => 'jul',
			8  => 'aug',
			9  => 'sep',
			10 => 'okt',
			11 => 'nov',
			12 => 'dec',
		);
		$day   = (int) gmdate( 'j', $ts );
		$month = (int) gmdate( 'n', $ts );
		$year  = (int) gmdate( 'Y', $ts );
		return $day . ' ' . ( isset( $months[ $month ] ) ? $months[ $month ] : '' ) . ' ' . $year;
	}

	/**
	 * Parse Swedish yes/no attribute value.
	 *
	 * @param string $value   Attribute value.
	 * @param bool   $default Default boolean.
	 * @return bool
	 */
	private static function parse_bool_sv( $value, $default = false ) {
		$v = IGHF_Filter::to_lower( trim( (string) $value ) );
		if ( in_array( $v, array( 'ja', 'yes', 'true', '1' ), true ) ) {
			return true;
		}
		if ( in_array( $v, array( 'nej', 'no', 'false', '0' ), true ) ) {
			return false;
		}
		return $default;
	}

	/**
	 * Render [hashtagflode] or the backwards-compatible [hashtag_instagram] alias.
	 *
	 * @param array|string $atts    Shortcode attributes.
	 * @param string       $content Enclosed content (unused).
	 * @param string       $tag     Shortcode tag being rendered.
	 * @return string HTML output.
	 */
	public static function render( $atts, $content = '', $tag = 'hashtagflode' ) {
		$settings = ighf_get_settings();
		$data     = IGHF_API::get_feed_data();

		$default_count        = max( 1, min( 50, (int) $settings['default_count'] ) );
		$default_count_tablet = max( 0, min( 50, (int) $settings['default_count_tablet'] ) );
		$default_count_mobile = max( 0, min( 50, (int) $settings['default_count_mobile'] ) );

		$atts = shortcode_atts(
			array(
				'hashtag'         => $settings['default_hashtag'],
				'antal'           => $default_count,
				'antal_platta'    => $default_count_tablet,
				'antal_mobil'     => $default_count_mobile,
				'kolumner'        => 4,
				'kolumner_platta' => 0,
				'kolumner_mobil'  => 2,
				'bildformat'      => '1:1',
				'visa_text'       => 'nej',
				'visa_knapp'      => 'ja',
				'knapp_text'      => $settings['button_text'],
				'knapp_url'       => $settings['instagram_url'],
			),
			is_array( $atts ) ? $atts : array(),
			in_array( $tag, array( 'hashtagflode', 'hashtag_instagram' ), true ) ? $tag : 'hashtagflode'
		);

		$raw_antal      = (int) $atts['antal'];
		$antal          = max( 1, min( 50, $raw_antal > 0 ? $raw_antal : $default_count ) );
		$raw_platta     = max( 0, min( 50, (int) $atts['antal_platta'] ) );
		$raw_mobil      = max( 0, min( 50, (int) $atts['antal_mobil'] ) );
		$antal_platta   = $raw_platta > 0 ? $raw_platta : $antal;
		$antal_mobil    = $raw_mobil > 0 ? $raw_mobil : $antal_platta;
		$max_antal      = max( $antal, $antal_platta, $antal_mobil );

		$kolumner        = max( 1, min( 6, (int) $atts['kolumner'] ) );
		$raw_cols_tablet = max( 0, min( 6, (int) $atts['kolumner_platta'] ) );
		$kolumner_platta = $raw_cols_tablet > 0 ? $raw_cols_tablet : $kolumner;
		$kolumner_mobil  = max( 1, min( 3, (int) $atts['kolumner_mobil'] ) );
		$visa_text      = self::parse_bool_sv( $atts['visa_text'], false );
		$visa_knapp     = self::parse_bool_sv( $atts['visa_knapp'], true );

		$ratio_map = array(
			'1:1' => '1 / 1',
			'4:5' => '4 / 5',
			'4:3' => '4 / 3',
		);
		$bildformat = isset( $ratio_map[ $atts['bildformat'] ] ) ? $atts['bildformat'] : '1:1';
		$css_ratio  = $ratio_map[ $bildformat ];

		$posts = IGHF_Filter::filter_posts(
			$data['posts'],
			$atts['hashtag'],
			$settings['hidden_ids'],
			$max_antal
		);

		// Guarantee only locally cached images are ever output (zero external Instagram CDN requests).
		$render_posts = array();
		foreach ( $posts as $post ) {
			if ( empty( $post['image_url'] ) ) {
				continue;
			}
			$host = wp_parse_url( $post['image_url'], PHP_URL_HOST );
			if ( is_string( $host ) && ( false !== stripos( $host, 'cdninstagram.com' ) || false !== stripos( $host, 'fbcdn.net' ) ) ) {
				continue;
			}
			$render_posts[] = $post;
		}

		if ( empty( $render_posts ) ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<div class="ighf-admin-notice" role="status">' . esc_html( 'Hashtagflöde: Inga matchande inlägg hittades ännu. Kontrollera inställningarna under Inställningar → Hashtagflöde.' ) . '</div>';
			}
			return '';
		}

		// Conditionally enqueue CSS and JS only when the shortcode actually renders.
		wp_enqueue_style( 'ighf-styles' );
		wp_enqueue_script( 'ighf-script' );

		self::$instance_count++;
		$feed_id = 'ighf-feed-' . self::$instance_count;

		$knapp_url = trim( (string) $atts['knapp_url'] );
		if ( '' === $knapp_url && ! empty( $data['account_username'] ) ) {
			$knapp_url = 'https://www.instagram.com/' . rawurlencode( $data['account_username'] ) . '/';
		}
		$knapp_text = '' !== trim( (string) $atts['knapp_text'] ) ? trim( (string) $atts['knapp_text'] ) : 'Följ oss på Instagram';

		$hashtags_list = IGHF_Filter::parse_hashtags( $atts['hashtag'] );
		$aria_label    = ! empty( $hashtags_list )
			? 'Instagram-inlägg med #' . implode( ', #', $hashtags_list )
			: 'Instagram-inlägg';

		$lightbox_items = array();
		foreach ( $render_posts as $index => $post ) {
			$caption = isset( $post['caption'] ) ? wp_strip_all_tags( (string) $post['caption'] ) : '';
			$lightbox_items[] = array(
				'index'     => $index,
				'src'       => esc_url_raw( $post['image_url'] ),
				'alt'       => self::build_alt_text( $caption, 120 ),
				'caption'   => $caption,
				'date'      => self::format_date_sv( isset( $post['timestamp'] ) ? $post['timestamp'] : '' ),
				'permalink' => ! empty( $post['permalink'] ) ? esc_url_raw( $post['permalink'] ) : '',
				'mediaType' => isset( $post['media_type'] ) ? (string) $post['media_type'] : 'IMAGE',
			);
		}

		$inline_style = sprintf(
			'--ighf-cols:%d;--ighf-cols-tablet:%d;--ighf-cols-mobile:%d;--ighf-ratio:%s;',
			$kolumner,
			$kolumner_platta,
			$kolumner_mobil,
			$css_ratio
		);

		$has_responsive_counts = ( $antal !== $antal_platta || $antal !== $antal_mobil );

		ob_start();
		?>
		<section id="<?php echo esc_attr( $feed_id ); ?>" class="ighf" style="<?php echo esc_attr( $inline_style ); ?>" aria-label="<?php echo esc_attr( $aria_label ); ?>" data-ighf-feed>
			<ul class="ighf-grid" role="list">
				<?php foreach ( $render_posts as $index => $post ) : ?>
					<?php
					$caption    = isset( $post['caption'] ) ? wp_strip_all_tags( (string) $post['caption'] ) : '';
					$alt        = self::build_alt_text( $caption, 120 );
					$short_text = self::build_alt_text( $caption, 95 );
					$media_type = isset( $post['media_type'] ) ? (string) $post['media_type'] : 'IMAGE';
					$width      = ! empty( $post['image_width'] ) ? (int) $post['image_width'] : 800;
					$height     = ! empty( $post['image_height'] ) ? (int) $post['image_height'] : 800;
					$btn_label  = $has_responsive_counts
						? sprintf( 'Öppna Instagram-inlägg %d: %s', $index + 1, $alt )
						: sprintf( 'Öppna Instagram-inlägg %d av %d: %s', $index + 1, count( $render_posts ), $alt );
					$hide_desktop = $index >= $antal;
					$hide_tablet  = $index >= $antal_platta;
					$hide_mobile  = $index >= $antal_mobil;
					?>
					<li class="ighf-item"<?php echo $hide_desktop ? ' data-ighf-hide-desktop="' . esc_attr( '1' ) . '"' : ''; ?><?php echo $hide_tablet ? ' data-ighf-hide-tablet="' . esc_attr( '1' ) . '"' : ''; ?><?php echo $hide_mobile ? ' data-ighf-hide-mobile="' . esc_attr( '1' ) . '"' : ''; ?>>
						<button type="button" class="ighf-card" data-ighf-open="<?php echo esc_attr( (string) $index ); ?>" aria-label="<?php echo esc_attr( $btn_label ); ?>">
							<span class="ighf-media">
								<img
									class="ighf-img"
									src="<?php echo esc_url( $post['image_url'] ); ?>"
									alt="<?php echo esc_attr( $alt ); ?>"
									width="<?php echo esc_attr( (string) $width ); ?>"
									height="<?php echo esc_attr( (string) $height ); ?>"
									loading="lazy"
									decoding="async"
								/>
								<?php if ( 'VIDEO' === $media_type ) : ?>
									<span class="ighf-badge" aria-hidden="true" title="Video / Reel">
										<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" focusable="false"><path d="M8 5.14v14l11-7-11-7z"/></svg>
									</span>
								<?php elseif ( 'CAROUSEL_ALBUM' === $media_type ) : ?>
									<span class="ighf-badge" aria-hidden="true" title="Bildserie">
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
									</span>
								<?php endif; ?>
								<span class="ighf-overlay" aria-hidden="true">
									<span class="ighf-overlay-text">Visa inlägg</span>
								</span>
							</span>
						</button>
						<?php if ( $visa_text && '' !== $caption ) : ?>
							<p class="ighf-caption"><?php echo esc_html( $short_text ); ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ( $visa_knapp && '' !== $knapp_url ) : ?>
				<div class="ighf-footer">
					<a class="ighf-cta" href="<?php echo esc_url( $knapp_url ); ?>" target="_blank" rel="noopener noreferrer">
						<svg class="ighf-cta-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
							<rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
							<path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
							<line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
						</svg>
						<span><?php echo esc_html( $knapp_text ); ?></span>
					</a>
				</div>
			<?php endif; ?>

			<script type="application/json" class="ighf-data"><?php echo wp_json_encode( $lightbox_items, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>

			<dialog class="ighf-dialog" aria-modal="true" aria-label="Instagram-inlägg">
				<div class="ighf-dialog-inner">
					<button type="button" class="ighf-close" data-ighf-close aria-label="Stäng förhandsvisning">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
					</button>
					<div class="ighf-dialog-media">
						<img class="ighf-dialog-img" src="" alt="" />
						<button type="button" class="ighf-nav ighf-prev" data-ighf-prev aria-label="Föregående inlägg">
							<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="15 18 9 12 15 6"></polyline></svg>
						</button>
						<button type="button" class="ighf-nav ighf-next" data-ighf-next aria-label="Nästa inlägg">
							<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="9 18 15 12 9 6"></polyline></svg>
						</button>
					</div>
					<div class="ighf-dialog-body">
						<div class="ighf-dialog-meta">
							<span class="ighf-dialog-date" data-ighf-date></span>
							<span class="ighf-dialog-counter" data-ighf-counter></span>
						</div>
						<p class="ighf-dialog-caption" data-ighf-caption></p>
						<div class="ighf-dialog-actions">
							<a class="ighf-dialog-link" data-ighf-link href="#" target="_blank" rel="noopener noreferrer">Visa på Instagram</a>
						</div>
					</div>
				</div>
			</dialog>
		</section>
		<?php
		return (string) ob_get_clean();
	}
}
