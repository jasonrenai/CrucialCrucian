<?php
/**
 * Run plugin unit tests.
 *
 * @package Verify_Listing_Phone_Number
 */

require __DIR__ . '/bootstrap.php';

$failures = 0;
$passed   = 0;

function vlpn_test( $name, $fn ) {
	global $failures, $passed;
	vlpn_reset();
	try {
		$fn();
		++$passed;
		echo "PASS {$name}\n";
	} catch ( Exception $e ) {
		++$failures;
		echo "FAIL {$name}: " . $e->getMessage() . "\n";
	}
}

vlpn_test(
	'normalizes local USVI numbers',
	function () {
		vlpn_assert( '+13402034030' === VLPN_Phone::normalize( '(340) 203-4030' ), 'expected +13402034030' );
		vlpn_assert( '+13402034030' === VLPN_Phone::normalize( '3402034030' ), '10-digit should become +1' );
		vlpn_assert( '+13402034030' === VLPN_Phone::normalize( '2034030' ), '7-digit should assume 340' );
		vlpn_assert( VLPN_Phone::is_allowed( '(340) 203-4030' ), 'USVI should be allowed' );
		vlpn_assert( VLPN_Phone::is_allowed( '+18765550100' ), 'Jamaica should be allowed' );
		vlpn_assert( VLPN_Phone::is_allowed( '+14155550100' ), 'US numbers should be allowed' );
		vlpn_assert( '+447911123456' === VLPN_Phone::normalize( '+44 7911 123456' ), 'international numbers keep their country code' );
		vlpn_assert( VLPN_Phone::is_allowed( '+447911123456' ), 'UK numbers should be allowed' );
		vlpn_assert( ! VLPN_Phone::is_allowed( '+12345' ), 'too-short numbers should be rejected' );
		vlpn_assert( '13402034030' === VLPN_Phone::brevo_recipient( '+13402034030' ), 'Brevo recipient drops plus' );
	}
);

vlpn_test(
	'TWILIO request payload',
	function () {
		$twilio = new VLPN_SMS_Twilio(
			array(
				'twilio_account_sid'       => 'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
				'twilio_auth_token'        => 'token',
				'twilio_from'              => '+13405550100',
				'twilio_messaging_service' => '',
			)
		);
		$request = $twilio->build_request( '+13402034030', VLPN_SMS::otp_message( '123456' ) );
		vlpn_assert( ! is_wp_error( $request ), 'Twilio request should build' );
		vlpn_assert( false !== strpos( $request['url'], '/Accounts/ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx/Messages.json' ), 'Twilio URL' );
		vlpn_assert( '+13402034030' === $request['args']['body']['To'], 'Twilio To' );
		vlpn_assert( '+13405550100' === $request['args']['body']['From'], 'Twilio From' );
		vlpn_assert( false !== strpos( $request['args']['body']['Body'], '123456' ), 'Twilio body contains code' );

		$bad_sender = new VLPN_SMS_Twilio(
			array(
				'twilio_account_sid'       => 'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
				'twilio_auth_token'        => 'token',
				'twilio_from'              => '',
				'twilio_messaging_service' => 'SKxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
			)
		);
		$rejected = $bad_sender->build_request( '+14155550100', 'code' );
		vlpn_assert( is_wp_error( $rejected ), 'an API key SID should not be used as the sender' );
	}
);

vlpn_test(
	'Brevo request payload',
	function () {
		$brevo = new VLPN_SMS_Brevo(
			array(
				'brevo_api_key'    => 'brevo-key',
				'brevo_sender'     => 'Crucial',
				'brevo_org_prefix' => 'Crucial Crucian',
			)
		);
		$request = $brevo->build_request( '+13402034030', VLPN_SMS::otp_message( '654321' ) );
		vlpn_assert( ! is_wp_error( $request ), 'Brevo request should build' );
		vlpn_assert( 'https://api.brevo.com/v3/transactionalSMS/send' === $request['url'], 'Brevo URL' );
		$payload = json_decode( $request['args']['body'], true );
		vlpn_assert( '13402034030' === $payload['recipient'], 'Brevo recipient' );
		vlpn_assert( 'transactional' === $payload['type'], 'Brevo type' );
		vlpn_assert( false === strpos( strtolower( $payload['content'] ), 'stop' ), 'No STOP wording' );
		vlpn_assert( 'brevo-key' === $request['args']['headers']['api-key'], 'Brevo API key header' );
	}
);

vlpn_test(
	'OTP send, check, expiry, and attempt limit',
	function () {
		$send = VLPN_OTP::send( 7, '(340) 203-4030', 'submit' );
		vlpn_assert( ! is_wp_error( $send ), 'send should succeed: ' . ( is_wp_error( $send ) ? $send->get_error_message() : '' ) );
		vlpn_assert( 1 === count( VLPN_SMS::$provider->sent ), 'SMS should be sent once' );

		$bad = VLPN_OTP::check( 7, '(340) 203-4030', '000000', 'submit' );
		vlpn_assert( is_wp_error( $bad ), 'wrong code should fail' );

		preg_match( '/(\d{6})/', VLPN_SMS::$provider->sent[0][1], $matches );
		$code = $matches[1];
		$ok   = VLPN_OTP::check( 7, '(340) 203-4030', $code, 'submit' );
		vlpn_assert( ! is_wp_error( $ok ) && ! empty( $ok['token'] ), 'correct code should issue a token' );

		$status = VLPN_OTP::status( 7, '(340) 203-4030', 'submit' );
		vlpn_assert( ! empty( $status['verified'] ), 'status should be verified' );

		VLPN_Store::$now = time();
		VLPN_OTP::send( 7, '(340) 203-4030', 'claim', 99 );
		VLPN_Store::$now = VLPN_Store::$now + 601;
		$expired = VLPN_OTP::check( 7, '(340) 203-4030', '123456', 'claim', 99 );
		vlpn_assert( is_wp_error( $expired ), 'expired code should fail' );

		VLPN_Store::$now = time() + 1000;
		VLPN_SMS::$provider = new VLPN_Fake_SMS();
		VLPN_OTP::send( 7, '(340) 203-4030', 'submit' );
		for ( $i = 0; $i < 5; $i++ ) {
			VLPN_OTP::check( 7, '(340) 203-4030', '111111', 'submit' );
		}
		$locked = VLPN_OTP::check( 7, '(340) 203-4030', '111111', 'submit' );
		vlpn_assert( is_wp_error( $locked ), 'too many attempts should lock' );
	}
);

