<?php
/**
 * Uninstall routine for Hashtagflöde.
 *
 * Cleans up options, scheduled cron events, and local image cache directory.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'ighf_settings' );
delete_option( 'ighf_feed_data' );

$ighf_timestamp = wp_next_scheduled( 'ighf_sync_event' );
while ( $ighf_timestamp ) {
	wp_unschedule_event( $ighf_timestamp, 'ighf_sync_event' );
	$ighf_timestamp = wp_next_scheduled( 'ighf_sync_event' );
}

$ighf_upload = wp_upload_dir();
if ( ! empty( $ighf_upload['basedir'] ) ) {
	$ighf_cache_dir = trailingslashit( $ighf_upload['basedir'] ) . 'instagram-hashtag';
	if ( is_dir( $ighf_cache_dir ) ) {
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		WP_Filesystem();
		global $wp_filesystem;

		$ighf_files = glob( trailingslashit( $ighf_cache_dir ) . '{,.}*', GLOB_BRACE );
		if ( is_array( $ighf_files ) ) {
			foreach ( $ighf_files as $ighf_file ) {
				$ighf_base = basename( $ighf_file );
				if ( '.' === $ighf_base || '..' === $ighf_base ) {
					continue;
				}
				if ( is_file( $ighf_file ) ) {
					if ( $wp_filesystem ) {
						$wp_filesystem->delete( $ighf_file );
					} else {
						wp_delete_file( $ighf_file );
					}
				}
			}
		}

		if ( $wp_filesystem ) {
			$wp_filesystem->rmdir( $ighf_cache_dir );
		} else {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Fallback when WP_Filesystem cannot initialize during uninstall.
			@rmdir( $ighf_cache_dir );
		}
	}
}
