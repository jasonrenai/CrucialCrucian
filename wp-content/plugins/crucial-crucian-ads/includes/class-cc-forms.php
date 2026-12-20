<?php
/**
 * Account registration and contact form for staging pages.
 *
 * @package Crucial_Crucian_Ads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcodes and handlers for /register-2/ and /contact/.
 */
class CC_Forms {

	/**
	 * Hook shortcodes and form posts.
	 */
	public static function init() {
		add_shortcode( 'cc_account_register', array( __CLASS__, 'register_form' ) );
		add_shortcode( 'cc_contact_form', array( __CLASS__, 'contact_form' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_posts' ) );
	}

	/**
	 * Process registration and contact posts.
	 */
	public static function handle_posts() {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return;
		}
		if ( isset( $_POST['cc_register_submit'] ) ) {
			self::handle_register();
		}
		if ( isset( $_POST['cc_contact_submit'] ) ) {
			self::handle_contact();
		}
	}

	/**
	 * @return string
	 */
	public static function register_form() {
		if ( is_user_logged_in() ) {
			return '<p class="cc-form-note">' . esc_html__( 'You are already signed in.', 'crucial-crucian-ads' ) . '</p>';
		}
		if ( ! get_option( 'users_can_register' ) ) {
			return '<p class="cc-form-note">' . esc_html__( 'Registration is closed.', 'crucial-crucian-ads' ) . '</p>';
		}

		$error = isset( $_GET['cc_reg'] ) ? sanitize_key( wp_unslash( $_GET['cc_reg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$messages = array(
			'missing'  => 'Enter your name, username, email, and password.',
			'email'    => 'Enter a valid email address.',
			'exists'   => 'That username or email is already registered.',
			'match'    => 'The passwords do not match.',
			'failed'   => 'The account could not be created. Try again.',
			'nonce'    => 'The form expired. Try again.',
		);

		ob_start();
		?>
		<div class="cc-form">
			<h1>Create an account</h1>
			<p>Join Crucial Crucian with a username and password.</p>
			<?php if ( isset( $messages[ $error ] ) ) : ?>
				<p class="cc-form-error"><?php echo esc_html( $messages[ $error ] ); ?></p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( get_permalink() ); ?>">
				<?php wp_nonce_field( 'cc_account_register', 'cc_register_nonce' ); ?>
				<label>Name <input type="text" name="cc_name" required autocomplete="name" /></label>
				<label>Username <input type="text" name="cc_username" required autocomplete="username" /></label>
				<label>Email <input type="email" name="cc_email" required autocomplete="email" /></label>
				<label>Password <input type="password" name="cc_password" required autocomplete="new-password" /></label>
				<label>Confirm password <input type="password" name="cc_password_confirm" required autocomplete="new-password" /></label>
				<button type="submit" name="cc_register_submit" value="1">Create account</button>
			</form>
			<p><a href="<?php echo esc_url( wp_login_url() ); ?>">Log in</a></p>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Create the account and send the visitor to the login page.
	 */
	private static function handle_register() {
		$redirect = wp_get_referer() ? wp_get_referer() : home_url( '/register-2/' );
		if ( ! isset( $_POST['cc_register_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cc_register_nonce'] ) ), 'cc_account_register' ) ) {
			wp_safe_redirect( add_query_arg( 'cc_reg', 'nonce', $redirect ) );
			exit;
		}

		$name     = isset( $_POST['cc_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cc_name'] ) ) : '';
		$username = isset( $_POST['cc_username'] ) ? sanitize_user( wp_unslash( $_POST['cc_username'] ), true ) : '';
		$email    = isset( $_POST['cc_email'] ) ? sanitize_email( wp_unslash( $_POST['cc_email'] ) ) : '';
		$password = isset( $_POST['cc_password'] ) ? (string) wp_unslash( $_POST['cc_password'] ) : '';
		$confirm  = isset( $_POST['cc_password_confirm'] ) ? (string) wp_unslash( $_POST['cc_password_confirm'] ) : '';

		if ( '' === $name || '' === $username || '' === $email || '' === $password ) {
			wp_safe_redirect( add_query_arg( 'cc_reg', 'missing', $redirect ) );
			exit;
		}
		if ( ! is_email( $email ) ) {
			wp_safe_redirect( add_query_arg( 'cc_reg', 'email', $redirect ) );
			exit;
		}
		if ( $password !== $confirm ) {
			wp_safe_redirect( add_query_arg( 'cc_reg', 'match', $redirect ) );
			exit;
		}
		if ( username_exists( $username ) || email_exists( $email ) ) {
			wp_safe_redirect( add_query_arg( 'cc_reg', 'exists', $redirect ) );
			exit;
		}

		$user_id = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_email'   => $email,
				'user_pass'    => $password,
				'display_name' => $name,
				'first_name'   => $name,
				'role'         => get_option( 'default_role', 'subscriber' ),
			)
		);
		if ( is_wp_error( $user_id ) ) {
			wp_safe_redirect( add_query_arg( 'cc_reg', 'failed', $redirect ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'registered', '1', wp_login_url() ) );
		exit;
	}

