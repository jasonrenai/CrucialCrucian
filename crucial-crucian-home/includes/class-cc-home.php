<?php
/**
 * Homepage shortcode and banner layout.
 *
 * @package Crucial_Crucian_Home
 */

defined( 'ABSPATH' ) || exit;

/**
 * Replaces the theme homepage shortcode.
 */
class CC_Home {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'replace_shortcode' ), 99 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 160 );
		add_filter( 'spectra_pro_loop_builder_query_args', array( __CLASS__, 'prefer_pictured_listings' ), 10, 2 );
		add_filter( 'render_block_core/post-featured-image', array( __CLASS__, 'mark_listing_image' ), 10, 2 );
	}

	/**
	 * Homepage listing rows show places with pictures before empty cards.
	 *
	 * @param array<string, mixed> $query_args Query arguments.
	 * @param \WP_Block            $block      Loop Builder block.
	 * @return array<string, mixed>
	 */
	public static function prefer_pictured_listings( $query_args, $block ) {
		$query_id = 0;
		if ( isset( $block->context['spectra-pro/loop-builder/queryId'] ) ) {
			$query_id = (int) $block->context['spectra-pro/loop-builder/queryId'];
		} elseif ( isset( $block->attributes['queryId'] ) ) {
			$query_id = (int) $block->attributes['queryId'];
		}
		if ( $query_id < 96401 || $query_id > 96408 ) {
			return $query_args;
		}

		$term_id = self::listing_term_id( $query_args );
		if ( ! $term_id ) {
			return $query_args;
		}

		$picked = self::pictured_listing_ids( $term_id, 6 );
		if ( ! $picked ) {
			return $query_args;
		}

		$query_args['post__in']       = $picked;
		$query_args['orderby']        = 'post__in';
		$query_args['posts_per_page'] = count( $picked );
		return $query_args;
	}

	/**
	 * Mark logo thumbnails so the card can show the whole mark.
	 *
	 * @param string    $content Block HTML.
	 * @param \WP_Block $block   Featured image block.
	 * @return string
	 */
	public static function mark_listing_image( $content, $block ) {
		if ( '' === trim( (string) $content ) ) {
			return $content;
		}
		$post_id = 0;
		if ( isset( $block->context['postId'] ) ) {
			$post_id = (int) $block->context['postId'];
		}
		if ( ! $post_id ) {
			$post_id = (int) get_the_ID();
		}
		$kind = ( $post_id && 'listora_listing' === get_post_type( $post_id ) ) ? self::listing_image_kind( $post_id ) : 'none';
		if ( 'logo' !== $kind && preg_match( '/src="([^"]+)"/', $content, $src ) && preg_match( '/logo/i', $src[1] ) ) {
			$width = preg_match( '/\bwidth="(\d+)"/', $content, $size ) ? (int) $size[1] : 0;
			$kind  = ( $width >= 700 ) ? 'photo' : 'logo';
		}
		if ( 'logo' !== $kind ) {
			return $content;
		}
		if ( false === strpos( $content, 'cc-card-logo' ) ) {
			$content = preg_replace( '/class="/', 'class="cc-card-logo ', $content, 1 );
		}
		return str_replace( 'object-fit:cover', 'object-fit:contain', $content );
	}

	/**
	 * Photo, logo, or none for a listing thumbnail.
	 *
	 * @param int $post_id Listing ID.
	 * @return string
	 */
	public static function listing_image_kind( $post_id ) {
		$thumb_id = get_post_thumbnail_id( $post_id );
		if ( ! $thumb_id ) {
			return 'none';
		}
		$file = basename( (string) get_attached_file( $thumb_id ) );
		$meta = wp_get_attachment_metadata( $thumb_id );
		$width  = isset( $meta['width'] ) ? (int) $meta['width'] : 0;
		$height = isset( $meta['height'] ) ? (int) $meta['height'] : 0;
		$logo_name = false !== stripos( $file, 'logo' );
		$small     = $width && $height && ( $width < 500 || $height < 500 );
		$extreme   = $width && $height && ( max( $width, $height ) / max( 1, min( $width, $height ) ) > 2.4 );
		if ( ( $logo_name && ( $small || $extreme || ! $width || ! $height ) ) || ( $width && $height && $width < 400 && $height < 400 ) ) {
			return 'logo';
		}
		return 'photo';
	}

	/**
	 * Category term used by a homepage listing loop.
	 *
	 * @param array<string, mixed> $query_args Query arguments.
	 * @return int
	 */
	private static function listing_term_id( $query_args ) {
		$tax_query = isset( $query_args['tax_query'] ) && is_array( $query_args['tax_query'] ) ? $query_args['tax_query'] : array();
		$stack     = array( $tax_query );
		while ( $stack ) {
			$clause = array_pop( $stack );
			if ( ! is_array( $clause ) ) {
				continue;
			}
			if ( isset( $clause['taxonomy'] ) && 'listora_listing_cat' === $clause['taxonomy'] && ! empty( $clause['terms'] ) ) {
				$terms = (array) $clause['terms'];
				return (int) reset( $terms );
			}
			foreach ( $clause as $child ) {
				if ( is_array( $child ) ) {
					$stack[] = $child;
				}
			}
		}
		return 0;
	}

	/**
	 * Newest listings with photos, then logos, then the rest.
	 *
	 * @param int $term_id Category term.
	 * @param int $limit   Card count.
	 * @return array<int, int>
	 */
	private static function pictured_listing_ids( $term_id, $limit ) {
		$base = array(
			'post_type'      => 'listora_listing',
			'post_status'    => 'publish',
			'posts_per_page' => 48,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'tax_query'      => array(
				array(
					'taxonomy' => 'listora_listing_cat',
					'field'    => 'term_id',
					'terms'    => (int) $term_id,
				),
			),
		);
		$with_image = get_posts(
			array_merge(
				$base,
				array(
					'meta_query' => array(
						array(
							'key'     => '_thumbnail_id',
							'compare' => 'EXISTS',
						),
					),
				)
			)
		);
		$photos = array();
		$logos  = array();
		foreach ( $with_image as $listing_id ) {
			if ( 'photo' === self::listing_image_kind( $listing_id ) ) {
				$photos[] = (int) $listing_id;
			} else {
				$logos[] = (int) $listing_id;
			}
		}
		$picked = array_slice( array_merge( $photos, $logos ), 0, $limit );
		if ( count( $picked ) >= $limit ) {
			return $picked;
		}
		$rest = get_posts(
			array_merge(
				$base,
				array(
					'posts_per_page' => $limit,
					'post__not_in'   => $picked,
				)
			)
		);
		return array_slice( array_merge( $picked, array_map( 'intval', $rest ) ), 0, $limit );
	}

	/**
	 * The child theme registers [cc_home_rows] while it loads.
	 * Swap that callback once both are available.
	 *
	 * @return void
	 */
	public static function replace_shortcode() {
		remove_shortcode( 'cc_home_rows' );
		add_shortcode( 'cc_home_rows', array( __CLASS__, 'render' ) );
	}

	/**
	 * Banner inset and activity cards.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( ! is_front_page() ) {
			return;
		}
		$deps = array();
		if ( wp_style_is( 'cc-home-rows', 'registered' ) || wp_style_is( 'cc-home-rows', 'enqueued' ) ) {
			$deps[] = 'cc-home-rows';
		}
		wp_enqueue_style(
			'cc-home',
			plugins_url( 'assets/home-gutters.css', CC_HOME_FILE ),
			$deps,
			CC_HOME_VERSION
		);
		wp_enqueue_style(
			'cc-home-fonts',
			'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Outfit:wght@400;500;600;700&display=swap',
			array(),
			null
		);
		wp_enqueue_style(
			'cc-home-page',
			plugins_url( 'assets/homepage.css', CC_HOME_FILE ),
			array( 'cc-home', 'cc-home-fonts' ),
			CC_HOME_VERSION
		);
		$textures = array(
			'--cc-block-diamond' => plugins_url( 'assets/block-diamond.svg', CC_HOME_FILE ),
			'--cc-block-star'    => plugins_url( 'assets/block-star.svg', CC_HOME_FILE ),
			'--cc-block-square'  => plugins_url( 'assets/block-square.svg', CC_HOME_FILE ),
		);
		$css = ':root{';
		foreach ( $textures as $var => $url ) {
			$css .= $var . ':url("' . esc_url( $url ) . '");';
		}
		$css .= '}';
		wp_add_inline_style( 'cc-home-page', $css );
	}

	/**
	 * Homepage markup: annual-event banner, listing rows, activity statuses.
	 *
	 * @return string
	 */
	public static function render() {
		if ( ! function_exists( 'cc_home_row_open' ) || ! function_exists( 'cc_annual_event_banner' ) || ! function_exists( 'cc_home_listing_ids' ) || ! function_exists( 'cc_render_listing_card' ) ) {
			if ( function_exists( 'cc_home_rows_shortcode' ) ) {
				return cc_home_rows_shortcode();
			}
			return '';
		}

		ob_start();
		echo cc_annual_event_banner(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<div class="cc-home-rows">';
		foreach ( cc_home_row_definitions( home_url() ) as $row ) {
			cc_home_row_open( $row['title'], $row['view_all'] );
			$has = false;
			if ( 'activity' === $row['kind'] ) {
				$has = self::render_activity();
			} else {
				foreach ( cc_home_listing_ids( $row['taxonomy'], $row['slug'] ) as $listing_id ) {
					$card = cc_render_listing_card( $listing_id );
					if ( '' === trim( $card ) ) {
						continue;
					}
					$has = true;
					echo '<div class="cc-home-card">' . $card . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
			}
			cc_home_row_close( $has );
		}
		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * Activity cards for the shortcode and the Activity block.
	 *
	 * @return string
	 */
	public static function activity_html() {
		ob_start();
		echo '<div class="cc-home-activity-list">';
		$printed = self::render_activity();
		if ( ! $printed ) {
			echo '<p class="cc-home-row__empty">' . esc_html__( 'Nothing here yet.', 'crucial-crucian-home' ) . '</p>';
		}
		echo '</div>';
		return (string) ob_get_clean();
	}

	/**
	 * Print public status cards.
	 *
	 * @return bool Whether a card was printed.
	 */
	private static function render_activity() {
		$updates = self::status_updates();
		$printed = false;
		foreach ( $updates as $update ) {
			$text = cc_home_status_excerpt( $update['content'] );
			if ( '' === $text ) {
				continue;
			}
			$printed = true;
			echo '<div class="cc-home-card cc-activity-card">';
			echo '<a href="' . esc_url( $update['url'] ) . '">';
			echo '<span class="cc-activity-card__who">';
			echo get_avatar( $update['user_id'], 64, '', $update['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<span class="cc-activity-card__meta">';
			echo '<span class="cc-activity-card__name">' . esc_html( $update['name'] ) . '</span>';
			if ( $update['when'] ) {
				echo '<time class="cc-activity-card__time" datetime="' . esc_attr( $update['datetime'] ) . '">' . esc_html( $update['when'] ) . '</time>';
			}
			echo '</span></span>';
			echo '<span class="cc-activity-card__text">' . esc_html( $text ) . '</span>';
			echo '</a></div>';
		}
		return $printed;
	}

	/**
	 * Newest public status updates.
	 *
	 * BuddyPress activity updates and BuddyNext text posts are both statuses.
	 * BuddyPress itself may be inactive; its activity table still holds the updates.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function status_updates() {
		$updates = array();
		if ( function_exists( 'bp_activity_get' ) ) {
			$updates = self::buddypress_api_updates();
		} else {
			$updates = self::buddypress_table_updates();
		}
		$updates = array_merge( $updates, self::buddynext_text_updates() );
		usort(
			$updates,
			static function ( $a, $b ) {
				return strcmp( (string) $b['datetime'], (string) $a['datetime'] );
			}
		);
		return array_slice( $updates, 0, 12 );
	}

	/**
	 * Status updates through the BuddyPress API.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function buddypress_api_updates() {
		$result     = bp_activity_get(
			array(
				'per_page'    => 12,
				'show_hidden' => false,
				'filter'      => array(
					'action' => cc_home_status_types(),
				),
			)
		);
		$activities = ( is_array( $result ) && ! empty( $result['activities'] ) ) ? $result['activities'] : array();
		$updates    = array();
		foreach ( $activities as $activity ) {
			if ( empty( $activity->content ) ) {
				continue;
			}
			if ( ! empty( $activity->is_spam ) || ! empty( $activity->hide_sitewide ) ) {
				continue;
			}
			if ( isset( $activity->privacy ) && 'public' !== $activity->privacy && '' !== $activity->privacy ) {
				continue;
			}
			$recorded = isset( $activity->date_recorded ) ? (string) $activity->date_recorded : '';
			$url      = function_exists( 'bp_activity_get_permalink' ) ? bp_activity_get_permalink( $activity->id ) : '';
			$row      = self::format_update( (int) $activity->user_id, (string) $activity->content, $recorded, $url );
			if ( $row ) {
				$updates[] = $row;
			}
		}
		return $updates;
	}

	/**
	 * Status updates from the BuddyPress activity table.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function buddypress_table_updates() {
		global $wpdb;
		$table = $wpdb->prefix . 'bp_activity';
		if ( ! self::table_exists( $table ) ) {
			return array();
		}
		$types = cc_home_status_types();
		$sql   = "SELECT user_id, content, date_recorded, primary_link
			FROM {$table}
			WHERE type IN (" . implode( ', ', array_fill( 0, count( $types ), '%s' ) ) . ")
			AND is_spam = 0
			AND hide_sitewide = 0
			AND ( privacy = 'public' OR privacy = '' )
			AND ( status = 'published' OR status = '' )
			ORDER BY date_recorded DESC
			LIMIT 12";
		$rows  = $wpdb->get_results( $wpdb->prepare( $sql, $types ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		if ( ! is_array( $rows ) ) {
			return array();
		}
		$updates = array();
		foreach ( $rows as $row ) {
			$formatted = self::format_update(
				(int) $row->user_id,
				(string) $row->content,
				(string) $row->date_recorded,
				isset( $row->primary_link ) ? (string) $row->primary_link : ''
			);
			if ( $formatted ) {
				$updates[] = $formatted;
			}
		}
		return $updates;
	}

	/**
	 * BuddyNext posts members write in the status composer (type text).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function buddynext_text_updates() {
		global $wpdb;
		$table = $wpdb->prefix . 'bn_posts';
		if ( ! self::table_exists( $table ) ) {
			return array();
		}
		$rows = $wpdb->get_results(
			"SELECT user_id, content, created_at FROM {$table}
			WHERE type = 'text' AND status = 'published' AND privacy = 'public'
			ORDER BY created_at DESC LIMIT 12"
		);
		if ( ! is_array( $rows ) ) {
			return array();
		}
		$updates = array();
		foreach ( $rows as $row ) {
			$formatted = self::format_update( (int) $row->user_id, (string) $row->content, (string) $row->created_at, '' );
			if ( $formatted ) {
				$updates[] = $formatted;
			}
		}
		return $updates;
	}

	/**
	 * One card's data, or null when the author or the text is gone.
	 *
	 * @param int    $user_id  Author.
	 * @param string $content  Stored content.
	 * @param string $recorded UTC datetime.
	 * @param string $url      Preferred link.
	 * @return array<string, mixed>|null
	 */
	private static function format_update( $user_id, $content, $recorded, $url ) {
		if ( '' === cc_home_status_excerpt( $content ) ) {
			return null;
		}
		if ( cc_home_status_is_offtopic( $content ) ) {
			return null;
		}
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return null;
		}
		$name = function_exists( 'bp_core_get_user_displayname' ) ? bp_core_get_user_displayname( $user_id ) : '';
		if ( ! $name ) {
			$name = $user->display_name;
		}
		if ( ! $url ) {
			if ( class_exists( '\BuddyNext\Core\PageRouter' ) ) {
				$url = \BuddyNext\Core\PageRouter::profile_url( $user_id );
			} elseif ( function_exists( 'bp_core_get_user_domain' ) ) {
				$url = bp_core_get_user_domain( $user_id );
			}
		}
		$stamp = $recorded ? strtotime( $recorded . ' UTC' ) : false;
		$when  = '';
		if ( $stamp && function_exists( 'bp_core_time_since' ) ) {
			$when = bp_core_time_since( $recorded );
		} elseif ( $stamp ) {
			$when = sprintf(
				/* translators: %s: human time difference, such as "2 years". */
				__( '%s ago', 'crucial-crucian-home' ),
				human_time_diff( $stamp, time() )
			);
		}
		return array(
			'user_id'  => $user_id,
			'name'     => $name,
			'content'  => $content,
			'url'      => $url ? $url : home_url( '/activity/' ),
			'when'     => $when,
			'datetime' => $stamp ? gmdate( 'c', $stamp ) : '',
		);
	}

	/**
	 * Whether a database table is installed.
	 *
	 * @param string $table Full table name.
	 * @return bool
	 */
	private static function table_exists( $table ) {
		global $wpdb;
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		return $found === $table;
	}
}
