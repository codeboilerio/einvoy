<?php
/**
 * Uninstall: remove settings only when the shop asked for it. Invoice data on orders is always
 * kept, because invoices must be kept for years.
 *
 * @package Einvoy
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$einvoy_settings = get_option( 'einvoy_settings', array() );
if ( is_array( $einvoy_settings ) && isset( $einvoy_settings['delete_data'] ) && 'yes' === $einvoy_settings['delete_data'] ) {
	delete_option( 'einvoy_settings' );
}
wp_clear_scheduled_hook( 'einvoy_cleanup_tmp' );
