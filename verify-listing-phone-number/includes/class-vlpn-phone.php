<?php
/**
 * Phone normalization for SMS verification.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

/**
 * Phone helper.
 */
class VLPN_Phone {

	/**
	 * Digits only.
	 *
	 * @param string $phone Raw phone.
	 * @return string
	 */
	public static function digits( $phone ) {
		return preg_replace( '/\D+/', '', (string) $phone );
	}

	/**
	 * Normalize a phone number to E.164.
	 *
	 * Bare 7-digit numbers are treated as USVI 340. Bare 10-digit numbers are treated as +1.
	 *
	 * @param string $phone Raw phone.
	 * @return string Empty string when the number cannot be normalized.
	 */
	public static function normalize( $phone ) {
		$raw    = trim( (string) $phone );
		$digits = self::digits( $raw );
		if ( '' === $digits ) {
			return '';
		}

		if ( 0 === strpos( $raw, '+' ) ) {
			return '+' . $digits;
		}

		if ( 0 === strpos( $digits, '00' ) ) {
			$digits = substr( $digits, 2 );
			return '' !== $digits ? '+' . $digits : '';
		}

		if ( 7 === strlen( $digits ) ) {
			return '+1340' . $digits;
		}

		if ( 10 === strlen( $digits ) ) {
			return '+1' . $digits;
		}

		if ( 11 === strlen( $digits ) && '1' === $digits[0] ) {
			return '+' . $digits;
		}

		return '+' . $digits;
	}

	/**
	 * Whether a normalized number is a usable E.164 destination.
	 *
	 * Any country is accepted. The number must be 8 to 15 digits after the plus sign.
	 *
	 * @param string $e164 Normalized phone.
	 * @return bool
	 */
	public static function is_allowed( $e164 ) {
		$e164 = self::normalize( $e164 );
		if ( '' === $e164 || '+' !== $e164[0] ) {
			return false;
		}
		$length = strlen( substr( $e164, 1 ) );
		return $length >= 8 && $length <= 15;
	}

	/**
	 * Normalize and reject numbers that cannot receive an SMS.
	 *
	 * @param string $phone Raw phone.
	 * @return string|WP_Error E.164 or error.
	 */
	public static function require_allowed( $phone ) {
		$e164 = self::normalize( $phone );
		if ( '' === $e164 ) {
			return new WP_Error( 'vlpn_phone_missing', __( 'Enter a mobile phone number that can receive SMS.', 'verify-listing-phone-number' ), array( 'status' => 400 ) );
		}
		if ( ! self::is_allowed( $e164 ) ) {
			return new WP_Error( 'vlpn_phone_invalid', __( 'Enter a valid mobile number that can receive SMS.', 'verify-listing-phone-number' ), array( 'status' => 400 ) );
		}
		return $e164;
	}

	/**
	 * Digits for Brevo recipient, including country code and no plus sign.
	 *
	 * @param string $e164 E.164 phone.
	 * @return string
	 */
	public static function brevo_recipient( $e164 ) {
		return self::digits( $e164 );
	}
}
