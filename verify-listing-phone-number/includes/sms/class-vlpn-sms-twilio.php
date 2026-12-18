<?php
/**
 * Twilio Programmable SMS adapter.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

/**
 * Twilio sender.
 */
class VLPN_SMS_Twilio implements VLPN_SMS_Provider {

	/**
	 * Settings snapshot.
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param array|null $settings Settings.
	 */
	public function __construct( $settings = null ) {
		$this->settings = is_array( $settings ) ? $settings : VLPN_Settings::get();
	}

	/**
	 * {@inheritdoc}
	 */
	public function slug() {
		return 'twilio';
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_ready() {
		$has_sender = '' !== trim( (string) $this->settings['twilio_from'] ) || '' !== trim( (string) $this->settings['twilio_messaging_service'] );
		return '' !== trim( (string) $this->settings['twilio_account_sid'] )
			&& '' !== trim( (string) $this->settings['twilio_auth_token'] )
			&& $has_sender;
	}

	/**
	 * Build the Twilio request without sending it.
	 *
	 * @param string $e164 Destination.
	 * @param string $body Message.
	 * @return array{url:string,args:array}|WP_Error
	 */
	public function build_request( $e164, $body ) {
		if ( ! $this->is_ready() ) {
			return new WP_Error( 'vlpn_twilio_unconfigured', __( 'Twilio is selected but the Account SID, Auth Token, and a From number or Messaging Service SID are not all saved.', 'verify-listing-phone-number' ) );
		}

		$sid = trim( (string) $this->settings['twilio_account_sid'] );
		$url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode( $sid ) . '/Messages.json';

		$payload = array(
			'To'   => $e164,
			'Body' => $body,
		);
		$service = trim( (string) $this->settings['twilio_messaging_service'] );
		$from    = trim( (string) $this->settings['twilio_from'] );
		if ( '' !== $service ) {
			if ( 0 !== strpos( $service, 'MG' ) ) {
				return new WP_Error( 'vlpn_twilio_sender', __( 'The Messaging Service box has an API key or another Twilio SID. Clear it, then paste a Twilio phone number in From. A Messaging Service SID starts with MG, and trial accounts cannot use one.', 'verify-listing-phone-number' ) );
			}
			$payload['MessagingServiceSid'] = $service;
		} else {
			$payload['From'] = $from;
		}

		return array(
			'url'  => $url,
			'args' => array(
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( $sid . ':' . $this->settings['twilio_auth_token'] ),
				),
				'body'    => $payload,
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function send( $e164, $body ) {
		$request = $this->build_request( $e164, $body );
		if ( is_wp_error( $request ) ) {
			return $request;
		}

		$response = VLPN_HTTP::post( $request['url'], $request['args'] );
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'vlpn_twilio_http', __( 'The verification SMS could not be sent.', 'verify-listing-phone-number' ) );
		}

		$code = VLPN_HTTP::response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			$detail = self::twilio_error_detail( VLPN_HTTP::response_body( $response ) );
			$message = __( 'Twilio did not accept the verification SMS.', 'verify-listing-phone-number' );
			if ( '' !== $detail ) {
				$message .= ' ' . $detail;
			}
			return new WP_Error( 'vlpn_twilio_rejected', $message );
		}

		return true;
	}

	/**
	 * Twilio's own error text, with no credentials.
	 *
	 * @param string $body Response body.
	 * @return string
	 */
	private static function twilio_error_detail( $body ) {
		$data = json_decode( (string) $body, true );
		if ( ! is_array( $data ) || empty( $data['message'] ) ) {
			return '';
		}
		$detail = sanitize_text_field( (string) $data['message'] );
		if ( ! empty( $data['code'] ) ) {
			$detail .= ' (' . sanitize_text_field( (string) $data['code'] ) . ')';
		}
		return $detail;
	}
}