	/**
	 * @return string
	 */
	public static function contact_form() {
		$state = isset( $_GET['cc_contact'] ) ? sanitize_key( wp_unslash( $_GET['cc_contact'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		ob_start();
		?>
		<div class="cc-form">
			<h1>Contact</h1>
			<p>Send a message and we will reply by email.</p>
			<?php if ( 'sent' === $state ) : ?>
				<p class="cc-form-ok">Your message was sent.</p>
			<?php elseif ( 'error' === $state ) : ?>
				<p class="cc-form-error">The message could not be sent. Check the fields and try again.</p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( get_permalink() ); ?>">
				<?php wp_nonce_field( 'cc_contact_form', 'cc_contact_nonce' ); ?>
				<label>Name <input type="text" name="cc_contact_name" required autocomplete="name" /></label>
				<label>Email <input type="email" name="cc_contact_email" required autocomplete="email" /></label>
				<label>Message <textarea name="cc_contact_message" rows="6" required></textarea></label>
				<label class="cc-form-hp" aria-hidden="true">Company <input type="text" name="cc_contact_company" tabindex="-1" autocomplete="off" /></label>
				<button type="submit" name="cc_contact_submit" value="1">Send message</button>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Email the contact message to the site address.
	 */
	private static function handle_contact() {
		$redirect = wp_get_referer() ? wp_get_referer() : home_url( '/contact/' );
		$company  = isset( $_POST['cc_contact_company'] ) ? trim( (string) wp_unslash( $_POST['cc_contact_company'] ) ) : '';
		if ( '' !== $company ) {
			wp_safe_redirect( add_query_arg( 'cc_contact', 'sent', $redirect ) );
			exit;
		}
		if ( ! isset( $_POST['cc_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cc_contact_nonce'] ) ), 'cc_contact_form' ) ) {
			wp_safe_redirect( add_query_arg( 'cc_contact', 'error', $redirect ) );
			exit;
		}

		$name    = isset( $_POST['cc_contact_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cc_contact_name'] ) ) : '';
		$email   = isset( $_POST['cc_contact_email'] ) ? sanitize_email( wp_unslash( $_POST['cc_contact_email'] ) ) : '';
		$message = isset( $_POST['cc_contact_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cc_contact_message'] ) ) : '';
		if ( '' === $name || ! is_email( $email ) || '' === $message ) {
			wp_safe_redirect( add_query_arg( 'cc_contact', 'error', $redirect ) );
			exit;
		}

		$sent = wp_mail(
			'hi@crucialcrucian.com',
			'Contact form: ' . $name,
			"Name: {$name}\nEmail: {$email}\n\n{$message}",
			array( 'Reply-To: ' . $email )
		);
		if ( ! $sent ) {
			$stored   = get_option( 'cc_contact_messages', array() );
			$stored   = is_array( $stored ) ? $stored : array();
			$stored[] = array(
				'time'    => time(),
				'name'    => $name,
				'email'   => $email,
				'message' => $message,
			);
			update_option( 'cc_contact_messages', array_slice( $stored, -50 ), false );
			$sent = true;
		}
		wp_safe_redirect( add_query_arg( 'cc_contact', $sent ? 'sent' : 'error', $redirect ) );
		exit;
	}
}
