<?php
/**
 * Keep listing and place announcements out of the social activity feed.
 *
 * @package Crucial_Crucian_Home
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stops BuddyNext and BuddyPress from recording or showing business-added updates.
 */
class CC_Listing_Activity {

	/**
	 * Register feed and activity filters.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'buddynext_post_before_save', array( __CLASS__, 'reject_listing_card' ), 5, 3 );
		add_filter( 'buddynext_feed_items', array( __CLASS__, 'drop_feed_items' ), 20, 1 );
		add_filter( 'buddynext_explore_deck_posts', array( __CLASS__, 'drop_explore_posts' ), 20, 1 );
		add_filter( 'buddynext_explore_excluded_post_types', array( __CLASS__, 'exclude_listing_type' ) );
		add_filter( 'bp_activity_before_save', array( __CLASS__, 'skip_directory_activity' ), 5, 1 );
		add_filter( 'bp_activity_get_where_conditions', array( __CLASS__, 'hide_directory_activity_sql' ), 20, 1 );
	}

	/**
	 * Whether a BuddyNext card announces that a listing or place was added.
	 *
	 * @param array<string, mixed>|object $item Feed item or post row.
	 * @return bool
	 */
	public static function is_listing_added_card( $item ) {
		$row = self::item_array( $item );
		if ( ! $row ) {
			return false;
		}

		$type    = isset( $row['type'] ) ? (string) $row['type'] : '';
		$content = isset( $row['content'] ) ? (string) $row['content'] : '';
		$meta    = self::link_meta( $row );

		if ( 'listing' === $type && self::content_announces_listing( $content ) ) {
			return true;
		}

		if ( 'listing' === $type && ! empty( $meta['listing_id'] ) && empty( $meta['review_id'] ) ) {
			return true;
		}

		return self::content_announces_listing( $content );
	}

	/**
	 * Whether stored activity text is a business, listing, or place announcement.
	 *
	 * @param string $content Activity text.
	 * @return bool
	 */
	public static function content_announces_listing( $content ) {
		$text = strtolower( html_entity_decode( wp_strip_all_tags( (string) $content ), ENT_QUOTES, 'UTF-8' ) );
		$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
		if ( '' === $text ) {
			return false;
		}

		$needles = array(
			'added a new listing',
			'added a listing',
			'published a listing',
			'created a listing',
			'added a new business',
			'added a business',
			'added a new place',
			'added a place',
		);
		foreach ( $needles as $needle ) {
			if ( false !== strpos( $text, $needle ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * BuddyPress activity types that announce a listing or place.
	 *
	 * @return string[]
	 */
	public static function directory_activity_types() {
		return array( 'listing_published', 'new_location_post' );
	}

	/**
	 * Reject a new BuddyNext listing-added card.
	 *
	 * @param mixed    $data    Post data or error.
	 * @param int      $user_id Author.
	 * @param int|null $post_id Existing post, if any.
	 * @return mixed
	 */
	public static function reject_listing_card( $data, $user_id, $post_id ) {
		unset( $user_id, $post_id );
		if ( is_wp_error( $data ) || ! is_array( $data ) ) {
			return $data;
		}
		if ( self::is_listing_added_card( $data ) ) {
			return new WP_Error( 'cc_listing_activity_blocked', 'Listing announcements are not posted to the activity feed.' );
		}
		return $data;
	}

	/**
	 * Drop listing-added cards from a hydrated feed.
	 *
	 * @param mixed $items Feed items.
	 * @return array<int, mixed>
	 */
	public static function drop_feed_items( $items ) {
		if ( ! is_array( $items ) ) {
			return array();
		}
		$kept = array();
		foreach ( $items as $item ) {
			if ( self::is_listing_added_card( $item ) ) {
				continue;
			}
			$kept[] = $item;
		}
		return $kept;
	}

	/**
	 * Drop listing-added cards from an Explore deck page.
	 *
	 * @param mixed $posts Explore post rows keyed by position.
	 * @return array<int, mixed>
	 */
	public static function drop_explore_posts( $posts ) {
		if ( ! is_array( $posts ) ) {
			return array();
		}
		foreach ( $posts as $index => $post ) {
			if ( self::is_listing_added_card( $post ) ) {
				unset( $posts[ $index ] );
			}
		}
		return $posts;
	}

	/**
	 * Leave listing cards off the public Explore deck.
	 *
	 * Review cards use another type path only when they carry a review id.
	 * Current listing cards on this site are all "added a new listing".
	 *
	 * @param mixed $types Excluded post types.
	 * @return string[]
	 */
	public static function exclude_listing_type( $types ) {
		$types   = is_array( $types ) ? $types : array();
		$types[] = 'listing';
		return array_values( array_unique( array_map( 'strval', $types ) ) );
	}

	/**
	 * Do not save BuddyPress listing or place announcements.
	 *
	 * @param mixed $activity Activity object.
	 * @return mixed
	 */
	public static function skip_directory_activity( $activity ) {
		if ( ! is_object( $activity ) || empty( $activity->type ) ) {
			return $activity;
		}
		if ( in_array( (string) $activity->type, self::directory_activity_types(), true ) ) {
			$activity->type = '';
		}
		return $activity;
	}

	/**
	 * Hide leftover BuddyPress listing and place announcements.
	 *
	 * @param mixed $where WHERE fragments.
	 * @return mixed
	 */
	public static function hide_directory_activity_sql( $where ) {
		if ( ! is_array( $where ) ) {
			return $where;
		}
		global $wpdb;
		$types = self::directory_activity_types();
		$in    = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		$where['cc_hide_directory_activity'] = $wpdb->prepare( "a.type NOT IN ({$in})", $types ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		return $where;
	}

	/**
	 * Normalize a feed item to an array.
	 *
	 * @param mixed $item Feed item.
	 * @return array<string, mixed>
	 */
	private static function item_array( $item ) {
		if ( is_array( $item ) ) {
			if ( isset( $item['post'] ) && is_array( $item['post'] ) ) {
				return $item['post'];
			}
			return $item;
		}
		if ( is_object( $item ) ) {
			return get_object_vars( $item );
		}
		return array();
	}

	/**
	 * Link metadata from a feed row.
	 *
	 * @param array<string, mixed> $row Feed row.
	 * @return array<string, mixed>
	 */
	private static function link_meta( $row ) {
		$meta = array();
		if ( isset( $row['link_meta'] ) ) {
			$meta = $row['link_meta'];
		} elseif ( isset( $row['link_preview'] ) ) {
			$meta = $row['link_preview'];
		}
		if ( is_string( $meta ) ) {
			$decoded = json_decode( $meta, true );
			$meta    = is_array( $decoded ) ? $decoded : array();
		}
		return is_array( $meta ) ? $meta : array();
	}
}
