<?php
/**
 * WordPress admin settings page under Inställningar → Hashtagflöde.
 */

defined( 'ABSPATH' ) || exit;

class IGHF_Admin {

	const PAGE_SLUG = 'hashtagflode';

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( IGHF_FILE ), array( __CLASS__, 'plugin_action_links' ) );
	}

	/**
	 * Add Settings link on Plugins list page.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function plugin_action_links( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">Inställningar</a>' );
		return $links;
	}

	/**
	 * Add submenu under Settings.
	 *
	 * @return void
	 */
	public static function register_menu() {
		add_options_page(
			'Hashtagflöde',
			'Hashtagflöde',
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Handle settings save, manual sync, and cache clear actions.
	 *
	 * @return void
	 */
	public static function handle_actions() {
		if ( ! isset( $_POST['ighf_action'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( 'Du har inte behörighet att ändra dessa inställningar.' ) );
		}

		$action = sanitize_key( wp_unslash( $_POST['ighf_action'] ) );

		if ( 'save_settings' === $action ) {
			check_admin_referer( 'ighf_save_settings', 'ighf_nonce' );
			$settings = ighf_get_settings();

			$allowed_modes = array( 'auto', 'unified', 'instagram_login' );
			$api_mode      = isset( $_POST['ighf_api_mode'] ) ? sanitize_key( wp_unslash( $_POST['ighf_api_mode'] ) ) : 'auto';
			$api_mode      = in_array( $api_mode, $allowed_modes, true ) ? $api_mode : 'auto';

			$new_token    = isset( $_POST['ighf_access_token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['ighf_access_token'] ) ) ) : '';
			$remove_token = ! empty( $_POST['ighf_remove_token'] );

			if ( ! IGHF_Crypto::has_constant_token() ) {
				if ( $remove_token ) {
					$settings['access_token_enc'] = '';
					$settings['token_updated_at'] = 0;
					$settings['token_expires_at'] = 0;
				} elseif ( '' !== $new_token ) {
					$encrypted = IGHF_Crypto::encrypt( $new_token );
					if ( '' === $encrypted ) {
						add_settings_error( 'ighf', 'encrypt_fail', 'Kunde inte kryptera token (kontrollera att OpenSSL är aktiverat i PHP).', 'error' );
					} else {
						$detected = IGHF_API::detect_api_mode( $new_token, $api_mode );
						$settings['access_token_enc'] = $encrypted;
						$settings['token_updated_at'] = time();
						$settings['token_expires_at'] = 'instagram_login' === $detected ? ( time() + ( 60 * DAY_IN_SECONDS ) ) : 0;
					}
				}
			}

			$allowed_intervals = array( 3, 6, 12, 24 );
			$interval          = isset( $_POST['ighf_sync_interval'] ) ? (int) $_POST['ighf_sync_interval'] : 6;
			$interval          = in_array( $interval, $allowed_intervals, true ) ? $interval : 6;
			$old_interval      = (int) $settings['sync_interval'];

			$ig_account_id = isset( $_POST['ighf_account_id'] ) ? preg_replace( '/[^0-9]/', '', trim( sanitize_text_field( wp_unslash( $_POST['ighf_account_id'] ) ) ) ) : '';

			$settings['api_mode']        = $api_mode;
			$settings['ig_account_id']   = $ig_account_id;
			$settings['default_hashtag']      = isset( $_POST['ighf_default_hashtag'] ) ? sanitize_text_field( wp_unslash( $_POST['ighf_default_hashtag'] ) ) : '';
			$settings['default_count']        = isset( $_POST['ighf_default_count'] ) ? max( 1, min( 50, (int) $_POST['ighf_default_count'] ) ) : 8;
			$settings['default_count_tablet'] = isset( $_POST['ighf_default_count_tablet'] ) ? max( 0, min( 50, (int) $_POST['ighf_default_count_tablet'] ) ) : 0;
			$settings['default_count_mobile'] = isset( $_POST['ighf_default_count_mobile'] ) ? max( 0, min( 50, (int) $_POST['ighf_default_count_mobile'] ) ) : 0;
			$settings['sync_interval']   = $interval;
			$settings['max_fetch']       = isset( $_POST['ighf_max_fetch'] ) ? max( 25, min( 200, (int) $_POST['ighf_max_fetch'] ) ) : 100;
			$settings['hidden_ids']      = isset( $_POST['ighf_hidden_ids'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ighf_hidden_ids'] ) ) : '';
			$instagram_url_raw           = isset( $_POST['ighf_instagram_url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['ighf_instagram_url'] ) ) ) : '';
			$settings['instagram_url']   = '' !== $instagram_url_raw ? esc_url_raw( $instagram_url_raw ) : '';
			$settings['button_text']     = isset( $_POST['ighf_button_text'] ) ? sanitize_text_field( wp_unslash( $_POST['ighf_button_text'] ) ) : 'Följ oss på Instagram';

			update_option( IGHF_OPTION_SETTINGS, $settings, false );

			if ( $old_interval !== $interval || ! wp_next_scheduled( IGHF_CRON_HOOK ) ) {
				ighf_reschedule_cron( $interval );
			}

			add_settings_error( 'ighf', 'saved', 'Inställningarna har sparats.', 'updated' );
		} elseif ( 'sync_now' === $action ) {
			check_admin_referer( 'ighf_sync_now', 'ighf_nonce' );
			$result = IGHF_API::sync( true );
			add_settings_error(
				'ighf',
				'sync_result',
				$result['message'],
				$result['ok'] ? 'updated' : 'error'
			);
		} elseif ( 'clear_cache' === $action ) {
			check_admin_referer( 'ighf_clear_cache', 'ighf_nonce' );
			$deleted = IGHF_Image_Cache::clear_all();
			add_settings_error(
				'ighf',
				'cache_cleared',
				sprintf( 'Bildcachen rensades (%d filer borttagna). Kör "Synka nu" för att hämta färska kopior.', $deleted ),
				'updated'
			);
		}
	}

	/**
	 * Render admin page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings       = ighf_get_settings();
		$data           = IGHF_API::get_feed_data();
		$cache_stats    = IGHF_Image_Cache::get_stats();
		$active_token   = IGHF_Crypto::get_token();
		$masked_token   = IGHF_Crypto::mask_token( $active_token );
		$using_const    = IGHF_Crypto::has_constant_token();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab navigation; the value is sanitized with sanitize_key().
		$active_tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings';
		$next_cron      = wp_next_scheduled( IGHF_CRON_HOOK );
		$detected_mode  = '' !== $active_token ? IGHF_API::detect_api_mode( $active_token, $settings['api_mode'] ) : '';
		$effective_mode = ! empty( $data['resolved_api_mode'] ) ? $data['resolved_api_mode'] : $detected_mode;
		$effective_id   = '' !== $settings['ig_account_id'] ? $settings['ig_account_id'] : ( ! empty( $data['resolved_account_id'] ) ? $data['resolved_account_id'] : '' );

		$mode_labels = array(
			'unified'         => 'Unified Login (graph.facebook.com)',
			'instagram_login' => 'Instagram Login (graph.instagram.com)',
		);

		$base_url = admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
		?>
		<div class="wrap">
			<h1>Hashtagflöde <span style="font-size:13px;font-weight:400;color:#646970;">v<?php echo esc_html( IGHF_VERSION ); ?></span></h1>
			<p class="description">Hämtar egna Instagram-inlägg via Metas officiella API (Unified Login eller Instagram Login), filtrerar på hashtag och lagrar bilderna lokalt på servern (100 % GDPR-säkert).</p>

			<?php settings_errors( 'ighf' ); ?>

			<h2 class="nav-tab-wrapper" style="margin-bottom: 18px;">
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'settings', $base_url ) ); ?>" class="nav-tab <?php echo 'settings' === $active_tab ? 'nav-tab-active' : ''; ?>">Inställningar &amp; Status</a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'shortcode', $base_url ) ); ?>" class="nav-tab <?php echo 'shortcode' === $active_tab ? 'nav-tab-active' : ''; ?>">Kortkod &amp; Exempel</a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'guide', $base_url ) ); ?>" class="nav-tab <?php echo 'guide' === $active_tab ? 'nav-tab-active' : ''; ?>">Guide: Hämta gratis token</a>
			</h2>

			<?php if ( 'settings' === $active_tab ) : ?>
				<div style="background:#fff;border:1px solid #dcdcde;border-left:4px solid <?php echo empty( $data['last_error'] ) ? '#00a32a' : '#d63638'; ?>;padding:16px 20px;margin-bottom:20px;max-width:900px;">
					<h2 style="margin-top:0;">Status</h2>
					<table class="widefat striped" style="border:0;box-shadow:none;">
						<tbody>
							<tr>
								<th style="width:240px;">Anslutet konto</th>
								<td>
									<?php if ( ! empty( $data['account_username'] ) ) : ?>
										@<?php echo esc_html( $data['account_username'] ); ?>
									<?php else : ?>
										<em>Ej synkat ännu</em>
									<?php endif; ?>
									<?php if ( '' !== $effective_id ) : ?>
										<span style="color:#646970;"> (ID: <code><?php echo esc_html( $effective_id ); ?></code>)</span>
									<?php endif; ?>
								</td>
							</tr>
							<tr>
								<th>API-läge</th>
								<td>
									<?php if ( '' !== $effective_mode && isset( $mode_labels[ $effective_mode ] ) ) : ?>
										<?php echo esc_html( $mode_labels[ $effective_mode ] ); ?>
										<?php if ( 'auto' === $settings['api_mode'] ) : ?>
											<span style="color:#646970;"> (automatiskt valt)</span>
										<?php endif; ?>
									<?php else : ?>
										<em>Automatisk (väntar på token)</em>
									<?php endif; ?>
								</td>
							</tr>
							<tr>
								<th>Senaste lyckade synk</th>
								<td><?php echo ! empty( $data['last_sync'] ) ? esc_html( wp_date( 'Y-m-d H:i', (int) $data['last_sync'] ) ) : '<em>Aldrig synkad</em>'; ?></td>
							</tr>
							<tr>
								<th>Nästa automatiska synk</th>
								<td><?php echo $next_cron ? esc_html( wp_date( 'Y-m-d H:i', (int) $next_cron ) ) : '<em>Ej schemalagd</em>'; ?></td>
							</tr>
							<tr>
								<th>Cachade inlägg &amp; lokala bilder</th>
								<td><?php echo esc_html( sprintf( '%d inlägg · %d lokala bilder (%s)', count( $data['posts'] ), $cache_stats['count'], size_format( $cache_stats['bytes'] ) ) ); ?></td>
							</tr>
							<tr>
								<th>Token-status</th>
								<td>
									<?php if ( $using_const ) : ?>
										<strong>Aktiv via <code>IGHF_ACCESS_TOKEN</code> i wp-config.php</strong> (<?php echo esc_html( $masked_token ); ?>)
									<?php elseif ( '' !== $masked_token ) : ?>
										Krypterad i databasen (<code><?php echo esc_html( $masked_token ); ?></code>)
										<?php if ( 'unified' === $effective_mode ) : ?>
											· <em>Unified Login System User Token (går inte ut automatiskt)</em>
										<?php elseif ( ! empty( $settings['token_expires_at'] ) ) : ?>
											· Beräknat utgångsdatum: <?php echo esc_html( wp_date( 'Y-m-d', (int) $settings['token_expires_at'] ) ); ?> <em>(förnyas automatiskt när &lt;15 dagar återstår)</em>
										<?php endif; ?>
									<?php else : ?>
										<span style="color:#d63638;">Ingen token sparad ännu</span>
									<?php endif; ?>
								</td>
							</tr>
							<?php if ( ! empty( $data['last_error'] ) ) : ?>
								<tr>
									<th style="color:#d63638;">Senaste fel</th>
									<td style="color:#d63638;">
										<?php echo esc_html( $data['last_error'] ); ?>
										<?php if ( ! empty( $data['last_error_at'] ) ) : ?>
											(<?php echo esc_html( wp_date( 'Y-m-d H:i', (int) $data['last_error_at'] ) ); ?>)
										<?php endif; ?>
									</td>
								</tr>
							<?php endif; ?>
						</tbody>
					</table>

					<div style="display:flex;gap:10px;margin-top:14px;flex-wrap:wrap;">
						<form method="post" action="">
							<?php wp_nonce_field( 'ighf_sync_now', 'ighf_nonce' ); ?>
							<input type="hidden" name="ighf_action" value="sync_now" />
							<?php submit_button( 'Synka nu', 'primary', 'submit', false ); ?>
						</form>
						<form method="post" action="" onsubmit="return confirm('Vill du rensa alla lokalt cachade bilder?');">
							<?php wp_nonce_field( 'ighf_clear_cache', 'ighf_nonce' ); ?>
							<input type="hidden" name="ighf_action" value="clear_cache" />
							<?php submit_button( 'Rensa bildcache', 'secondary', 'submit', false ); ?>
						</form>
					</div>
				</div>

				<form method="post" action="" style="max-width:900px;">
					<?php wp_nonce_field( 'ighf_save_settings', 'ighf_nonce' ); ?>
					<input type="hidden" name="ighf_action" value="save_settings" />

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="ighf_access_token">Instagram Access Token</label></th>
							<td>
								<?php if ( $using_const ) : ?>
									<p class="description">Token styrs via konstanten <code>IGHF_ACCESS_TOKEN</code> i <code>wp-config.php</code> (<?php echo esc_html( $masked_token ); ?>).</p>
								<?php else : ?>
									<input
										type="password"
										id="ighf_access_token"
										name="ighf_access_token"
										class="regular-text"
										value=""
										autocomplete="new-password"
										placeholder="<?php echo '' !== $masked_token ? esc_attr( 'Sparad (' . $masked_token . ') — lämna tom för att behålla' ) : 'Klistra in din token (EAA... eller IG...)'; ?>"
									/>
									<p class="description">Krypteras med AES-256 i databasen och visas aldrig i klartext. Stöder både Unified Login (<code>EAA...</code>) och äldre Instagram Login (<code>IG...</code>). Kan även sättas via <code>define('IGHF_ACCESS_TOKEN', '...');</code> i <code>wp-config.php</code>.</p>
									<?php if ( '' !== $masked_token ) : ?>
										<label style="display:inline-block;margin-top:6px;">
											<input type="checkbox" name="ighf_remove_token" value="1" /> Ta bort sparad token
										</label>
									<?php endif; ?>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ighf_api_mode">API-läge</label></th>
							<td>
								<select id="ighf_api_mode" name="ighf_api_mode">
									<option value="auto" <?php selected( $settings['api_mode'], 'auto' ); ?>>Automatisk (rekommenderad)</option>
									<option value="unified" <?php selected( $settings['api_mode'], 'unified' ); ?>>Unified Login (graph.facebook.com)</option>
									<option value="instagram_login" <?php selected( $settings['api_mode'], 'instagram_login' ); ?>>Instagram Login (graph.instagram.com)</option>
								</select>
								<p class="description">I läget <strong>Automatisk</strong> används Unified Login för <code>EAA...</code>-token (med fallback till Instagram Login) och Instagram Login för <code>IG...</code>-token.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ighf_account_id">Instagram Account ID (valfritt)</label></th>
							<td>
								<input type="text" id="ighf_account_id" name="ighf_account_id" class="regular-text" value="<?php echo esc_attr( $settings['ig_account_id'] ); ?>" placeholder="Lämnas tomt = hämtas automatiskt" />
								<p class="description">Används vid Unified Login. Lämnas fältet tomt hämtas kontots ID automatiskt från <code>/me/assigned_instagram_accounts</code> vid första synken.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ighf_default_hashtag">Standard-hashtag(s)</label></th>
							<td>
								<input type="text" id="ighf_default_hashtag" name="ighf_default_hashtag" class="regular-text" value="<?php echo esc_attr( $settings['default_hashtag'] ); ?>" placeholder="t.ex. nyheter, inspiration" />
								<p class="description">En eller flera kommaseparerade hashtags (med eller utan <code>#</code>). Stöder å, ä, ö. Kan alltid skrivas över per kortkod.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ighf_default_count">Standardantal bilder (desktop)</label></th>
							<td>
								<input type="number" id="ighf_default_count" name="ighf_default_count" min="1" max="50" value="<?php echo esc_attr( (string) (int) $settings['default_count'] ); ?>" class="small-text" />
								<p class="description">Standardantal bilder på desktop (<code>&gt;= 1025 px</code>) när <code>antal</code> inte anges i kortkoden (1–50, standard 8).</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ighf_default_count_tablet">Standardantal bilder på surfplatta</label></th>
							<td>
								<input type="number" id="ighf_default_count_tablet" name="ighf_default_count_tablet" min="0" max="50" value="<?php echo (int) $settings['default_count_tablet'] > 0 ? esc_attr( (string) (int) $settings['default_count_tablet'] ) : ''; ?>" placeholder="Samma som desktop" class="small-text" style="width:160px;" />
								<p class="description">Valfritt för surfplatta (<code>768–1024 px</code>). Lämna tomt eller ange <code>0</code> för att visa samma antal som på desktop. Kan skrivas över per kortkod med <code>antal_platta</code>. Helt kompatibelt med sidcache.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ighf_default_count_mobile">Standardantal bilder på mobil</label></th>
							<td>
								<input type="number" id="ighf_default_count_mobile" name="ighf_default_count_mobile" min="0" max="50" value="<?php echo (int) $settings['default_count_mobile'] > 0 ? esc_attr( (string) (int) $settings['default_count_mobile'] ) : ''; ?>" placeholder="Samma som platta/desktop" class="small-text" style="width:185px;" />
								<p class="description">Valfritt för mobil (<code>&lt;= 767 px</code>). Lämna tomt eller ange <code>0</code> för att ärva antalet från surfplatta (eller desktop). Kan skrivas över per kortkod med <code>antal_mobil</code>.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ighf_sync_interval">Synkintervall</label></th>
							<td>
								<select id="ighf_sync_interval" name="ighf_sync_interval">
									<?php foreach ( array( 3, 6, 12, 24 ) as $h ) : ?>
										<option value="<?php echo esc_attr( (string) $h ); ?>" <?php selected( (int) $settings['sync_interval'], $h ); ?>>Var <?php echo esc_html( (string) $h ); ?>:e timme</option>
									<?php endforeach; ?>
								</select>
								<p class="description">Rekommenderat med sidcache: var 6:e eller 12:e timme.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ighf_max_fetch">Max antal inlägg att hämta</label></th>
							<td>
								<input type="number" id="ighf_max_fetch" name="ighf_max_fetch" min="25" max="200" step="25" value="<?php echo esc_attr( (string) $settings['max_fetch'] ); ?>" class="small-text" />
								<p class="description">Hur många av kontots senaste Instagram-inlägg som hämtas vid varje synk (25–200) innan hashtag-filtret körs.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ighf_instagram_url">Instagram-profilens URL</label></th>
							<td>
								<input type="url" id="ighf_instagram_url" name="ighf_instagram_url" class="regular-text" value="<?php echo esc_attr( $settings['instagram_url'] ); ?>" placeholder="https://www.instagram.com/dittkonto/" />
								<p class="description">Används som standardlänk för knappen under galleriet.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ighf_button_text">Standardtext för knapp</label></th>
							<td>
								<input type="text" id="ighf_button_text" name="ighf_button_text" class="regular-text" value="<?php echo esc_attr( $settings['button_text'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ighf_hidden_ids">Dolda inläggs-ID:n</label></th>
							<td>
								<textarea id="ighf_hidden_ids" name="ighf_hidden_ids" rows="3" class="large-text code" placeholder="Ett Instagram media-ID per rad eller kommaseparerat"><?php echo esc_textarea( $settings['hidden_ids'] ); ?></textarea>
								<p class="description">Valfritt: ange media-ID:n för enskilda inlägg som aldrig ska visas på webbplatsen.</p>
							</td>
						</tr>
					</table>

					<?php submit_button( 'Spara inställningar' ); ?>
				</form>

			<?php elseif ( 'shortcode' === $active_tab ) : ?>
				<div style="background:#fff;border:1px solid #dcdcde;padding:20px 24px;max-width:900px;">
					<h2 style="margin-top:0;">Använda kortkoden på din webbplats</h2>
					<p>Lägg till ett vanligt <strong>Kortkodsblock</strong> eller <strong>Textblock</strong> i WordPress eller din sidbyggare och klistra in kortkoden nedan. CSS och JavaScript laddas automatiskt <em>endast</em> på sidor där kortkoden används.</p>

					<h3>Exempel</h3>
					<pre style="background:#f6f7f7;padding:12px 14px;overflow:auto;"><code>[hashtagflode hashtag="nyheter" antal="8" antal_platta="6" antal_mobil="4" kolumner="4" kolumner_platta="3" kolumner_mobil="2" bildformat="1:1"]</code></pre>
					<pre style="background:#f6f7f7;padding:12px 14px;overflow:auto;"><code>[hashtagflode hashtag="nyheter, inspiration" antal="6" antal_mobil="4" kolumner="3" bildformat="4:5" visa_text="ja"]</code></pre>
					<p>Den äldre kortkoden <code>[hashtag_instagram]</code> fungerar fortfarande som alias.</p>

					<h3>Alla parametrar</h3>
					<table class="widefat striped">
						<thead>
							<tr>
								<th>Parameter</th>
								<th>Standard</th>
								<th>Beskrivning</th>
							</tr>
						</thead>
						<tbody>
							<tr><td><code>hashtag</code></td><td><em>Standard-hashtag</em></td><td>En eller flera kommaseparerade hashtags (med eller utan <code>#</code>). Stöder åäö och matchar hela ord.</td></tr>
							<tr><td><code>antal</code></td><td><code>8</code> (eller inställning)</td><td>Antal inlägg på desktop (<code>&gt;= 1025 px</code>, 1–50).</td></tr>
							<tr><td><code>antal_platta</code></td><td><em>Ärver <code>antal</code></em></td><td>Antal inlägg på surfplatta (<code>768–1024 px</code>, 0–50; <code>0</code> = ärv från <code>antal</code>).</td></tr>
							<tr><td><code>antal_mobil</code></td><td><em>Ärver <code>antal_platta</code></em></td><td>Antal inlägg på mobil (<code>&lt;= 767 px</code>, 0–50; <code>0</code> = ärv från <code>antal_platta</code>/<code>antal</code>).</td></tr>
							<tr><td><code>kolumner</code></td><td><code>4</code></td><td>Antal kolumner på desktop (1–6).</td></tr>
							<tr><td><code>kolumner_platta</code></td><td><em>Ärver <code>kolumner</code></em></td><td>Antal kolumner på surfplatta (1–6, <code>0</code> = samma som desktop).</td></tr>
							<tr><td><code>kolumner_mobil</code></td><td><code>2</code></td><td>Antal kolumner på mobil (1–3).</td></tr>
							<tr><td><code>bildformat</code></td><td><code>1:1</code></td><td>Beskärningsformat: <code>1:1</code>, <code>4:5</code> eller <code>4:3</code>.</td></tr>
							<tr><td><code>visa_text</code></td><td><code>nej</code></td><td><code>ja</code> eller <code>nej</code> — visar kort bildtext under bilden (full text syns alltid i lightboxen).</td></tr>
							<tr><td><code>visa_knapp</code></td><td><code>ja</code></td><td><code>ja</code> eller <code>nej</code> — visar följ-knappen under galleriet.</td></tr>
							<tr><td><code>knapp_text</code></td><td><code>Följ oss på Instagram</code></td><td>Text på knappen under galleriet.</td></tr>
							<tr><td><code>knapp_url</code></td><td><em>Profil-URL</em></td><td>Valfri egen länk för knappen.</td></tr>
						</tbody>
					</table>
				</div>

			<?php else : ?>
				<div style="background:#fff;border:1px solid #dcdcde;padding:20px 24px;max-width:900px;">
					<h2 style="margin-top:0;">Så hämtar du en gratis Instagram Access Token (API setup with Unified login)</h2>
					<p>För nya appar använder Meta <strong>Instagram API with Unified Login</strong>. Eftersom tillägget bara läser <strong>ditt eget Instagram-konto</strong> krävs ingen App Review. Instagram-kontot behöver vara ett kostnadsfritt <em>Professional</em>-konto (Business eller Creator).</p>
					<ol style="line-height:1.85;">
						<li>Öppna din app (t.ex. <em>hashtagflode-feed</em>) i <a href="https://developers.facebook.com/apps/" target="_blank" rel="noopener noreferrer">Meta Developer Portal (developers.facebook.com/apps)</a> och välj <strong>Instagram → API setup with Unified login</strong> i vänstermenyn.</li>
						<li><strong>Steg 1 — Skapa konfiguration:</strong> Klicka på <strong>Create new configuration</strong>, ange Redirect URL <code>https://dindoman.se/</code> och spara.</li>
						<li><strong>Steg 2 — Lägg till Instagram-konto / Tester:</strong> Klicka på <strong>Add account</strong> (eller lägg till kontot som <em>Instagram Tester</em> under <em>App roles → Roles</em>) och välj ditt Instagram-konto.</li>
						<li><strong>Acceptera testinbjudan på Instagram:</strong> Logga in på ditt Instagram-konto och gå till <strong>Inställningar → Webbplatsbehörigheter → Appar och webbplatser → Testinbjudningar</strong> och klicka <strong>Acceptera</strong>.</li>
						<li><strong>Generera token:</strong> Gå tillbaka till <strong>API setup with Unified login</strong> i Meta Developer Portal och klicka på <strong>Generate token</strong> bredvid ditt konto. Kopiera den genererade Business Integration System User Access Token (börjar vanligtvis med <code>EAA...</code>).</li>
						<li>Klistra in token under fliken <strong>Inställningar &amp; Status</strong> här i WordPress, lämna <strong>API-läge</strong> på <em>Automatisk</em> och <strong>Instagram Account ID</strong> tomt, spara och klicka på <strong>Synka nu</strong>.</li>
					</ol>
					<p><strong>Giltighetstid:</strong> En Unified Login System User Access Token (<code>EAA...</code>) går inte ut efter 60 dagar. Om du i stället använder en äldre Instagram Login-token (<code>IG...</code>) förnyar tillägget den automatiskt via <code>graph.instagram.com/refresh_access_token</code> när mindre än 15 dagar återstår.</p>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
