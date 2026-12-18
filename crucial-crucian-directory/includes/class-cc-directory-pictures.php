<?php
/**
 * Show picture scrollers and grids only when a post has a real image.
 *
 * @package Crucial_Crucian_Directory
 */

defined( 'ABSPATH' ) || exit;

/**
 * Picture requirements for listing cards, homepage rows, and blog grids.
 */
class CC_Directory_Pictures {

	const OPTION_REPAIRED = 'cc_directory_pictures_repaired_v1';

	/**
	 * Hook picture filters and a one-time repair of orphaned featured images.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_repair' ), 15 );
		add_action( 'pre_get_posts', array( __CLASS__, 'prepare_home_query' ) );
		add_filter( 'posts_results', array( __CLASS__, 'filter_home_posts' ), 10, 2 );
		add_action( 'pre_get_posts', array( __CLASS__, 'require_blog_thumbnail' ) );
		add_filter( 'wb_listora_search_where_clauses', array( __CLASS__, 'require_search_picture' ), 10, 2 );
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'cc-directory repair-pictures', array( __CLASS__, 'cli_repair' ) );
		}
	}

	/**
	 * Whether a post has a featured image WordPress can actually render.
	 *
	 * A thumbnail id whose attachment row is missing still counts as no picture:
	 * the card would render a broken image.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function has_picture( $post_id ) {
		$post_id = (int) $post_id;
		if ( ! $post_id ) {
			return false;
		}
		$thumb_id = (int) get_post_thumbnail_id( $post_id );
		if ( ! $thumb_id ) {
			return false;
		}
		$url = wp_get_attachment_image_url( $thumb_id, 'medium_large' );
		if ( ! $url ) {
			$url = wp_get_attachment_image_url( $thumb_id, 'medium' );
		}
		if ( ! $url ) {
			$url = wp_get_attachment_url( $thumb_id );
		}
		return is_string( $url ) && '' !== $url;
	}

	/**
	 * Keep only posts that have a picture, preserving order.
	 *
	 * @param array<int, mixed> $ids Post IDs or posts.
	 * @param int               $limit Maximum rows to keep. 0 keeps all.
	 * @return array<int, int>
	 */
	public static function filter_ids( $ids, $limit = 0 ) {
		$kept = array();
		foreach ( $ids as $id ) {
			$post_id = is_object( $id ) ? (int) $id->ID : (int) $id;
			if ( ! self::has_picture( $post_id ) ) {
				continue;
			}
			$kept[] = $post_id;
			if ( $limit > 0 && count( $kept ) >= $limit ) {
				break;
			}
		}
		return $kept;
	}

	/**
	 * Homepage category rows ask for a short page. Pull a deeper set so
	 * filtering out imageless listings can still fill the scroller.
	 *
	 * @param WP_Query $query Query.
	 * @return void
	 */
	public static function prepare_home_query( $query ) {
		if ( ! self::is_home_listing_query( $query ) ) {
			return;
		}
		$query->set( 'cc_directory_picture_cards', 1 );
		$per_page = (int) $query->get( 'posts_per_page' );
		if ( $per_page > 0 && $per_page < 60 ) {
			$query->set( 'posts_per_page', 60 );
		}
	}

	/**
	 * Drop homepage scroller results that have no picture.
	 *
	 * @param array<int, mixed> $posts Query results.
	 * @param WP_Query          $query Query.
	 * @return array<int, mixed>
	 */
	public static function filter_home_posts( $posts, $query ) {
		if ( ! $query instanceof WP_Query || ! $query->get( 'cc_directory_picture_cards' ) ) {
			return $posts;
		}
		$kept = array();
		foreach ( $posts as $post ) {
			$id = is_object( $post ) ? (int) $post->ID : (int) $post;
			if ( ! self::has_picture( $id ) ) {
				continue;
			}
			$kept[] = $post;
			if ( count( $kept ) >= 12 ) {
				break;
			}
		}
		return $kept;
	}

