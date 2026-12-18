<?php
/**
 * Transient-backed store with an in-memory fallback for tests.
 *
 * @package Verify_Listing_Phone_Number
 */

defined( 'ABSPATH' ) || exit;

/**
 * Key/value store with expiry.
 */
class VLPN_Store {

	/**
	 * Use memory instead of WordPress transients.
	 *
	 * @var bool
	 */
	public static $memory = false;

	/**
	 * In-memory rows.
	 *
	 * @var array
	 */
	private static $rows = array();

	/**
	 * Clock override for tests.
	 *
	 * @var int|null
	 */
	public static $now = null;

	/**
	 * Current unix time.
	 *
	 * @return int
	 */
	public static function now() {
		return null !== self::$now ? (int) self::$now : time();
	}

	/**
	 * Reset memory state.
	 *
	 * @return void
	 */
	public static function reset() {
		self::$rows = array();
		self::$now  = null;
	}

	/**
	 * Read a value.
	 *
	 * @param string $key Key.
	 * @return mixed|null
	 */
	public static function get( $key ) {
		if ( self::$memory ) {
			if ( ! isset( self::$rows[ $key ] ) ) {
				return null;
			}
			$row = self::$rows[ $key ];
			if ( $row['expires'] > 0 && $row['expires'] < self::now() ) {
				unset( self::$rows[ $key ] );
				return null;
			}
			return $row['value'];
		}

		$value = get_transient( $key );
		return false === $value ? null : $value;
	}

	/**
	 * Write a value.
	 *
	 * @param string $key     Key.
	 * @param mixed  $value   Value.
	 * @param int    $ttl     Seconds until expiry.
	 * @return void
	 */
	public static function set( $key, $value, $ttl ) {
		$ttl = max( 1, (int) $ttl );
		if ( self::$memory ) {
			self::$rows[ $key ] = array(
				'value'   => $value,
				'expires' => self::now() + $ttl,
			);
			return;
		}
		set_transient( $key, $value, $ttl );
	}

	/**
	 * Delete a value.
	 *
	 * @param string $key Key.
	 * @return void
	 */
	public static function delete( $key ) {
		if ( self::$memory ) {
			unset( self::$rows[ $key ] );
			return;
		}
		delete_transient( $key );
	}
}
