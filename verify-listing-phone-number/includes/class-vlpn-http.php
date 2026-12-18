<?php
/**
 * HTTP helper. Tests replace the dispatcher with a mock.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

/**
 * Outbound HTTP.
 */
class VLPN_HTTP {

	/**
	 * Optional mock dispatcher: function( string $url, array $args ): array|WP_Error.
	 *
	 * @var callable|null
	 */
	public static $dispatcher = null;

	/**
	 * POST a remote URL.
	 *
	 * @param string $url  URL.
	 * @param array  $args wp_remote_post args.
	 * @return array|WP_Error
	 */
	public static function post( $url, $args = array() ) {
		if ( is_callable( self::$dispatcher ) ) {
			return call_user_func( self::$dispatcher, $url, $args );
		}

		$defaults = array(
			'timeout'    => 20,
			'user-agent' => 'CrucialCrucianVerifyListingPhone/' . VLPN_VERSION . '; ' . home_url( '/' ),
		);

		return wp_remote_post( $url, array_merge( $defaults, $args ) );
	}

	/**
	 * Response code helper that works with mocked arrays.
	 *
	 * @param array|WP_Error $response Response.
	 * @return int
	 */
	public static function response_code( $response ) {
		if ( is_wp_error( $response ) ) {
			return 0;
		}
		if ( function_exists( 'wp_remote_retrieve_response_code' ) ) {
			return (int) wp_remote_retrieve_response_code( $response );
		}
		return isset( $response['response']['code'] ) ? (int) $response['response']['code'] : 0;
	}

	/**
	 * Response body helper that works with mocked arrays.
	 *
	 * @param array|WP_Error $response Response.
	 * @return string
	 */
	public static function response_body( $response ) {
		if ( is_wp_error( $response ) ) {
			return '';
		}
		if ( function_exists( 'wp_remote_retrieve_body' ) ) {
			return (string) wp_remote_retrieve_body( $response );
		}
		return isset( $response['body'] ) ? (string) $response['body'] : '';
	}
}
