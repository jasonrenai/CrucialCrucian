<?php
/**
 * Plugin Name: Verify Listing Phone Number
 * Plugin URI:  https://crucialcrucian.com/
 * Description: Verify Listora listing phone numbers by SMS during frontend listing creation and claims.
 * Version:     1.0.4
 * Author:      Crucial Crucian
 * License:     GPL-2.0-or-later
 * Text Domain: verify-listing-phone-number
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

define( 'VLPN_VERSION', '1.0.4' );
define( 'VLPN_FILE', __FILE__ );
define( 'VLPN_DIR', plugin_dir_path( __FILE__ ) );
define( 'VLPN_URL', plugin_dir_url( __FILE__ ) );
define( 'VLPN_OPTION', 'vlpn_settings' );

require_once VLPN_DIR . 'includes/class-vlpn-http.php';
require_once VLPN_DIR . 'includes/class-vlpn-settings.php';
require_once VLPN_DIR . 'includes/class-vlpn-phone.php';
require_once VLPN_DIR . 'includes/class-vlpn-store.php';
require_once VLPN_DIR . 'includes/class-vlpn-otp.php';
require_once VLPN_DIR . 'includes/sms/interface-vlpn-sms-provider.php';
require_once VLPN_DIR . 'includes/sms/class-vlpn-sms-twilio.php';
require_once VLPN_DIR . 'includes/sms/class-vlpn-sms-brevo.php';
require_once VLPN_DIR . 'includes/class-vlpn-sms.php';
require_once VLPN_DIR . 'includes/class-vlpn-rest.php';
require_once VLPN_DIR . 'includes/class-vlpn-listora.php';
require_once VLPN_DIR . 'includes/class-vlpn-admin.php';
require_once VLPN_DIR . 'includes/class-vlpn-frontend.php';

/**
 * Boot the plugin after WordPress loads.
 *
 * @return void
 */
function vlpn_boot() {
	VLPN_Settings::init();
	VLPN_REST::init();
	VLPN_Listora::init();
	VLPN_Admin::init();
	VLPN_Frontend::init();

	if ( ! VLPN_Listora::is_listora_active() ) {
		add_action( 'admin_notices', 'vlpn_missing_listora_notice' );
	}
}
add_action( 'plugins_loaded', 'vlpn_boot' );

/**
 * Warn when Listora is not active.
 *
 * @return void
 */
function vlpn_missing_listora_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>';
	echo esc_html__( 'Verify Listing Phone Number needs Listora to be installed and active.', 'verify-listing-phone-number' );
	echo '</p></div>';
}

/**
 * Store default settings and the claim-proof table on activation.
 *
 * @return void
 */
function vlpn_activate() {
	$existing = get_option( VLPN_OPTION, array() );
	if ( ! is_array( $existing ) ) {
		$existing = array();
	}
	update_option( VLPN_OPTION, wp_parse_args( $existing, VLPN_Settings::defaults() ) );
	VLPN_Listora::install_claim_table();
}
register_activation_hook( __FILE__, 'vlpn_activate' );
