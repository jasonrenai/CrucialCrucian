<?php
/**
 * Remove plugin settings and claim proofs. Listora listings stay in place.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'vlpn_settings' );

global $wpdb;
if ( isset( $wpdb ) ) {
	$table = $wpdb->prefix . 'vlpn_claim_proofs';
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
}
