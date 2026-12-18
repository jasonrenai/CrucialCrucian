<?php
/**
 * Caribbean and NANP phone normalization.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

/**
 * Phone helper.
 */
class VLPN_Phone {

	/**
	 * Caribbean country calling codes that are not NANP +1.
	 *
	 * @return string[]
	 */
	public static function caribbean_country_codes() {
		return array( '297', '501', '502', '503', '504', '505', '506', '507', '509', '590', '592', '594', '596', '597', '599', '53' );
	}

	/**
	 * Caribbean NANP area codes.
	 *
	 * @return string[]
	 */
	public static function caribbean_nanp_area_codes() {
		return array(
			'242', // Bahamas.
			'246', // Barbados.
			'264', // Anguilla.
			'268', // Antigua and Barbuda.
			'284', // British Virgin Islands.
			'340', // US Virgin Islands.
			'345', // Cayman Islands.
			'441', // Bermuda.
			'473', // Grenada.
			'649', // Turks and Caicos.
			'658', // Jamaica overlay.
			'664', // Montserrat.
			'721', // Sint Maarten.
			'758', // Saint Lucia.
			'767', // Dominica.
			'784', // Saint Vincent and the Grenadines.
			'787', // Puerto Rico.
			'809', // Dominican Republic.
			'829', // Dominican Republic.
			'849', // Dominican Republic.
			'868', // Trinidad and Tobago.
			'869', // Saint Kitts and Nevis.
			'876', // Jamaica.
			'939', // Puerto Rico overlay.
		);
	}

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

		foreach ( self::caribbean_country_codes() as $code ) {
			if ( 0 === strpos( $digits, $code ) && strlen( $digits ) >= strlen( $code ) + 7 ) {
				return '+' . $digits;
			}
		}

		return '+' . $digits;
	}

	/**
	 * Whether an E.164 number is on the Caribbean allowlist.
	 *
	 * @param string $e164 Normalized phone.
	 * @return bool
	 */
	public static function is_allowed( $e164 ) {
		$e164 = self::normalize( $e164 );
		if ( '' === $e164 || '+' !== $e164[0] ) {
			return false;
		}
		$digits = substr( $e164, 1 );

		if ( 0 === strpos( $digits, '1' ) && 11 === strlen( $digits ) ) {
			$area = substr( $digits, 1, 3 );
			return in_array( $area, self::caribbean_nanp_area_codes(), true );
		}

		foreach ( self::caribbean_country_codes() as $code ) {
			if ( 0 === strpos( $digits, $code ) && strlen( $digits ) >= strlen( $code ) + 7 && strlen( $digits ) <= 15 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Normalize and reject numbers outside the Caribbean allowlist.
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
			return new WP_Error( 'vlpn_phone_not_caribbean', __( 'Verification SMS is sent only to Caribbean mobile numbers.', 'verify-listing-phone-number' ), array( 'status' => 400 ) );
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
