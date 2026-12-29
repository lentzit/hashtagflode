<?php
/**
 * Plugin Name: Hashtagflöde
 * Plugin URI:  https://lentzit.se
 * Description: Visar dina Instagram-inlägg filtrerade på hashtag med lokal bildcache (GDPR-säker), automatisk token-förnyelse, responsivt antal bilder och tillgänglig lightbox.
 * Version:     1.1.0
 * Requires at least: 5.8
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Author:      Lentzit AB
 * Author URI:  https://lentzit.se
 * License:     GPL-2.0-or-later
 * Text Domain: hashtagflode
 */

defined( 'ABSPATH' ) || exit;

define( 'IGHF_VERSION', '1.1.0' );
define( 'IGHF_FILE', __FILE__ );
define( 'IGHF_DIR', plugin_dir_path( __FILE__ ) );
define( 'IGHF_URL', plugin_dir_url( __FILE__ ) );
// Option names, cron hook, and IGHF_* constants stay unchanged from instagram-hashtag 1.0.x
// so settings and the encrypted token survive a folder swap to hashtagflode.
define( 'IGHF_OPTION_SETTINGS', 'ighf_settings' );
define( 'IGHF_OPTION_DATA', 'ighf_feed_data' );
define( 'IGHF_CRON_HOOK', 'ighf_sync_event' );

require_once IGHF_DIR . 'includes/class-crypto.php';
require_once IGHF_DIR . 'includes/class-filter.php';
require_once IGHF_DIR . 'includes/class-image-cache.php';
require_once IGHF_DIR . 'includes/class-api.php';
require_once IGHF_DIR . 'includes/class-shortcode.php';
require_once IGHF_DIR . 'includes/class-admin.php';

/**
 * Default plugin settings.
 *
 * @return array
 */
function ighf_default_settings() {
	return array(
		'access_token_enc' => '',
		'token_updated_at' => 0,
		'token_expires_at' => 0,
		'api_mode'         => 'auto',
		'ig_account_id'    => '',
		'default_hashtag'      => '',
		'default_count'        => 8,
		'default_count_tablet' => 0,
		'default_count_mobile' => 0,
		'sync_interval'        => 6,
		'max_fetch'        => 100,
		'hidden_ids'       => '',
		'instagram_url'    => '',
		'button_text'      => 'Följ oss på Instagram',
	);
}

/**
 * Retrieve merged plugin settings.
 *
 * @return array
 */
function ighf_get_settings() {
	$saved = get_option( IGHF_OPTION_SETTINGS, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array_merge( ighf_default_settings(), $saved );
}

/**
 * Register custom WP-Cron intervals for 3, 6, 12, and 24 hours.
 *
 * @param array $schedules Existing schedules.
 * @return array
 */
function ighf_cron_schedules( $schedules ) {
	$intervals = array(
		3  => 'Var 3:e timme (Hashtagflöde)',
		6  => 'Var 6:e timme (Hashtagflöde)',
		12 => 'Var 12:e timme (Hashtagflöde)',
		24 => 'Var 24:e timme (Hashtagflöde)',
	);

	foreach ( $intervals as $hours => $label ) {
		$key = 'ighf_' . $hours . 'h';
		if ( ! isset( $schedules[ $key ] ) ) {
			$schedules[ $key ] = array(
				'interval' => $hours * HOUR_IN_SECONDS,
				'display'  => $label,
			);
		}
	}

	return $schedules;
}
add_filter( 'cron_schedules', 'ighf_cron_schedules' );

/**
 * Schedule or reschedule background sync cron job.
 *
 * @param int $hours Allowed values: 3, 6, 12, 24.
 * @return void
 */
function ighf_reschedule_cron( $hours ) {
	$allowed = array( 3, 6, 12, 24 );
	$hours   = in_array( (int) $hours, $allowed, true ) ? (int) $hours : 6;

	$timestamp = wp_next_scheduled( IGHF_CRON_HOOK );
	while ( $timestamp ) {
		wp_unschedule_event( $timestamp, IGHF_CRON_HOOK );
		$timestamp = wp_next_scheduled( IGHF_CRON_HOOK );
	}

	wp_schedule_event( time() + 300, 'ighf_' . $hours . 'h', IGHF_CRON_HOOK );
}

/**
 * Plugin activation callback.
 *
 * @return void
 */
function ighf_activate() {
	if ( false === get_option( IGHF_OPTION_SETTINGS ) ) {
		add_option( IGHF_OPTION_SETTINGS, ighf_default_settings(), '', false );
	}
	if ( false === get_option( IGHF_OPTION_DATA ) ) {
		add_option(
			IGHF_OPTION_DATA,
			array(
				'posts'            => array(),
				'last_sync'        => 0,
				'last_error'       => '',
				'last_error_at'    => 0,
				'account_username'    => '',
				'resolved_account_id' => '',
				'resolved_api_mode'   => '',
			),
			'',
			false
		);
	}

	IGHF_Image_Cache::ensure_directory();
	$settings = ighf_get_settings();
	ighf_reschedule_cron( (int) $settings['sync_interval'] );
}
register_activation_hook( __FILE__, 'ighf_activate' );

/**
 * Plugin deactivation callback.
 *
 * @return void
 */
function ighf_deactivate() {
	$timestamp = wp_next_scheduled( IGHF_CRON_HOOK );
	while ( $timestamp ) {
		wp_unschedule_event( $timestamp, IGHF_CRON_HOOK );
		$timestamp = wp_next_scheduled( IGHF_CRON_HOOK );
	}
}
register_deactivation_hook( __FILE__, 'ighf_deactivate' );

/**
 * Background WP-Cron sync callback.
 *
 * @return void
 */
function ighf_run_scheduled_sync() {
	IGHF_API::sync( false );
}
add_action( IGHF_CRON_HOOK, 'ighf_run_scheduled_sync' );

/**
 * Initialize plugin components.
 *
 * @return void
 */
function ighf_init() {
	IGHF_Shortcode::init();
	if ( is_admin() ) {
		IGHF_Admin::init();
	}
}
add_action( 'plugins_loaded', 'ighf_init' );
