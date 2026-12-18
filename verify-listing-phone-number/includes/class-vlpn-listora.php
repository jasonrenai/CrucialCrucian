<?php
/**
 * Listora frontend submit and claim gates.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

/**
 * Listora integration.
 */
class VLPN_Listora {

	/**
	 * Listing type field cache for tests.
	 *
	 * @var array
	 */
	public static $type_fields = array();

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'rest_request_before_callbacks', array( __CLASS__, 'gate_rest' ), 10, 3 );
		add_filter( 'wb_listora_before_create_listing', array( __CLASS__, 'gate_create' ), 10, 3 );
		add_filter( 'wb_listora_before_update_listing', array( __CLASS__, 'gate_update' ), 10, 3 );
		add_filter( 'wb_listora_before_submit_claim', array( __CLASS__, 'gate_claim' ), 10, 3 );
		add_action( 'wb_listora_after_create_listing', array( __CLASS__, 'mark_listing_verified' ), 10, 2 );
		add_action( 'wb_listora_after_update_listing', array( __CLASS__, 'mark_listing_verified' ), 10, 2 );
		add_action( 'wb_listora_after_submit_claim', array( __CLASS__, 'mark_claim_verified' ), 10, 3 );
		add_filter( 'wb_listora_rest_prepare_claim', array( __CLASS__, 'prepare_claim' ), 10, 3 );
	}

	/**
	 * Whether Listora is active.
	 *
	 * @return bool
	 */
	public static function is_listora_active() {
		return defined( 'WB_LISTORA_VERSION' ) || class_exists( 'WB_Listora' ) || post_type_exists( 'listora_listing' );
	}

	/**
	 * Create the claim proof table.
	 *
	 * @return void
	 */
	public static function install_claim_table() {
		global $wpdb;
		if ( ! isset( $wpdb ) ) {
			return;
		}
		$table   = self::claim_table();
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			claim_id bigint(20) unsigned NOT NULL,
			listing_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			phone varchar(20) NOT NULL,
			verified_at datetime NOT NULL,
			PRIMARY KEY  (claim_id)
		) {$charset};";
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Claim proof table name.
	 *
	 * @return string
	 */
	public static function claim_table() {
		global $wpdb;
		return $wpdb->prefix . 'vlpn_claim_proofs';
	}

	/**
	 * REST gate with a real error message.
	 *
	 * @param mixed           $response Response.
	 * @param array           $handler  Handler.
	 * @param WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public static function gate_rest( $response, $handler, $request ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$route = (string) $request->get_route();
		if ( preg_match( '#^/listora/v1/submit$#', $route ) && 'POST' === $request->get_method() ) {
			$check = self::verify_submit_request( $request, 0 );
			return is_wp_error( $check ) ? $check : $response;
		}
		if ( preg_match( '#^/listora/v1/submit/(?P<id>[\d]+)$#', $route, $matches ) && in_array( $request->get_method(), array( 'POST', 'PUT', 'PATCH' ), true ) ) {
			$check = self::verify_submit_request( $request, (int) $matches['id'] );
			return is_wp_error( $check ) ? $check : $response;
		}
		if ( preg_match( '#^/listora/v1/claims$#', $route ) && 'POST' === $request->get_method() ) {
			$check = self::verify_claim_request( $request );
			return is_wp_error( $check ) ? $check : $response;
		}
		return $response;
	}

	/**
	 * Create-listing filter. Returning false blocks the write.
	 *
	 * @param bool            $allowed Allowed.
	 * @param mixed           $title   Title.
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public static function gate_create( $allowed, $title, $request ) {
		if ( ! $allowed ) {
			return $allowed;
		}
		$check = self::verify_submit_request( $request, 0 );
		return is_wp_error( $check ) ? false : $allowed;
	}

	/**
	 * Update-listing filter.
	 *
	 * @param bool            $allowed Allowed.
	 * @param int             $post_id Post ID.
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public static function gate_update( $allowed, $post_id, $request ) {
		if ( ! $allowed ) {
			return $allowed;
		}
		$check = self::verify_submit_request( $request, (int) $post_id );
		return is_wp_error( $check ) ? false : $allowed;
	}

	/**
	 * Claim filter.
	 *
	 * @param bool            $allowed    Allowed.
	 * @param int             $listing_id Listing ID.
	 * @param WP_REST_Request $request    Request.
	 * @return bool
	 */
	public static function gate_claim( $allowed, $listing_id, $request ) {
		if ( ! $allowed ) {
			return $allowed;
		}
		$check = self::verify_claim_request( $request );
		return is_wp_error( $check ) ? false : $allowed;
	}

	/**
	 * Whether this request should be gated.
	 *
	 * @return bool
	 */
	public static function is_frontend_request() {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return false;
		}
		if ( is_admin() && ! wp_doing_ajax() ) {
			return false;
		}
		if ( ! is_user_logged_in() ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) || current_user_can( 'manage_listora_settings' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Verify a listing submit or edit request.
	 *
	 * @param WP_REST_Request $request    Request.
	 * @param int             $listing_id Existing listing ID.
	 * @return true|WP_Error
	 */
	public static function verify_submit_request( $request, $listing_id = 0 ) {
		if ( ! self::is_frontend_request() ) {
			return true;
		}

		$type = self::request_listing_type( $request, $listing_id );
		if ( $type && ! self::type_has_phone_field( $type ) ) {
			return true;
		}

		$phone = self::request_phone( $request );
		if ( $listing_id > 0 ) {
			$current = (string) get_post_meta( $listing_id, '_listora_phone', true );
			if ( '' === $phone ) {
				$phone = $current;
			}
			$current_e164 = VLPN_Phone::normalize( $current );
			$new_e164     = VLPN_Phone::normalize( $phone );
			$already      = (string) get_post_meta( $listing_id, '_cc_phone_verified', true );
			if ( $new_e164 && $new_e164 === $current_e164 && '1' === $already ) {
				return true;
			}
		}

		$e164 = VLPN_Phone::require_allowed( $phone );
		if ( is_wp_error( $e164 ) ) {
			return $e164;
		}

		$token = self::request_token( $request );
		return VLPN_OTP::consume_token( $token, get_current_user_id(), $e164, 'submit', $listing_id );
	}

	/**
	 * Verify a claim request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public static function verify_claim_request( $request ) {
		if ( ! self::is_frontend_request() ) {
			return true;
		}
		$listing_id = absint( $request->get_param( 'listing_id' ) );
		$posted     = (string) $request->get_param( 'phone' );
		$phone      = self::claim_phone( $listing_id, $posted );
		if ( is_wp_error( $phone ) ) {
			return $phone;
		}
		$e164  = VLPN_Phone::require_allowed( $phone );
		if ( is_wp_error( $e164 ) ) {
			return $e164;
		}
		$token = self::request_token( $request );
		return VLPN_OTP::consume_token( $token, get_current_user_id(), $e164, 'claim', $listing_id );
	}

	/**
	 * Phone that a claim must verify. Listing phone wins when present.
	 *
	 * @param int    $listing_id Listing ID.
	 * @param string $posted     Phone posted by the browser.
	 * @return string|WP_Error
	 */
	public static function claim_phone( $listing_id, $posted = '' ) {
		$listing_id = (int) $listing_id;
		if ( $listing_id < 1 ) {
			return new WP_Error( 'vlpn_listing_required', __( 'Choose a listing to claim.', 'verify-listing-phone-number' ), array( 'status' => 400 ) );
		}
		$listed = (string) get_post_meta( $listing_id, '_listora_phone', true );
		if ( '' !== trim( $listed ) ) {
			return $listed;
		}
		if ( '' === trim( (string) $posted ) ) {
			return new WP_Error( 'vlpn_phone_missing', __( 'Enter a mobile phone number that can receive SMS.', 'verify-listing-phone-number' ), array( 'status' => 400 ) );
		}
		return (string) $posted;
	}

	/**
	 * Save verification proof on a listing.
	 *
	 * @param int             $post_id Post ID.
	 * @param WP_REST_Request $request Request.
	 * @return void
	 */
	public static function mark_listing_verified( $post_id, $request ) {
		if ( ! self::is_frontend_request() ) {
			return;
		}
		$phone = self::request_phone( $request );
		if ( '' === $phone ) {
			$phone = (string) get_post_meta( $post_id, '_listora_phone', true );
		}
		$e164 = VLPN_Phone::normalize( $phone );
		if ( '' === $e164 ) {
			return;
		}
		update_post_meta( $post_id, '_cc_phone_verified', '1' );
		update_post_meta( $post_id, '_cc_phone_verified_at', gmdate( 'c' ) );
		update_post_meta( $post_id, '_cc_phone_verified_e164', $e164 );
	}

	/**
	 * Save verification proof on a claim.
	 *
	 * @param int             $claim_id   Claim ID.
	 * @param int             $listing_id Listing ID.
	 * @param WP_REST_Request $request    Request.
	 * @return void
	 */
	public static function mark_claim_verified( $claim_id, $listing_id, $request ) {
		$phone = self::claim_phone( $listing_id, (string) $request->get_param( 'phone' ) );
		if ( is_wp_error( $phone ) ) {
			return;
		}
		$e164 = VLPN_Phone::normalize( $phone );
		self::save_claim_proof( (int) $claim_id, (int) $listing_id, get_current_user_id(), $e164 );
	}

	/**
	 * Persist claim proof.
	 *
	 * @param int    $claim_id   Claim ID.
	 * @param int    $listing_id Listing ID.
	 * @param int    $user_id    User ID.
	 * @param string $e164       Phone.
	 * @return void
	 */
	public static function save_claim_proof( $claim_id, $listing_id, $user_id, $e164 ) {
		global $wpdb;
		if ( ! isset( $wpdb ) || $claim_id < 1 ) {
			$GLOBALS['vlpn_claim_proofs'][ $claim_id ] = array(
				'listing_id'  => $listing_id,
				'user_id'     => $user_id,
				'phone'       => $e164,
				'verified_at' => gmdate( 'c' ),
			);
			return;
		}
		$wpdb->replace(
			self::claim_table(),
			array(
				'claim_id'    => $claim_id,
				'listing_id'  => $listing_id,
				'user_id'     => $user_id,
				'phone'       => $e164,
				'verified_at' => current_time( 'mysql', true ),
			),
			array( '%d', '%d', '%d', '%s', '%s' )
		);
	}

	/**
	 * Read claim proof.
	 *
	 * @param int $claim_id Claim ID.
	 * @return array|null
	 */
	public static function get_claim_proof( $claim_id ) {
		global $wpdb;
		if ( isset( $GLOBALS['vlpn_claim_proofs'][ $claim_id ] ) ) {
			return $GLOBALS['vlpn_claim_proofs'][ $claim_id ];
		}
		if ( ! isset( $wpdb ) ) {
			return null;
		}
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::claim_table() . ' WHERE claim_id = %d', $claim_id ), ARRAY_A );
		return $row ? $row : null;
	}

	/**
	 * Expose phone verification on claim REST payloads.
	 *
	 * @param array           $data     Claim data.
	 * @param int             $claim_id Claim ID.
	 * @param WP_REST_Request $request  Request.
	 * @return array
	 */
	public static function prepare_claim( $data, $claim_id, $request ) {
		$proof = self::get_claim_proof( (int) $claim_id );
		$data['phone_verified'] = is_array( $proof );
		if ( is_array( $proof ) ) {
			$data['phone_verified_e164'] = $proof['phone'];
			$data['phone_verified_at']   = $proof['verified_at'];
		}
		return $data;
	}

	/**
	 * Phone from a Listora submit request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return string
	 */
	public static function request_phone( $request ) {
		$candidates = array(
			$request->get_param( 'phone' ),
			$request->get_param( '_listora_phone' ),
		);
		$meta = $request->get_param( 'meta' );
		if ( is_array( $meta ) && isset( $meta['phone'] ) ) {
			$candidates[] = $meta['phone'];
		}
		$fields = $request->get_param( 'fields' );
		if ( is_array( $fields ) && isset( $fields['phone'] ) ) {
			$candidates[] = $fields['phone'];
		}
		foreach ( $candidates as $candidate ) {
			if ( is_string( $candidate ) && '' !== trim( $candidate ) ) {
				return $candidate;
			}
		}
		return '';
	}

	/**
	 * Verification token from the request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return string
	 */
	public static function request_token( $request ) {
		$token = (string) $request->get_param( 'cc_phone_verify_token' );
		if ( '' === $token ) {
			$token = (string) $request->get_header( 'X-CC-Phone-Verify-Token' );
		}
		return $token;
	}

	/**
	 * Listing type slug from the request or existing listing.
	 *
	 * @param WP_REST_Request $request    Request.
	 * @param int             $listing_id Listing ID.
	 * @return string
	 */
	public static function request_listing_type( $request, $listing_id = 0 ) {
		$type = (string) $request->get_param( 'listing_type' );
		if ( '' === $type ) {
			$type = (string) $request->get_param( 'type' );
		}
		if ( '' === $type && $listing_id > 0 ) {
			$terms = get_the_terms( $listing_id, 'listora_listing_type' );
			if ( is_array( $terms ) && ! empty( $terms[0]->slug ) ) {
				$type = $terms[0]->slug;
			}
		}
		return sanitize_title( $type );
	}

	/**
	 * Whether a listing type has a phone field.
	 *
	 * @param string $slug Type slug.
	 * @return bool
	 */
	public static function type_has_phone_field( $slug ) {
		$slug = sanitize_title( $slug );
		if ( isset( self::$type_fields[ $slug ] ) ) {
			return (bool) self::$type_fields[ $slug ];
		}
		if ( 'beach' === $slug ) {
			return false;
		}

		$url = rest_url( 'listora/v1/listing-types/' . rawurlencode( $slug ) . '/fields' );
		$response = wp_remote_get( $url, array( 'timeout' => 8 ) );
		if ( is_wp_error( $response ) ) {
			return true;
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || empty( $body['field_groups'] ) ) {
			return false;
		}
		foreach ( $body['field_groups'] as $group ) {
			if ( empty( $group['fields'] ) || ! is_array( $group['fields'] ) ) {
				continue;
			}
			foreach ( $group['fields'] as $field ) {
				if ( isset( $field['key'] ) && 'phone' === $field['key'] ) {
					return true;
				}
				if ( isset( $field['type'] ) && 'phone' === $field['type'] ) {
					return true;
				}
			}
		}
		return false;
	}
}
