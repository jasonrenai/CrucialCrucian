<?php
/**
 * Plugin REST API.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST routes under crucial-crucian/v1.
 */
class VLPN_REST {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public static function register_routes() {
		register_rest_route(
			'crucial-crucian/v1',
			'/phone-verify/send',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'send' ),
				'permission_callback' => array( __CLASS__, 'logged_in' ),
			)
		);
		register_rest_route(
			'crucial-crucian/v1',
			'/phone-verify/check',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'check' ),
				'permission_callback' => array( __CLASS__, 'logged_in' ),
			)
		);
		register_rest_route(
			'crucial-crucian/v1',
			'/phone-verify/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'status' ),
				'permission_callback' => array( __CLASS__, 'logged_in' ),
			)
		);
	}

	/**
	 * Logged-in users only.
	 *
	 * @return bool
	 */
	public static function logged_in() {
		return is_user_logged_in();
	}

	/**
	 * Send a code.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function send( $request ) {
		$purpose    = (string) $request->get_param( 'purpose' );
		$listing_id = absint( $request->get_param( 'listing_id' ) );
		$phone      = (string) $request->get_param( 'phone' );

		if ( 'claim' === sanitize_key( $purpose ) ) {
			$resolved = VLPN_Listora::claim_phone( $listing_id, $phone );
			if ( is_wp_error( $resolved ) ) {
				return $resolved;
			}
			$phone = $resolved;
		}

		$result = VLPN_OTP::send( get_current_user_id(), $phone, $purpose, $listing_id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response( $result );
	}

	/**
	 * Check a code.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function check( $request ) {
		$purpose    = (string) $request->get_param( 'purpose' );
		$listing_id = absint( $request->get_param( 'listing_id' ) );
		$phone      = (string) $request->get_param( 'phone' );
		$code       = (string) $request->get_param( 'code' );

		if ( 'claim' === sanitize_key( $purpose ) ) {
			$resolved = VLPN_Listora::claim_phone( $listing_id, $phone );
			if ( is_wp_error( $resolved ) ) {
				return $resolved;
			}
			$phone = $resolved;
		}

		$result = VLPN_OTP::check( get_current_user_id(), $phone, $code, $purpose, $listing_id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response( $result );
	}

	/**
	 * Verification status.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function status( $request ) {
		$purpose    = (string) $request->get_param( 'purpose' );
		$listing_id = absint( $request->get_param( 'listing_id' ) );
		$phone      = (string) $request->get_param( 'phone' );

		if ( 'claim' === sanitize_key( $purpose ) ) {
			$resolved = VLPN_Listora::claim_phone( $listing_id, $phone );
			if ( is_wp_error( $resolved ) ) {
				return $resolved;
			}
			$phone = $resolved;
		}

		return rest_ensure_response( VLPN_OTP::status( get_current_user_id(), $phone, $purpose ) );
	}
}
