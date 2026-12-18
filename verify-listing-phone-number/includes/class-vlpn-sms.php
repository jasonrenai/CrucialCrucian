<?php
/**
 * Active SMS provider factory.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

/**
 * SMS facade.
 */
class VLPN_SMS {

	/**
	 * Provider override for tests.
	 *
	 * @var VLPN_SMS_Provider|null
	 */
	public static $provider = null;

	/**
	 * Active provider.
	 *
	 * @return VLPN_SMS_Provider
	 */
	public static function provider() {
		if ( self::$provider instanceof VLPN_SMS_Provider ) {
			return self::$provider;
		}
		$settings = VLPN_Settings::get();
		if ( 'twilio' === $settings['provider'] ) {
			return new VLPN_SMS_Twilio( $settings );
		}
		return new VLPN_SMS_Brevo( $settings );
	}

	/**
	 * OTP message body.
	 *
	 * @param string $code 6-digit code.
	 * @return string
	 */
	public static function otp_message( $code ) {
		return sprintf( 'Crucial Crucian code: %s. It expires in 10 minutes.', $code );
	}

	/**
	 * Send through the active provider.
	 *
	 * @param string $e164 Destination.
	 * @param string $body Message.
	 * @return true|WP_Error
	 */
	public static function send( $e164, $body ) {
		$provider = self::provider();
		if ( ! $provider->is_ready() ) {
			return new WP_Error( 'vlpn_sms_unconfigured', __( 'SMS is not configured. Save Twilio or Brevo credentials in Verify Listing Phone Number settings.', 'verify-listing-phone-number' ) );
		}
		return $provider->send( $e164, $body );
	}
}