vlpn_test(
	'frontend submit is blocked until the phone is verified',
	function () {
		$request = new VLPN_Test_Request(
			array(
				'listing_type' => 'restaurant',
				'phone'        => '(340) 203-4030',
			),
			'/listora/v1/submit',
			'POST'
		);
		$blocked = VLPN_Listora::verify_submit_request( $request, 0 );
		vlpn_assert( is_wp_error( $blocked ), 'unverified submit should fail' );

		VLPN_OTP::send( 7, '(340) 203-4030', 'submit' );
		preg_match( '/(\d{6})/', VLPN_SMS::$provider->sent[0][1], $matches );
		$ok = VLPN_OTP::check( 7, '(340) 203-4030', $matches[1], 'submit' );
		$request->params['cc_phone_verify_token'] = $ok['token'];
		$allowed = VLPN_Listora::verify_submit_request( $request, 0 );
		vlpn_assert( true === $allowed, 'verified submit should pass' );
	}
);

vlpn_test(
	'beach listings skip phone verification',
	function () {
		$request = new VLPN_Test_Request(
			array(
				'listing_type' => 'beach',
				'title'        => 'Cane Bay',
			),
			'/listora/v1/submit',
			'POST'
		);
		vlpn_assert( true === VLPN_Listora::verify_submit_request( $request, 0 ), 'beach should skip' );
	}
);

vlpn_test(
	'admin requests skip the frontend gate',
	function () {
		$GLOBALS['vlpn_test_admin'] = true;
		$request = new VLPN_Test_Request(
			array(
				'listing_type' => 'restaurant',
				'phone'        => '(340) 203-4030',
			),
			'/listora/v1/submit',
			'POST'
		);
		vlpn_assert( true === VLPN_Listora::verify_submit_request( $request, 0 ), 'admin should skip' );
	}
);

vlpn_test(
	'claim uses the listing phone and requires verification',
	function () {
		$GLOBALS['vlpn_post_meta'][55]['_listora_phone'] = '(340) 776-2976';
		$request = new VLPN_Test_Request(
			array(
				'listing_id' => 55,
				'proof_text' => 'I own this restaurant',
				'phone'      => '(340) 111-1111',
			),
			'/listora/v1/claims',
			'POST'
		);
		$blocked = VLPN_Listora::verify_claim_request( $request );
		vlpn_assert( is_wp_error( $blocked ), 'unverified claim should fail' );

		$phone = VLPN_Listora::claim_phone( 55, '(340) 111-1111' );
		vlpn_assert( '(340) 776-2976' === $phone, 'claim phone should be the listing phone' );

		VLPN_OTP::send( 7, $phone, 'claim', 55 );
		preg_match( '/(\d{6})/', VLPN_SMS::$provider->sent[0][1], $matches );
		$ok = VLPN_OTP::check( 7, $phone, $matches[1], 'claim', 55 );
		$request->params['cc_phone_verify_token'] = $ok['token'];
		vlpn_assert( true === VLPN_Listora::verify_claim_request( $request ), 'verified claim should pass' );
	}
);

vlpn_test(
	'claim without a listing phone requires a posted mobile number',
	function () {
		$missing = VLPN_Listora::claim_phone( 88, '' );
		vlpn_assert( is_wp_error( $missing ), 'empty listing phone needs a posted number' );
		$posted = VLPN_Listora::claim_phone( 88, '(340) 555-0199' );
		vlpn_assert( '(340) 555-0199' === $posted, 'posted mobile should be used' );
	}
);

vlpn_test(
	'mocked HTTP send uses the active adapter',
	function () {
		VLPN_SMS::$provider = null;
		VLPN_Settings::$override = array_merge(
			VLPN_Settings::defaults(),
			array(
				'provider'       => 'brevo',
				'brevo_api_key'  => 'abc',
				'brevo_sender'   => 'Crucial',
			)
		);
		$captured = null;
		VLPN_HTTP::$dispatcher = function ( $url, $args ) use ( &$captured ) {
			$captured = array( $url, $args );
			return array(
				'response' => array( 'code' => 201 ),
				'body'     => '{"messageId":1}',
			);
		};
		$result = VLPN_SMS::send( '+13402034030', 'Crucial Crucian code: 123456. It expires in 10 minutes.' );
		vlpn_assert( true === $result, 'mocked Brevo send should succeed' );
		vlpn_assert( 'https://api.brevo.com/v3/transactionalSMS/send' === $captured[0], 'mocked URL' );
	}
);

echo "\n{$passed} passed, {$failures} failed\n";
exit( $failures > 0 ? 1 : 0 );
