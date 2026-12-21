<?php
/**
 * SMS provider contract.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends one transactional SMS.
 */
interface VLPN_SMS_Provider {

	/**
	 * Provider slug.
	 *
	 * @return string
	 */
	public function slug();

	/**
	 * Whether credentials are present.
	 *
	 * @return bool
	 */
	public function is_ready();

	/**
	 * Send a message.
	 *
	 * @param string $e164 Destination in E.164.
	 * @param string $body Message body.
	 * @return true|WP_Error
	 */
	public function send( $e164, $body );
}
