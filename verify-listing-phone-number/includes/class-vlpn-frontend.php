<?php
/**
 * Frontend assets for listing submit, edit, and claim forms.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

/**
 * Frontend UI.
 */
class VLPN_Frontend {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 100 );
	}

	/**
	 * Enqueue verification UI on Listora pages.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( is_admin() ) {
			return;
		}

		wp_enqueue_style( 'vlpn-frontend', VLPN_URL . 'assets/css/frontend.css', array(), VLPN_VERSION );
		wp_enqueue_script( 'vlpn-frontend', VLPN_URL . 'assets/js/frontend.js', array(), VLPN_VERSION, true );

		$listing_id = 0;
		$phone      = '';
		if ( is_singular( 'listora_listing' ) ) {
			$listing_id = get_the_ID();
			$phone      = (string) get_post_meta( $listing_id, '_listora_phone', true );
		}

		wp_localize_script(
			'vlpn-frontend',
			'vlpnVerify',
			array(
				'restUrl'    => esc_url_raw( rest_url( 'crucial-crucian/v1/' ) ),
				'nonce'      => wp_create_nonce( 'wp_rest' ),
				'loggedIn'   => is_user_logged_in(),
				'listingId'  => $listing_id,
				'listingPhone' => $phone,
				'i18n'       => array(
					'send'         => __( 'Send code', 'verify-listing-phone-number' ),
					'verify'       => __( 'Verify code', 'verify-listing-phone-number' ),
					'code'         => __( 'Verification code', 'verify-listing-phone-number' ),
					'phone'        => __( 'Mobile number', 'verify-listing-phone-number' ),
					'needVerify'   => __( 'Verify the listing phone number before continuing.', 'verify-listing-phone-number' ),
					'sent'         => __( 'Code sent. Enter the 6-digit code from the text message.', 'verify-listing-phone-number' ),
					'verified'     => __( 'Phone number verified.', 'verify-listing-phone-number' ),
					'claimHelp'    => __( 'We will text a code to the listing phone number.', 'verify-listing-phone-number' ),
					'claimEmpty'   => __( 'This listing has no phone number. Enter a mobile number that can receive SMS.', 'verify-listing-phone-number' ),
					'login'        => __( 'Log in to verify a phone number.', 'verify-listing-phone-number' ),
				),
			)
		);
	}
}
