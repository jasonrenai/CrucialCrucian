<?php
/**
 * Minimal WordPress stubs for plugin unit tests.
 *
 * @package Verify_Listing_Phone_Number
 */

define( 'ABSPATH', sys_get_temp_dir() . '/vlpn-wp/' );
define( 'VLPN_VERSION', '1.0.3' );
define( 'VLPN_FILE', dirname( __DIR__ ) . '/verify-listing-phone-number.php' );
define( 'VLPN_DIR', dirname( __DIR__ ) . '/' );
define( 'VLPN_URL', 'https://example.test/wp-content/plugins/verify-listing-phone-number/' );
define( 'VLPN_OPTION', 'vlpn_settings' );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'ARRAY_A', 'ARRAY_A' );

$GLOBALS['vlpn_test_user']     = 7;
$GLOBALS['vlpn_test_logged_in'] = true;
$GLOBALS['vlpn_test_admin']    = false;
$GLOBALS['vlpn_post_meta']     = array();
$GLOBALS['vlpn_options']       = array();
$GLOBALS['vlpn_claim_proofs']  = array();

class WP_Error {
	public $code;
	public $message;
	public $data;
	public function __construct( $code = '', $message = '', $data = null ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}
	public function get_error_message() {
		return $this->message;
	}
	public function get_error_code() {
		return $this->code;
	}
}

class VLPN_Test_Request {
	public $params  = array();
	public $route   = '';
	public $method  = 'POST';
	public $headers = array();
	public function __construct( $params = array(), $route = '', $method = 'POST' ) {
		$this->params = $params;
		$this->route  = $route;
		$this->method = $method;
	}
	public function get_param( $key ) {
		return array_key_exists( $key, $this->params ) ? $this->params[ $key ] : null;
	}
	public function get_route() {
		return $this->route;
	}
	public function get_method() {
		return $this->method;
	}
	public function get_header( $key ) {
		$key = strtolower( $key );
		return isset( $this->headers[ $key ] ) ? $this->headers[ $key ] : '';
	}
}

function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}
function __( $text ) {
	return $text;
}
function esc_html__( $text ) {
	return $text;
}
function sanitize_key( $key ) {
	return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', (string) $key ) );
}
function sanitize_title( $title ) {
	return strtolower( trim( preg_replace( '/[^a-z0-9\-]+/', '-', (string) $title ), '-' ) );
}
function sanitize_text_field( $text ) {
	return trim( (string) $text );
}
function absint( $value ) {
	return abs( (int) $value );
}
function wp_parse_args( $args, $defaults ) {
	return array_merge( $defaults, is_array( $args ) ? $args : array() );
}
function wp_json_encode( $data ) {
	return json_encode( $data );
}
function wp_salt() {
	return 'vlpn-test-salt';
}
function get_option( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['vlpn_options'] ) ? $GLOBALS['vlpn_options'][ $key ] : $default;
}
function update_option( $key, $value ) {
	$GLOBALS['vlpn_options'][ $key ] = $value;
	return true;
}
function get_current_user_id() {
	return (int) $GLOBALS['vlpn_test_user'];
}
function is_user_logged_in() {
	return ! empty( $GLOBALS['vlpn_test_logged_in'] );
}
function current_user_can( $cap ) {
	if ( ! empty( $GLOBALS['vlpn_test_admin'] ) ) {
		return true;
	}
	return false;
}
function is_admin() {
	return false;
}
function wp_doing_ajax() {
	return false;
}
function get_post_meta( $post_id, $key, $single = false ) {
	$post_id = (int) $post_id;
	if ( ! isset( $GLOBALS['vlpn_post_meta'][ $post_id ][ $key ] ) ) {
		return $single ? '' : array();
	}
	return $GLOBALS['vlpn_post_meta'][ $post_id ][ $key ];
}
function update_post_meta( $post_id, $key, $value ) {
	$GLOBALS['vlpn_post_meta'][ (int) $post_id ][ $key ] = $value;
	return true;
}
function get_the_terms() {
	return false;
}
function rest_url( $path ) {
	return 'https://example.test/wp-json/' . ltrim( $path, '/' );
}
function wp_remote_get() {
	return new WP_Error( 'no_http', 'no http' );
}
function wp_remote_retrieve_body( $response ) {
	return isset( $response['body'] ) ? $response['body'] : '';
}
function wp_remote_retrieve_response_code( $response ) {
	return isset( $response['response']['code'] ) ? $response['response']['code'] : 0;
}
function wp_remote_post( $url, $args = array() ) {
	return VLPN_HTTP::post( $url, $args );
}
function home_url( $path = '/' ) {
	return 'https://example.test' . $path;
}
function rest_ensure_response( $data ) {
	return $data;
}
function current_time() {
	return gmdate( 'Y-m-d H:i:s' );
}
function add_action() {}
function add_filter() {}
function post_type_exists() {
	return true;
}

require_once VLPN_DIR . 'includes/class-vlpn-http.php';
require_once VLPN_DIR . 'includes/class-vlpn-settings.php';
require_once VLPN_DIR . 'includes/class-vlpn-phone.php';
require_once VLPN_DIR . 'includes/class-vlpn-store.php';
require_once VLPN_DIR . 'includes/class-vlpn-otp.php';
require_once VLPN_DIR . 'includes/sms/interface-vlpn-sms-provider.php';
require_once VLPN_DIR . 'includes/sms/class-vlpn-sms-twilio.php';
require_once VLPN_DIR . 'includes/sms/class-vlpn-sms-brevo.php';
require_once VLPN_DIR . 'includes/class-vlpn-sms.php';
require_once VLPN_DIR . 'includes/class-vlpn-listora.php';

VLPN_Store::$memory = true;

class VLPN_Fake_SMS implements VLPN_SMS_Provider {
	public $sent = array();
	public function slug() {
		return 'fake';
	}
	public function is_ready() {
		return true;
	}
	public function send( $e164, $body ) {
		$this->sent[] = array( $e164, $body );
		return true;
	}
}

function vlpn_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new Exception( $message );
	}
}

function vlpn_reset() {
	VLPN_Store::reset();
	VLPN_Store::$memory          = true;
	VLPN_Settings::$override     = VLPN_Settings::defaults();
	VLPN_HTTP::$dispatcher       = null;
	VLPN_SMS::$provider          = new VLPN_Fake_SMS();
	VLPN_Listora::$type_fields   = array(
		'restaurant' => true,
		'business'   => true,
		'beach'      => false,
	);
	$GLOBALS['vlpn_test_user']      = 7;
	$GLOBALS['vlpn_test_logged_in'] = true;
	$GLOBALS['vlpn_test_admin']     = false;
	$GLOBALS['vlpn_post_meta']      = array();
	$GLOBALS['vlpn_claim_proofs']   = array();
}