	/**
	 * Blog indexes are picture grids. Skip posts with no featured image.
	 *
	 * @param WP_Query $query Query.
	 * @return void
	 */
	public static function require_blog_thumbnail( $query ) {
		if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) || ! $query->is_main_query() ) {
			return;
		}
		if ( ! ( $query->is_home() || $query->is_category() || $query->is_tag() ) ) {
			return;
		}
		$post_type = $query->get( 'post_type' );
		if ( $post_type && 'post' !== $post_type && ! ( is_array( $post_type ) && array( 'post' ) === $post_type ) ) {
			return;
		}
		$meta   = $query->get( 'meta_query' );
		$meta   = is_array( $meta ) ? $meta : array();
		$meta[] = array(
			'key'     => '_thumbnail_id',
			'compare' => 'EXISTS',
		);
		$query->set( 'meta_query', $meta );
	}

	/**
	 * Directory grids, featured carousels, and the map beside them share
	 * Listora search. Require a real image attachment so counts, pages, and
	 * pins stay aligned with the cards.
	 *
	 * @param string[]             $where SQL fragments.
	 * @param array<string, mixed> $args  Parsed search args.
	 * @return string[]
	 */
	public static function require_search_picture( $where, $args ) {
		unset( $args );
		if ( is_admin() ) {
			return $where;
		}
		global $wpdb;
		$where[] = "EXISTS ( SELECT 1 FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} att ON att.ID = CAST(pm.meta_value AS UNSIGNED) WHERE pm.post_id = s.listing_id AND pm.meta_key = '_thumbnail_id' AND att.post_type = 'attachment' AND att.post_mime_type LIKE 'image/%' )";
		return $where;
	}

	/**
	 * Homepage listing scroller query from the child theme.
	 *
	 * @param WP_Query $query Query.
	 * @return bool
	 */
	private static function is_home_listing_query( $query ) {
		if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) || ! $query instanceof WP_Query ) {
			return false;
		}
		if ( ! is_front_page() ) {
			return false;
		}
		if ( 'listora_listing' !== $query->get( 'post_type' ) || 'ids' !== $query->get( 'fields' ) ) {
			return false;
		}
		$tax = $query->get( 'tax_query' );
		return ! empty( $tax );
	}

	/**
	 * Recreate attachment posts for featured images whose files survived.
	 *
	 * @return int Number of attachments restored.
	 */
	public static function repair() {
		global $wpdb;

		$old_ids  = $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id'" );
		$repaired = 0;
		foreach ( (array) $old_ids as $old_raw ) {
			$old = (int) $old_raw;
			if ( ! $old ) {
				continue;
			}
			$existing = get_post( $old );
			if ( $existing && 'attachment' === $existing->post_type ) {
				continue;
			}
			$file = get_attached_file( $old );
			if ( ! $file || ! file_exists( $file ) ) {
				continue;
			}
			$filetype = wp_check_filetype( basename( $file ) );
			if ( empty( $filetype['type'] ) || 0 !== strpos( (string) $filetype['type'], 'image/' ) ) {
				continue;
			}
			$title         = preg_replace( '/\.[^.]+$/', '', basename( $file ) );
			$attachment_id = wp_insert_attachment(
				array(
					'post_mime_type' => $filetype['type'],
					'post_title'     => sanitize_text_field( (string) $title ),
					'post_status'    => 'inherit',
				),
				$file
			);
			if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
				continue;
			}
			$meta = get_post_meta( $old, '_wp_attachment_metadata', true );
			if ( is_array( $meta ) ) {
				wp_update_attachment_metadata( (int) $attachment_id, $meta );
			}
			$alt = get_post_meta( $old, '_wp_attachment_image_alt', true );
			if ( is_string( $alt ) && '' !== $alt ) {
				update_post_meta( (int) $attachment_id, '_wp_attachment_image_alt', $alt );
			}
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE meta_key = '_thumbnail_id' AND meta_value = %s",
					(string) $attachment_id,
					(string) $old
				)
			);
			++$repaired;
		}
		return $repaired;
	}

	/**
	 * Repair once. A crashed run stored as "running" is retried.
	 *
	 * @return void
	 */
	public static function maybe_repair() {
		$state = get_option( self::OPTION_REPAIRED );
		if ( 'done' === $state ) {
			return;
		}
		update_option( self::OPTION_REPAIRED, 'running', false );
		self::repair();
		update_option( self::OPTION_REPAIRED, 'done', false );
	}

	/**
	 * WP-CLI handler.
	 *
	 * @return void
	 */
	public static function cli_repair() {
		$count = self::repair();
		update_option( self::OPTION_REPAIRED, 'done', false );
		\WP_CLI::success( 'Restored ' . (int) $count . ' featured images.' );
	}
}

/**
 * Whether a post has a featured image the cards can render.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function cc_directory_has_picture( $post_id ) {
	return CC_Directory_Pictures::has_picture( $post_id );
}
