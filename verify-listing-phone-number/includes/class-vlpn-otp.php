<?php
/**
 * One-time codes and verification tokens.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

/**
 * OTP handler.
 */
class VLPN_OTP {

	/**
	 * Hash a secret with the site salt when available.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	public static function hash( $value ) {
		$salt = function_exists( 'wp_salt' ) ? wp_salt( 'auth' ) : 'vlpn-test-salt';
		return hash_hmac( 'sha256', (string) $value, $salt );
	}

	/**
	 * Store key for a pending code.
	 *
	 * @param int    $user_id User ID.
	 * @param string $e164    Phone.
	 * @param string $purpose Purpose.
	 * @return string
	 */
	public static function code_key( $user_id, $e164, $purpose ) {
		return 'vlpn_otp_' . md5( (int) $user_id . '|' . $e164 . '|' . $purpose );
	}

	/**
	 * Rate-limit key.
	 *
	 * @param string $bucket Bucket name.
	 * @param string $id     Identifier.
	 * @return string
	 */
	public static function rate_key( $bucket, $id ) {
		return 'vlpn_rl_' . $bucket . '_' . md5( (string) $id );
	}

	/**
	 * Generate a numeric code.
	 *
	 * @return string
	 */
	public static function generate_code() {
		return str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
	}

	/**
	 * Start a challenge and send the SMS.
	 *
	 * @param int    $user_id    User ID.
	 * @param string $phone      Raw phone.
	 * @param string $purpose    submit|claim.
	 * @param int    $listing_id Listing ID for claims.
	 * @return array|WP_Error
	 */
	public static function send( $user_id, $phone, $purpose, $listing_id = 0 ) {
		$user_id = (int) $user_id;
		$purpose = self::normalize_purpose( $purpose );
		if ( $user_id < 1 ) {
			return new WP_Error( 'vlpn_login_required', __( 'Log in to verify a phone number.', 'verify-listing-phone-number' ), array( 'status' => 401 ) );
		}
		if ( is_wp_error( $purpose ) ) {
			return $purpose;
		}

		$e164 = VLPN_Phone::require_allowed( $phone );
		if ( is_wp_error( $e164 ) ) {
			return $e164;
		}

		$settings = VLPN_Settings::get();
		$now      = VLPN_Store::now();
		$key      = self::code_key( $user_id, $e164, $purpose );
		$existing = VLPN_Store::get( $key );
		if ( is_array( $existing ) && ! empty( $existing['sent_at'] ) && ( $now - (int) $existing['sent_at'] ) < (int) $settings['resend_wait'] ) {
			$wait = (int) $settings['resend_wait'] - ( $now - (int) $existing['sent_at'] );
			return new WP_Error( 'vlpn_resend_wait', sprintf( __( 'Wait %d seconds before requesting another code.', 'verify-listing-phone-number' ), $wait ), array( 'status' => 429 ) );
		}

		$user_count = (int) VLPN_Store::get( self::rate_key( 'user', (string) $user_id ) );
		$phone_count = (int) VLPN_Store::get( self::rate_key( 'phone', $e164 ) );
		if ( $user_count >= (int) $settings['hourly_cap'] || $phone_count >= (int) $settings['hourly_cap'] ) {
			return new WP_Error( 'vlpn_hourly_cap', __( 'Too many verification texts were sent. Try again later.', 'verify-listing-phone-number' ), array( 'status' => 429 ) );
		}

		$code = self::generate_code();
		$sent = VLPN_SMS::send( $e164, VLPN_SMS::otp_message( $code ) );
		if ( is_wp_error( $sent ) ) {
			return $sent;
		}

		VLPN_Store::set(
			$key,
			array(
				'hash'       => self::hash( $code ),
				'attempts'   => 0,
				'sent_at'    => $now,
				'listing_id' => (int) $listing_id,
				'e164'       => $e164,
				'purpose'    => $purpose,
			),
			(int) $settings['otp_ttl']
		);
		VLPN_Store::set( self::rate_key( 'user', (string) $user_id ), $user_count + 1, HOUR_IN_SECONDS );
		VLPN_Store::set( self::rate_key( 'phone', $e164 ), $phone_count + 1, HOUR_IN_SECONDS );

		return array(
			'sent'       => true,
			'phone'      => $e164,
			'purpose'    => $purpose,
			'expires_in' => (int) $settings['otp_ttl'],
			'resend_in'  => (int) $settings['resend_wait'],
		);
	}

