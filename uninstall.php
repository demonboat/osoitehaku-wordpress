<?php
/**
 * Removes the tables and settings when the plugin is deleted.
 *
 * @package Osoitehaku
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
foreach ( array( '', '_import', '_old' ) as $osoitehaku_suffix ) {
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'osoitehaku' . $osoitehaku_suffix ) );
}
delete_option( 'osoitehaku_count' );
delete_option( 'osoitehaku_form_url' );
