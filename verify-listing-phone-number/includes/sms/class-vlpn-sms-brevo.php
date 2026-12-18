<?php
/**
 * Brevo transactional SMS adapter.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

/**
 * Brevo sender.
 */
class VLPN_SMS_Brevo implements VLPN_SMS_Provider {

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
		return 'brevo';
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_ready() {
		return '' !== trim( (string) $this->settings['brevo_api_key'] ) && '' !== trim( (string) $this->settings['brevo_sender'] );
	}

	/**
	 * Build the Brevo request without sending it.
	 *
	 * @param string $e164 Destination.
	 * @param string $body Message.
	 * @return array{url:string,args:array}|WP_Error
	 */
	public function build_request( $e164, $body ) {
		if ( ! $this->is_ready() ) {
			return new WP_Error( 'vlpn_brevo_unconfigured', __( 'Brevo is selected but the API key and sender are not both saved.', 'verify-listing-phone-number' ) );
		}

		$payload = array(
			'sender'             => substr( preg_replace( '/[^A-Za-z0-9]/', '', (string) $this->settings['brevo_sender'] ), 0, 11 ),
			'recipient'          => VLPN_Phone::brevo_recipient( $e164 ),
			'content'            => $body,
			'type'               => 'transactional',
			'tag'                => 'listingPhoneVerify',
			'unicodeEnabled'     => false,
			'organisationPrefix' => (string) $this->settings['brevo_org_prefix'],
		);

		return array(
			'url'  => 'https://api.brevo.com/v3/transactionalSMS/send',
			'args' => array(
				'headers' => array(
					'accept'       => 'application/json',
					'api-key'      => (string) $this->settings['brevo_api_key'],
					'content-type' => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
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
			return new WP_Error( 'vlpn_brevo_http', __( 'The verification SMS could not be sent.', 'verify-listing-phone-number' ) );
		}

		$code = VLPN_HTTP::response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error( 'vlpn_brevo_rejected', __( 'Brevo did not accept the verification SMS. Check the destination number, sender registration, and SMS credits.', 'verify-listing-phone-number' ) );
		}

		return true;
	}
}
