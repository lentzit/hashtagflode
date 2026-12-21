<?php
/**
 * Uninstall routine for Instagramflöde.
 *
 * Cleans up options, scheduled cron events, and local image cache directory.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'ighf_settings' );
delete_option( 'ighf_feed_data' );

$timestamp = wp_next_scheduled( 'ighf_sync_event' );
while ( $timestamp ) {
	wp_unschedule_event( $timestamp, 'ighf_sync_event' );
	$timestamp = wp_next_scheduled( 'ighf_sync_event' );
}

$upload = wp_upload_dir();
if ( ! empty( $upload['basedir'] ) ) {
	$cache_dir = trailingslashit( $upload['basedir'] ) . 'instagram-hashtag';
	if ( is_dir( $cache_dir ) ) {
		$files = glob( trailingslashit( $cache_dir ) . '{,.}*', GLOB_BRACE );
		if ( is_array( $files ) ) {
			foreach ( $files as $file ) {
				$base = basename( $file );
				if ( '.' === $base || '..' === $base ) {
					continue;
				}
				if ( is_file( $file ) ) {
					@unlink( $file );
				}
			}
		}
		@rmdir( $cache_dir );
	}
}
