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
		add_filter( 'query_vars', array( __CLASS__, 'picture_query_var' ) );
		add_filter( 'spectra_pro_loop_builder_query_args', array( __CLASS__, 'require_listing_picture' ), 10, 2 );
		add_filter( 'posts_where', array( __CLASS__, 'require_listing_picture_sql' ), 10, 2 );
		add_filter( 'buddynext_header_user_menu_links', array( __CLASS__, 'user_menu_listings_link' ), 20, 2 );
		add_filter( 'buddynext_rail_items', array( __CLASS__, 'rail_listings_link' ), 25, 2 );
		add_filter( 'render_block', array( __CLASS__, 'strip_register_name_fields' ), 12, 2 );
		add_filter( 'pre_option_buddynext_reg_ask_name', array( __CLASS__, 'skip_signup_name' ) );
	}

	/**
	 * Initial account creation does not ask for a first or last name.
	 *
	 * @param mixed $value Stored option value.
	 * @return string
	 */
	public static function skip_signup_name( $value ) {
		unset( $value );
		return '0';
	}

	/**
	 * Drop first-name and last-name blocks from public Spectra registration.
	 *
	 * @param string $block_content Rendered block HTML.
	 * @param array  $block         Block data.
	 * @return string
	 */
	public static function strip_register_name_fields( $block_content, $block ) {
		$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
		if ( in_array( $name, array( 'spectra-pro/register-first-name', 'spectra-pro/register-last-name' ), true ) ) {
			return '';
		}
		return $block_content;
	}

	/**
	 * Listora dashboard URL for the signed-in member.
	 *
	 * @return string
	 */
	public static function listings_url() {
		$page_id = (int) get_option( 'wb_listora_dashboard_page_id' );
		if ( $page_id > 0 ) {
			$url = get_permalink( $page_id );
			if ( $url ) {
				return $url;
			}
		}
		return home_url( '/my-listings/' );
	}

	/**
	 * Add My Listings to the header account menu.
	 *
	 * @param array<int, array<string, string>> $links   Account menu links.
	 * @param int                               $user_id Member ID.
	 * @return array<int, array<string, string>>
	 */
	public static function user_menu_listings_link( $links, $user_id ) {
		unset( $user_id );
		if ( ! is_user_logged_in() || ! is_array( $links ) ) {
			return $links;
		}

		foreach ( $links as $link ) {
			if ( isset( $link['label'] ) && 'My Listings' === $link['label'] ) {
				return $links;
			}
		}

		$item = array(
			'label' => __( 'My Listings', 'crucial-crucian-home' ),
			'url'   => self::listings_url(),
			'icon'  => 'list',
		);

		$inserted = array();
		$placed   = false;
		foreach ( $links as $link ) {
			$inserted[] = $link;
			if ( ! $placed && isset( $link['label'] ) && 'Bookmarks' === $link['label'] ) {
				$inserted[] = $item;
				$placed     = true;
			}
		}
		if ( ! $placed ) {
			$inserted[] = $item;
		}

		return $inserted;
	}

	/**
	 * Add My Listings to the profile sidebar You group.
	 *
	 * @param array<int, array<string, mixed>> $items Rail items.
	 * @param string                           $hub   Current hub slug.
	 * @return array<int, array<string, mixed>>
	 */
	public static function rail_listings_link( $items, $hub = '' ) {
		unset( $hub );
		if ( ! is_user_logged_in() || ! is_array( $items ) ) {
			return $items;
		}

		foreach ( $items as $item ) {
			if ( isset( $item['key'] ) && 'my-listings' === $item['key'] ) {
				return $items;
			}
		}

		$url  = self::listings_url();
		$path = rtrim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
		$request = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$current = rtrim( (string) wp_parse_url( $request, PHP_URL_PATH ), '/' );

		$listing_item = array(
			'key'    => 'my-listings',
			'label'  => __( 'My Listings', 'crucial-crucian-home' ),
			'url'    => $url,
			'icon'   => 'list',
			'show'   => true,
			'active' => '' !== $path && $path === $current,
			'group'  => 'you',
			'order'  => 221,
		);

		$inserted = array();
		$placed   = false;
		foreach ( $items as $item ) {
			$inserted[] = $item;
			if ( ! $placed && isset( $item['key'] ) && 'bookmarks' === $item['key'] ) {
				$inserted[] = $listing_item;
				$placed     = true;
			}
		}
		if ( ! $placed ) {
			$inserted[] = $listing_item;
		}

		return $inserted;
	}

	/**
	 * Let listing loops carry the photo requirement on the query.
	 *
	 * @param array<int, string> $vars Public query vars.
	 * @return array<int, string>
	 */
	public static function picture_query_var( $vars ) {
		$vars[] = 'cc_require_picture';
		return $vars;
	}

	/**
	 * Homepage listing loops show only listings that have a real image.
	 *
	 * @param array<string, mixed> $query_args Loop query arguments.
	 * @param \WP_Block            $block      Loop block.
	 * @return array<string, mixed>
	 */
	public static function require_listing_picture( $query_args, $block ) {
		unset( $block );
		$post_type = isset( $query_args['post_type'] ) ? $query_args['post_type'] : '';
		$is_listing = 'listora_listing' === $post_type || ( is_array( $post_type ) && in_array( 'listora_listing', $post_type, true ) );
		if ( ! $is_listing ) {
			return $query_args;
		}
		$query_args['cc_require_picture'] = true;
		return $query_args;
	}

	/**
	 * Keep listing loop results to posts with a renderable featured image.
	 *
	 * @param string    $where SQL WHERE.
	 * @param \WP_Query $query Query.
	 * @return string
	 */
	public static function require_listing_picture_sql( $where, $query ) {
		if ( ! $query instanceof \WP_Query || ! $query->get( 'cc_require_picture' ) ) {
			return $where;
		}
		global $wpdb;
		$where .= " AND EXISTS ( SELECT 1 FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} att ON att.ID = CAST(pm.meta_value AS UNSIGNED) WHERE pm.post_id = {$wpdb->posts}.ID AND pm.meta_key = '_thumbnail_id' AND att.post_type = 'attachment' AND att.post_mime_type LIKE 'image/%' )";
		return $where;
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
			'https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap',
			array(),
			null
		);
		wp_enqueue_style(
			'cc-home-page',
			plugins_url( 'assets/homepage.css', CC_HOME_FILE ),
			array( 'cc-home', 'cc-home-fonts' ),
			CC_HOME_VERSION
		);
		self::enqueue_listing_card_assets();
		wp_enqueue_script(
			'cc-home-slider',
			plugins_url( 'assets/home-slider.js', CC_HOME_FILE ),
			array(),
			CC_HOME_VERSION,
			true
		);
	}

	/**
	 * Load the same Listora card styles and scripts the directory pages use.
	 *
	 * @return void
	 */
	private static function enqueue_listing_card_assets() {
		$styles = array(
			'listora-variables'          => 'wb-listora/assets/css/listora-variables.layer.css',
			'listora-base'               => 'wb-listora/assets/css/listora-base.layer.css',
			'listora-components'         => 'wb-listora/assets/css/listora-components.layer.css',
			'listora-listing-card-style' => 'wb-listora/blocks/listing-card/style.layer.css',
		);
		foreach ( $styles as $handle => $path ) {
			$file = WP_PLUGIN_DIR . '/' . $path;
			if ( ! file_exists( $file ) ) {
				continue;
			}
			if ( ! wp_style_is( $handle, 'registered' ) ) {
				wp_register_style( $handle, plugins_url( $path ), array(), '2.1.4' );
			}
			wp_enqueue_style( $handle );
		}

		$scripts = array(
			'listora-image-fallback' => 'wb-listora/assets/js/listora-image-fallback.js',
		);
		foreach ( $scripts as $handle => $path ) {
			$file = WP_PLUGIN_DIR . '/' . $path;
			if ( ! file_exists( $file ) ) {
				continue;
			}
			if ( ! wp_script_is( $handle, 'registered' ) ) {
				wp_register_script( $handle, plugins_url( $path ), array(), '2.1.4', true );
			}
			wp_enqueue_script( $handle );
		}

		if ( wp_script_is( 'listora-listing-grid-view', 'registered' ) ) {
			wp_enqueue_script( 'listora-listing-grid-view' );
		}
		if ( function_exists( 'wp_enqueue_script_module' ) && file_exists( WP_PLUGIN_DIR . '/wb-listora/build/interactivity/store.js' ) ) {
			wp_enqueue_script_module( 'listora-directory-store', plugins_url( 'wb-listora/build/interactivity/store.js' ), array( '@wordpress/interactivity' ), '2.1.4' );
		}
	}

	/**
	 * Homepage markup: annual-event banner, listing rows, activity statuses.
	 *
	 * @return string
	 */
	public static function render() {
		if ( ! function_exists( 'cc_home_row_open' ) || ! function_exists( 'cc_home_listing_ids' ) || ! function_exists( 'cc_render_listing_card' ) ) {
			if ( function_exists( 'cc_home_rows_shortcode' ) ) {
				return cc_home_rows_shortcode();
			}
			return '';
		}

		ob_start();
		if ( function_exists( 'cc_home_event_scroller' ) ) {
			echo cc_home_event_scroller(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} elseif ( function_exists( 'cc_annual_event_banner' ) ) {
			echo cc_annual_event_banner(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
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
			echo get_avatar( $update['user_id'], 96, '', $update['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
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
		if ( class_exists( 'CC_Listing_Activity' ) && CC_Listing_Activity::content_announces_listing( $content ) ) {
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
