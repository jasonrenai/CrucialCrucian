<?php
/**
 * Admin settings screen.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin UI.
 */
class VLPN_Admin {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_send_test' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Settings menu.
	 *
	 * @return void
	 */
	public static function menu() {
		add_menu_page(
			__( 'Verify Listing Phone Number', 'verify-listing-phone-number' ),
			__( 'Phone Verify', 'verify-listing-phone-number' ),
			'manage_options',
			'vlpn-settings',
			array( __CLASS__, 'render' ),
			'dashicons-smartphone',
			58
		);
	}

	/**
	 * Admin CSS.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( 'toplevel_page_vlpn-settings' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'vlpn-admin', VLPN_URL . 'assets/css/frontend.css', array(), VLPN_VERSION );
	}

	/**
	 * Send a test SMS from the settings screen.
	 *
	 * @return void
	 */
	public static function maybe_send_test() {
		if ( empty( $_POST['vlpn_send_test'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to send a test SMS.', 'verify-listing-phone-number' ) );
		}
		check_admin_referer( 'vlpn_send_test' );

		$phone  = isset( $_POST['vlpn_test_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['vlpn_test_phone'] ) ) : '';
		$e164   = VLPN_Phone::require_allowed( $phone );
		$result = is_wp_error( $e164 ) ? $e164 : VLPN_SMS::send( $e164, VLPN_SMS::otp_message( '000000' ) );
		$flag   = is_wp_error( $result ) ? '0' : '1';
		$msg    = is_wp_error( $result ) ? $result->get_error_message() : __( 'Test SMS sent.', 'verify-listing-phone-number' );

		$redirect = add_query_arg(
			array(
				'page'           => 'vlpn-settings',
				'vlpn-test-sent' => $flag,
				'vlpn-test-msg'  => rawurlencode( $msg ),
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Render settings.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = VLPN_Settings::get();
		$saved    = isset( $_GET['vlpn-settings-saved'] ) ? sanitize_text_field( wp_unslash( $_GET['vlpn-settings-saved'] ) ) : '';
		$tested   = isset( $_GET['vlpn-test-sent'] ) ? sanitize_text_field( wp_unslash( $_GET['vlpn-test-sent'] ) ) : '';
		$test_msg = isset( $_GET['vlpn-test-msg'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['vlpn-test-msg'] ) ) ) : '';
		?>
		<div class="wrap vlpn-admin">
			<h1><?php echo esc_html__( 'Verify Listing Phone Number', 'verify-listing-phone-number' ); ?></h1>
			<p><?php echo esc_html__( 'Frontend listing creation and claims send a one-time SMS through Twilio or Brevo. Choose one provider, save its credentials, then send a test message.', 'verify-listing-phone-number' ); ?></p>
			<?php if ( '1' === $saved ) : ?>
				<div class="notice notice-success"><p><?php echo esc_html__( 'Settings saved.', 'verify-listing-phone-number' ); ?></p></div>
			<?php endif; ?>
			<?php if ( '' !== $tested ) : ?>
				<div class="notice <?php echo '1' === $tested ? 'notice-success' : 'notice-error'; ?>"><p><?php echo esc_html( $test_msg ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="">
				<?php wp_nonce_field( 'vlpn_save_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo esc_html__( 'SMS provider', 'verify-listing-phone-number' ); ?></th>
						<td>
							<label><input type="radio" name="<?php echo esc_attr( VLPN_OPTION ); ?>[provider]" value="brevo" <?php checked( $settings['provider'], 'brevo' ); ?> /> Brevo</label>
							&nbsp;&nbsp;
							<label><input type="radio" name="<?php echo esc_attr( VLPN_OPTION ); ?>[provider]" value="twilio" <?php checked( $settings['provider'], 'twilio' ); ?> /> Twilio</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Brevo API key', 'verify-listing-phone-number' ); ?></th>
						<td>
							<input type="password" class="regular-text" name="<?php echo esc_attr( VLPN_OPTION ); ?>[brevo_api_key]" value="" autocomplete="off" />
							<?php if ( VLPN_Settings::key_hint( $settings['brevo_api_key'] ) ) : ?>
								<p class="description"><?php echo esc_html( sprintf( __( 'Saved key ends with %s. Leave the box blank to keep it.', 'verify-listing-phone-number' ), VLPN_Settings::key_hint( $settings['brevo_api_key'] ) ) ); ?></p>
								<label><input type="checkbox" name="<?php echo esc_attr( VLPN_OPTION ); ?>[clear_brevo_api_key]" value="1" /> <?php echo esc_html__( 'Clear saved Brevo API key', 'verify-listing-phone-number' ); ?></label>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Brevo sender', 'verify-listing-phone-number' ); ?></th>
						<td>
							<input type="text" class="regular-text" maxlength="11" name="<?php echo esc_attr( VLPN_OPTION ); ?>[brevo_sender]" value="<?php echo esc_attr( $settings['brevo_sender'] ); ?>" />
							<p class="description"><?php echo esc_html__( 'Alphanumeric sender, up to 11 letters or digits. Register this sender in Brevo for each destination country, including US/USVI toll-free registration.', 'verify-listing-phone-number' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Brevo organisation prefix', 'verify-listing-phone-number' ); ?></th>
						<td><input type="text" class="regular-text" name="<?php echo esc_attr( VLPN_OPTION ); ?>[brevo_org_prefix]" value="<?php echo esc_attr( $settings['brevo_org_prefix'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Twilio Account SID', 'verify-listing-phone-number' ); ?></th>
						<td><input type="text" class="regular-text" name="<?php echo esc_attr( VLPN_OPTION ); ?>[twilio_account_sid]" value="<?php echo esc_attr( $settings['twilio_account_sid'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Twilio Auth Token', 'verify-listing-phone-number' ); ?></th>
						<td>
							<input type="password" class="regular-text" name="<?php echo esc_attr( VLPN_OPTION ); ?>[twilio_auth_token]" value="" autocomplete="off" />
							<?php if ( VLPN_Settings::key_hint( $settings['twilio_auth_token'] ) ) : ?>
								<p class="description"><?php echo esc_html( sprintf( __( 'Saved token ends with %s. Leave the box blank to keep it.', 'verify-listing-phone-number' ), VLPN_Settings::key_hint( $settings['twilio_auth_token'] ) ) ); ?></p>
								<label><input type="checkbox" name="<?php echo esc_attr( VLPN_OPTION ); ?>[clear_twilio_auth_token]" value="1" /> <?php echo esc_html__( 'Clear saved Twilio Auth Token', 'verify-listing-phone-number' ); ?></label>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Twilio From number', 'verify-listing-phone-number' ); ?></th>
						<td>
							<input type="text" class="regular-text" name="<?php echo esc_attr( VLPN_OPTION ); ?>[twilio_from]" value="<?php echo esc_attr( $settings['twilio_from'] ); ?>" placeholder="+1340..." />
							<p class="description"><?php echo esc_html__( 'Paste a phone number you own in Twilio, such as +13405550100. A trial account must use this field.', 'verify-listing-phone-number' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Twilio Messaging Service SID', 'verify-listing-phone-number' ); ?></th>
						<td>
							<input type="text" class="regular-text" name="<?php echo esc_attr( VLPN_OPTION ); ?>[twilio_messaging_service]" value="<?php echo esc_attr( $settings['twilio_messaging_service'] ); ?>" placeholder="MG..." />
							<p class="description"><?php echo esc_html__( 'Optional. Leave this blank unless the SID starts with MG. An SID that starts with SK is an API key and cannot send texts.', 'verify-listing-phone-number' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save settings', 'verify-listing-phone-number' ), 'primary', 'vlpn_save_settings' ); ?>
			</form>

			<h2><?php echo esc_html__( 'Send test SMS', 'verify-listing-phone-number' ); ?></h2>
			<form method="post" action="">
				<?php wp_nonce_field( 'vlpn_send_test' ); ?>
				<p>
					<label for="vlpn_test_phone"><?php echo esc_html__( 'Mobile number', 'verify-listing-phone-number' ); ?></label><br />
					<input type="text" class="regular-text" id="vlpn_test_phone" name="vlpn_test_phone" placeholder="(340) 555-0100" />
				</p>
				<?php submit_button( __( 'Send test SMS', 'verify-listing-phone-number' ), 'secondary', 'vlpn_send_test' ); ?>
			</form>
		</div>
		<?php
	}
}
