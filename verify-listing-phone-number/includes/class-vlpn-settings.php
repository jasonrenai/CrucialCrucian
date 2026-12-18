<?php
/**
 * Plugin settings. API keys are stored in wp_options and never hardcoded.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings handler.
 */
class VLPN_Settings {

	/**
	 * In-memory settings for tests.
	 *
	 * @var array|null
	 */
	public static $override = null;

	/**
	 * Register settings hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_save' ) );
	}

	/**
	 * Save settings posted from the settings screen.
	 *
	 * @return void
	 */
	public static function maybe_save() {
		if ( empty( $_POST['vlpn_save_settings'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to save these settings.', 'verify-listing-phone-number' ) );
		}
		check_admin_referer( 'vlpn_save_settings' );

		$raw   = isset( $_POST[ VLPN_OPTION ] ) ? wp_unslash( $_POST[ VLPN_OPTION ] ) : array();
		$clean = self::sanitize( $raw );
		update_option( VLPN_OPTION, $clean, false );

		$redirect = add_query_arg(
			array(
				'page'             => 'vlpn-settings',
				'vlpn-settings-saved' => '1',
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Last four characters of a saved secret, for the settings screen.
	 *
	 * @param string $key Secret.
	 * @return string
	 */
	public static function key_hint( $key ) {
		$key = trim( (string) $key );
		if ( '' === $key ) {
			return '';
		}
		return '••••' . substr( $key, -4 );
	}

	/**
	 * Default settings. Secrets are empty on purpose.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'provider'                 => 'brevo',
			'twilio_account_sid'       => '',
			'twilio_auth_token'        => '',
			'twilio_from'              => '',
			'twilio_messaging_service' => '',
			'brevo_api_key'            => '',
			'brevo_sender'             => 'Crucial',
			'brevo_org_prefix'         => 'Crucial Crucian',
			'otp_ttl'                  => 600,
			'otp_length'               => 6,
			'max_attempts'             => 5,
			'resend_wait'              => 60,
			'hourly_cap'               => 5,
			'token_ttl'                => 1800,
		);
	}

	/**
	 * Current settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		if ( is_array( self::$override ) ) {
			return wp_parse_args( self::$override, self::defaults() );
		}
		$stored = get_option( VLPN_OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return wp_parse_args( $stored, self::defaults() );
	}

	/**
	 * One setting value.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get_value( $key ) {
		$settings = self::get();
		return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
	}

	/**
	 * Register the option with the Settings API.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			'vlpn_settings_group',
			VLPN_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize posted settings. Blank secret fields keep the previously saved secret.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$current = self::get();
		$input   = is_array( $input ) ? $input : array();
		$out     = self::defaults();

		$provider = isset( $input['provider'] ) ? sanitize_key( $input['provider'] ) : 'brevo';
		$out['provider'] = in_array( $provider, array( 'twilio', 'brevo' ), true ) ? $provider : 'brevo';

		$sid = isset( $input['twilio_account_sid'] ) ? trim( (string) $input['twilio_account_sid'] ) : '';
		$out['twilio_account_sid'] = '' !== $sid ? sanitize_text_field( $sid ) : (string) $current['twilio_account_sid'];

		$token = isset( $input['twilio_auth_token'] ) ? trim( (string) $input['twilio_auth_token'] ) : '';
		$out['twilio_auth_token'] = '' !== $token ? sanitize_text_field( $token ) : (string) $current['twilio_auth_token'];

		$out['twilio_from'] = isset( $input['twilio_from'] ) ? sanitize_text_field( $input['twilio_from'] ) : (string) $current['twilio_from'];
		$out['twilio_messaging_service'] = isset( $input['twilio_messaging_service'] ) ? sanitize_text_field( $input['twilio_messaging_service'] ) : (string) $current['twilio_messaging_service'];

		$brevo = isset( $input['brevo_api_key'] ) ? trim( (string) $input['brevo_api_key'] ) : '';
		$out['brevo_api_key'] = '' !== $brevo ? sanitize_text_field( $brevo ) : (string) $current['brevo_api_key'];

		$sender = isset( $input['brevo_sender'] ) ? sanitize_text_field( $input['brevo_sender'] ) : 'Crucial';
		$sender = preg_replace( '/[^A-Za-z0-9]/', '', $sender );
		$out['brevo_sender'] = '' !== $sender ? substr( $sender, 0, 11 ) : 'Crucial';

		$prefix = isset( $input['brevo_org_prefix'] ) ? sanitize_text_field( $input['brevo_org_prefix'] ) : 'Crucial Crucian';
		$out['brevo_org_prefix'] = '' !== $prefix ? $prefix : 'Crucial Crucian';

		if ( ! empty( $input['clear_twilio_auth_token'] ) ) {
			$out['twilio_auth_token'] = '';
		}
		if ( ! empty( $input['clear_brevo_api_key'] ) ) {
			$out['brevo_api_key'] = '';
		}

		$out['otp_ttl']      = 600;
		$out['otp_length']   = 6;
		$out['max_attempts'] = 5;
		$out['resend_wait']  = 60;
		$out['hourly_cap']   = 5;
		$out['token_ttl']    = 1800;

		return $out;
	}

	/**
	 * Whether the active provider has the credentials it needs.
	 *
	 * @return bool
	 */
	public static function provider_ready() {
		$settings = self::get();
		if ( 'twilio' === $settings['provider'] ) {
			$has_sender = '' !== trim( (string) $settings['twilio_from'] ) || '' !== trim( (string) $settings['twilio_messaging_service'] );
			return '' !== trim( (string) $settings['twilio_account_sid'] )
				&& '' !== trim( (string) $settings['twilio_auth_token'] )
				&& $has_sender;
		}
		return '' !== trim( (string) $settings['brevo_api_key'] ) && '' !== trim( (string) $settings['brevo_sender'] );
	}
}