	/**
	 * Check a code and issue a verification token.
	 *
	 * @param int    $user_id    User ID.
	 * @param string $phone      Raw phone.
	 * @param string $code       Code.
	 * @param string $purpose    Purpose.
	 * @param int    $listing_id Listing ID.
	 * @return array|WP_Error
	 */
	public static function check( $user_id, $phone, $code, $purpose, $listing_id = 0 ) {
		$user_id = (int) $user_id;
		$purpose = self::normalize_purpose( $purpose );
		if ( $user_id < 1 ) {
			return new WP_Error( 'vlpn_login_required', __( 'Log in to verify a phone number.', 'verify-listing-phone-number' ), array( 'status' => 401 ) );
		}
		if ( is_wp_error( $purpose ) ) {
			return $purpose;
		}

		$e164 = VLPN_Phone::require_allowed( $phone );
		if ( is_wp_error( $e164 ) ) {
			return $e164;
		}

		$code = preg_replace( '/\D+/', '', (string) $code );
		if ( 6 !== strlen( $code ) ) {
			return new WP_Error( 'vlpn_code_invalid', __( 'Enter the 6-digit code from the text message.', 'verify-listing-phone-number' ), array( 'status' => 400 ) );
		}

		$settings = VLPN_Settings::get();
		$key      = self::code_key( $user_id, $e164, $purpose );
		$row      = VLPN_Store::get( $key );
		if ( ! is_array( $row ) ) {
			return new WP_Error( 'vlpn_code_expired', __( 'That code has expired. Send a new one.', 'verify-listing-phone-number' ), array( 'status' => 400 ) );
		}

		$attempts = isset( $row['attempts'] ) ? (int) $row['attempts'] : 0;
		if ( $attempts >= (int) $settings['max_attempts'] ) {
			VLPN_Store::delete( $key );
			return new WP_Error( 'vlpn_code_locked', __( 'Too many incorrect codes. Send a new one.', 'verify-listing-phone-number' ), array( 'status' => 429 ) );
		}

		if ( ! hash_equals( (string) $row['hash'], self::hash( $code ) ) ) {
			$row['attempts'] = $attempts + 1;
			$ttl             = max( 1, (int) $settings['otp_ttl'] - ( VLPN_Store::now() - (int) $row['sent_at'] ) );
			VLPN_Store::set( $key, $row, $ttl );
			return new WP_Error( 'vlpn_code_mismatch', __( 'That code is not correct.', 'verify-listing-phone-number' ), array( 'status' => 400 ) );
		}

		VLPN_Store::delete( $key );
		$token = bin2hex( random_bytes( 16 ) );
		VLPN_Store::set(
			self::token_key( $token ),
			array(
				'user_id'    => $user_id,
				'e164'       => $e164,
				'purpose'    => $purpose,
				'listing_id' => (int) $listing_id,
				'created'    => VLPN_Store::now(),
			),
			(int) $settings['token_ttl']
		);
		VLPN_Store::set(
			self::status_key( $user_id, $e164, $purpose ),
			array(
				'token'      => $token,
				'listing_id' => (int) $listing_id,
			),
			(int) $settings['token_ttl']
		);

		return array(
			'verified' => true,
			'phone'    => $e164,
			'purpose'  => $purpose,
			'token'    => $token,
		);
	}

	/**
	 * Whether this user already verified the phone for the purpose.
	 *
	 * @param int    $user_id User ID.
	 * @param string $phone   Raw phone.
	 * @param string $purpose Purpose.
	 * @return array
	 */
	public static function status( $user_id, $phone, $purpose ) {
		$purpose = self::normalize_purpose( $purpose );
		$e164    = VLPN_Phone::normalize( $phone );
		if ( is_wp_error( $purpose ) || '' === $e164 ) {
			return array(
				'verified' => false,
				'phone'    => $e164,
			);
		}
		$row = VLPN_Store::get( self::status_key( (int) $user_id, $e164, $purpose ) );
		return array(
			'verified' => is_array( $row ) && ! empty( $row['token'] ),
			'phone'    => $e164,
			'purpose'  => $purpose,
			'token'    => is_array( $row ) && ! empty( $row['token'] ) ? $row['token'] : '',
		);
	}

	/**
	 * Validate a verification token against a user, phone, and purpose.
	 *
	 * @param string $token      Token.
	 * @param int    $user_id    User ID.
	 * @param string $e164       Phone.
	 * @param string $purpose    Purpose.
	 * @param int    $listing_id Listing ID, 0 to skip.
	 * @return true|WP_Error
	 */
	public static function consume_token( $token, $user_id, $e164, $purpose, $listing_id = 0 ) {
		$token = trim( (string) $token );
		if ( '' === $token ) {
			return new WP_Error( 'vlpn_unverified', __( 'Verify the listing phone number before continuing.', 'verify-listing-phone-number' ), array( 'status' => 403 ) );
		}
		$row = VLPN_Store::get( self::token_key( $token ) );
		if ( ! is_array( $row ) ) {
			return new WP_Error( 'vlpn_unverified', __( 'Verify the listing phone number before continuing.', 'verify-listing-phone-number' ), array( 'status' => 403 ) );
		}
		if ( (int) $row['user_id'] !== (int) $user_id || (string) $row['e164'] !== (string) $e164 || (string) $row['purpose'] !== (string) $purpose ) {
			return new WP_Error( 'vlpn_unverified', __( 'Verify the listing phone number before continuing.', 'verify-listing-phone-number' ), array( 'status' => 403 ) );
		}
		if ( $listing_id > 0 && ! empty( $row['listing_id'] ) && (int) $row['listing_id'] !== (int) $listing_id ) {
			return new WP_Error( 'vlpn_unverified', __( 'Verify the listing phone number before continuing.', 'verify-listing-phone-number' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Token store key.
	 *
	 * @param string $token Token.
	 * @return string
	 */
	public static function token_key( $token ) {
		return 'vlpn_tok_' . self::hash( $token );
	}

	/**
	 * Status store key.
	 *
	 * @param int    $user_id User ID.
	 * @param string $e164    Phone.
	 * @param string $purpose Purpose.
	 * @return string
	 */
	public static function status_key( $user_id, $e164, $purpose ) {
		return 'vlpn_ok_' . md5( (int) $user_id . '|' . $e164 . '|' . $purpose );
	}

	/**
	 * Normalize purpose.
	 *
	 * @param string $purpose Purpose.
	 * @return string|WP_Error
	 */
	public static function normalize_purpose( $purpose ) {
		$purpose = sanitize_key( (string) $purpose );
		if ( ! in_array( $purpose, array( 'submit', 'claim' ), true ) ) {
			return new WP_Error( 'vlpn_bad_purpose', __( 'Verification purpose must be submit or claim.', 'verify-listing-phone-number' ), array( 'status' => 400 ) );
		}
		return $purpose;
	}
}
