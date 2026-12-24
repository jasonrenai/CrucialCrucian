<?php
/**
 * Plugin Name: Crucial Crucian Events
 * Description: Events browse uses the same split map layout as the listing archives.
 * Version: 1.0.8
 * Author: Crucial Crucian
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Crucial_Crucian_Events
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CC_EVENTS_VERSION', '1.0.8' );
define( 'CC_EVENTS_FILE', __FILE__ );
define( 'CC_EVENTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'CC_EVENTS_URL', plugin_dir_url( __FILE__ ) );

/**
 * Single event pages are aligned to the Events page, so they must be excluded
 * before any archive layout runs.
 *
 * @return bool
 */
function cc_events_is_single_event() {
	if ( class_exists( '\Eventonomy\Frontend\EventPermalinks' ) && \Eventonomy\Frontend\EventPermalinks::is_virtual() ) {
		return true;
	}
	$slug = get_query_var( 'evnm_event_slug' );
	return ( is_string( $slug ) && '' !== $slug ) || (int) get_query_var( 'evnm_event_id' ) > 0;
}

/**
 * Events page and non-cruise event category archives.
 *
 * @return bool
 */
function cc_events_is_map_view() {
	if ( cc_events_is_single_event() ) {
		return false;
	}
	if ( is_page( 46575 ) ) {
		return true;
	}
	if ( is_tax( 'evnm_event_tag' ) ) {
		$term = get_queried_object();
		return $term && isset( $term->slug ) && 'cruise-ship' !== $term->slug;
	}
	if ( ! is_tax( 'evnm_event_category' ) ) {
		return false;
	}
	$term = get_queried_object();
	return $term && isset( $term->slug ) && 'cruise-ship' !== $term->slug;
}

/**
 * Selected Eventonomy tag slug from the Events browse request.
 *
 * @return string
 */
function cc_events_selected_tag() {
	if ( isset( $_GET['evnm_tag'] ) && ! is_array( $_GET['evnm_tag'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tag = sanitize_title( wp_unslash( $_GET['evnm_tag'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return ( 'cruise-ship' === $tag ) ? '' : $tag;
	}
	if ( is_tax( 'evnm_event_tag' ) ) {
		$term = get_queried_object();
		if ( $term && ! empty( $term->slug ) && 'cruise-ship' !== $term->slug ) {
			return (string) $term->slug;
		}
	}
	return '';
}

/**
 * Event IDs assigned to an Eventonomy tag.
 *
 * Eventonomy stores taxonomy rows against event IDs, not WordPress posts.
 *
 * @param string $slug Tag slug.
 * @return int[]
 */
function cc_events_ids_for_tag( $slug ) {
	global $wpdb;

	$slug = sanitize_title( (string) $slug );
	if ( '' === $slug ) {
		return array();
	}

	$ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT tr.object_id FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
			WHERE tt.taxonomy = 'evnm_event_tag' AND t.slug = %s",
			$slug
		)
	);

	return array_values( array_unique( array_map( 'intval', $ids ? $ids : array() ) ) );
}

/**
 * Keep events that carry the selected tag.
 *
 * @param array<int, mixed> $events Event rows.
 * @param string            $tag    Tag slug.
 * @return array<int, mixed>
 */
function cc_events_filter_by_tag( $events, $tag ) {
	$tag = sanitize_title( (string) $tag );
	if ( '' === $tag ) {
		return $events;
	}
	$allowed = array_flip( cc_events_ids_for_tag( $tag ) );
	$kept    = array();
	foreach ( (array) $events as $event ) {
		$id = 0;
		if ( is_object( $event ) && isset( $event->id ) ) {
			$id = (int) $event->id;
		} elseif ( is_array( $event ) && isset( $event['id'] ) ) {
			$id = (int) $event['id'];
		}
		if ( $id && isset( $allowed[ $id ] ) ) {
			$kept[] = $event;
		}
	}
	return $kept;
}

/**
 * Event tags used on the Events browse, excluding cruise-ship calls.
 *
 * @return WP_Term[]
 */
function cc_events_browse_tags() {
	if ( ! taxonomy_exists( 'evnm_event_tag' ) ) {
		return array();
	}
	$terms = get_terms(
		array(
			'taxonomy'   => 'evnm_event_tag',
			'hide_empty' => true,
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}

	$kept = array();
	foreach ( $terms as $term ) {
		if ( ! $term instanceof WP_Term || 'cruise-ship' === $term->slug ) {
			continue;
		}
		$kept[] = $term;
	}

	usort(
		$kept,
		static function ( $left, $right ) {
			$order = array(
				'annual' => 0,
				'weekly' => 1,
			);
			$left_rank  = isset( $order[ $left->slug ] ) ? $order[ $left->slug ] : 10;
			$right_rank = isset( $order[ $right->slug ] ) ? $order[ $right->slug ] : 10;
			if ( $left_rank !== $right_rank ) {
				return $left_rank <=> $right_rank;
			}
			return strcasecmp( $left->name, $right->name );
		}
	);

	return $kept;
}

/**
 * Filter pills for the event tags already stored on the site.
 *
 * @return string
 */
function cc_events_tag_pills_html() {
	$tags = cc_events_browse_tags();
	if ( ! $tags ) {
		return '';
	}

	$base     = home_url( '/events/' );
	$selected = cc_events_selected_tag();
	$html     = '<nav class="cc-category-tags cc-events-tags" aria-label="' . esc_attr__( 'Event tags', 'crucial-crucian-events' ) . '">';

	foreach ( $tags as $term ) {
		$is_active = ( $selected === $term->slug );
		$url       = $is_active ? $base : add_query_arg( 'evnm_tag', $term->slug, $base );
		$class     = 'cc-category-tags__chip' . ( $is_active ? ' is-active' : '' );
		$html     .= '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . ( $is_active ? ' aria-current="true"' : '' ) . '>' . esc_html( wp_specialchars_decode( $term->name ) ) . '</a>';
	}

	$html .= '</nav>';

	return $html;
}

/**
 * Place the event tag row above the browse grid.
 *
 * @param string $html Browse markup.
 * @return string
 */
function cc_events_inject_tag_pills( $html ) {
	if ( ! is_string( $html ) || false === strpos( $html, 'cc-events-browse' ) || false !== strpos( $html, 'cc-events-tags' ) ) {
		return $html;
	}
	$pills = cc_events_tag_pills_html();
	if ( '' === $pills ) {
		return $html;
	}
	$injected = preg_replace( '#(<div\b[^>]*\bcc-events-browse\b[^>]*>)#i', '$1' . $pills, $html, 1 );
	return is_string( $injected ) ? $injected : $html;
}

/**
 * Known venue coordinates used when an event and its venue have none stored.
 *
 * @return array<string, array{0: float, 1: float}>
 */
function cc_events_venue_fallbacks() {
	return array(
		'department-of-agriculture-agricultural-fairgrounds' => array( 17.720251, -64.802722 ),
		'bohlke-international-aviation-hangar'               => array( 17.69916, -64.79717 ),
	);
}

/**
 * Venue values may be plain text or a JSON object with a name.
 *
 * @param string $venue Venue column.
 * @param string $city  City column.
 * @return string
 */
function cc_events_place_label( $venue, $city ) {
	$venue   = trim( (string) $venue );
	$decoded = json_decode( $venue, true );
	if ( is_array( $decoded ) ) {
		$name    = isset( $decoded['name'] ) ? trim( (string) $decoded['name'] ) : '';
		$address = isset( $decoded['address'] ) ? trim( (string) $decoded['address'] ) : '';
		if ( '' !== $name && '' !== $address && $address !== $name ) {
			return $name . ', ' . $address;
		}
		if ( '' !== $name ) {
			return $name;
		}
		if ( '' !== $address ) {
			return $address;
		}
	}
	if ( '' !== $venue ) {
		return $venue;
	}
	return trim( (string) $city );
}

/**
 * Image URL stored on an Eventonomy event, when it is a real picture.
 *
 * Event cards fall back to the Listora placeholder when settings.image is empty.
 * Feeds keep only events whose stored image is a real photo.
 *
 * @param mixed $event Event row, REST item, or settings payload.
 * @return string
 */
function cc_events_picture_url( $event ) {
	$image = '';
	if ( is_object( $event ) ) {
		if ( ! empty( $event->image ) && is_string( $event->image ) ) {
			$image = $event->image;
		} elseif ( isset( $event->settings ) ) {
			$image = cc_events_picture_url( $event->settings );
		}
	} elseif ( is_array( $event ) ) {
		if ( ! empty( $event['image'] ) && is_string( $event['image'] ) ) {
			$image = $event['image'];
		} elseif ( ! empty( $event['image'] ) && is_array( $event['image'] ) && ! empty( $event['image']['url'] ) ) {
			$image = (string) $event['image']['url'];
		} elseif ( ! empty( $event['settings'] ) ) {
			$image = cc_events_picture_url( $event['settings'] );
		}
	} elseif ( is_string( $event ) ) {
		$decoded = json_decode( $event, true );
		if ( is_array( $decoded ) ) {
			$image = cc_events_picture_url( $decoded );
		} elseif ( preg_match( '#^https?://#i', $event ) ) {
			$image = $event;
		}
	}
	$image = trim( (string) $image );
	if ( '' === $image || false !== stripos( $image, 'placeholder' ) ) {
		return '';
	}
	return $image;
}

/**
 * Whether an event has a real picture the cards can show.
 *
 * @param mixed $event Event row or REST item.
 * @return bool
 */
function cc_events_has_picture( $event ) {
	return '' !== cc_events_picture_url( $event );
}

/**
 * Keep pictured events, preserving order.
 *
 * @param array<int, mixed> $events Event rows.
 * @param int               $limit  Maximum rows to keep. 0 keeps all.
 * @return array<int, mixed>
 */
function cc_events_pictured_only( $events, $limit = 0 ) {
	$kept = array();
	foreach ( (array) $events as $event ) {
		if ( ! cc_events_has_picture( $event ) ) {
			continue;
		}
		$kept[] = $event;
		if ( $limit > 0 && count( $kept ) >= $limit ) {
			break;
		}
	}
	return $kept;
}

/**
 * Rebuild the public events grid from pictured upcoming events.
 *
 * @param string $html Browse markup.
 * @return string
 */
function cc_events_require_browse_pictures( $html ) {
	if ( ! is_string( $html ) || false === strpos( $html, 'cc-events-browse' ) ) {
		return $html;
	}
	if ( ! function_exists( 'cc_non_cruise_events' ) || ! function_exists( 'cc_events_grid_html' ) ) {
		return cc_events_strip_unpictured_cards( $html );
	}

	$search   = isset( $_GET['evnm_search'] ) ? sanitize_text_field( wp_unslash( $_GET['evnm_search'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$category = '';
	if ( is_tax( 'evnm_event_category' ) ) {
		$term = get_queried_object();
		if ( $term && ! empty( $term->slug ) ) {
			$category = (string) $term->slug;
		}
	}
	$tag    = cc_events_selected_tag();
	$events = cc_events_filter_by_tag( cc_non_cruise_events( 200, $search, $category ), $tag );
	// Weekly events currently have no pictures. Keep the pictured-only browse
	// until a tag is chosen, then show that tag's events so the filter works.
	$events = ( '' === $tag ) ? cc_events_pictured_only( $events, 48 ) : array_slice( $events, 0, 48 );
	$grid   = cc_events_grid_html( $events );
	$start  = strpos( $html, 'class="cc-events-browse' );
	if ( false === $start ) {
		return $html;
	}
	$open = strrpos( substr( $html, 0, $start ), '<div' );
	if ( false === $open ) {
		return $html;
	}
	$depth  = 0;
	$length = strlen( $html );
	for ( $i = $open; $i < $length; $i++ ) {
		if ( 0 === substr_compare( $html, '<div', $i, 4, true ) ) {
			$depth++;
			continue;
		}
		if ( 0 === substr_compare( $html, '</div>', $i, 6, true ) ) {
			$depth--;
			if ( 0 === $depth ) {
				return substr( $html, 0, $open ) . $grid . substr( $html, $i + 6 );
			}
		}
	}
	return $html;
}

/**
 * Drop event cards and homepage slides that have no real picture.
 *
 * @param string $html Page HTML.
 * @return string
 */
function cc_events_strip_unpictured_cards( $html ) {
	if ( ! is_string( $html ) ) {
		return $html;
	}
	$html = preg_replace_callback(
		'#<article\b[^>]*\bcc-event-card\b[^>]*>.*?</article>#is',
		static function ( $match ) {
			if ( ! preg_match( '/<img\b[^>]*\bsrc=["\']([^"\']+)["\']/i', $match[0], $src ) ) {
				return '';
			}
			return ( '' === cc_events_picture_url( $src[1] ) ) ? '' : $match[0];
		},
		$html
	);
	$html = preg_replace_callback(
		'#<article\b[^>]*\bcc-annual-banner__slide\b[^>]*>.*?</article>#is',
		static function ( $match ) {
			if ( ! preg_match( '/<img\b[^>]*\bsrc=["\']([^"\']+)["\']/i', $match[0], $src ) ) {
				return '';
			}
			return ( '' === cc_events_picture_url( $src[1] ) ) ? '' : $match[0];
		},
		$html
	);
	return is_string( $html ) ? $html : '';
}

/**
 * Upcoming public events shown on the Events browse, with a map point when one can be resolved.
 *
 * @return array<int, array<string, mixed>>
 */
function cc_events_map_points() {
	global $wpdb;

	$events_table = $wpdb->prefix . 'evnm_events';
	$venues_table = $wpdb->prefix . 'evnm_venues';
	$now          = gmdate( 'Y-m-d H:i:s' );
	$search       = isset( $_GET['evnm_search'] ) ? sanitize_text_field( wp_unslash( $_GET['evnm_search'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$tag          = cc_events_selected_tag();

	$sql = "SELECT e.id, e.title, e.slug, e.lat, e.lng, e.venue, e.city, e.settings, v.slug AS venue_slug, v.lat AS venue_lat, v.lng AS venue_lng
		FROM {$events_table} e
		LEFT JOIN {$venues_table} v ON v.id = e.venue_id
		WHERE e.status = 'published' AND e.visibility = 'public'
		AND e.excerpt NOT LIKE 'port-call:%'
		AND e.id NOT IN (
			SELECT tr.object_id FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
			WHERE tt.taxonomy IN ('evnm_event_tag','evnm_event_category') AND t.slug = 'cruise-ship'
		)
		AND ( e.current_until_utc >= %s OR ( e.current_until_utc IS NULL AND e.next_occurrence_utc IS NULL ) )";
	$params = array( $now );

	if ( '' !== $search ) {
		$sql     .= ' AND ( e.title LIKE %s OR e.excerpt LIKE %s )';
		$like     = '%' . $wpdb->esc_like( $search ) . '%';
		$params[] = $like;
		$params[] = $like;
	}

	if ( is_tax( 'evnm_event_category' ) ) {
		$term = get_queried_object();
		if ( $term && ! empty( $term->slug ) ) {
			$sql     .= " AND e.id IN (
				SELECT tr.object_id FROM {$wpdb->term_relationships} tr
				INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
				WHERE tt.taxonomy = 'evnm_event_category' AND t.slug = %s
			)";
			$params[] = $term->slug;
		}
	}

	if ( '' !== $tag ) {
		$sql     .= " AND e.id IN (
			SELECT tr.object_id FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
			WHERE tt.taxonomy = 'evnm_event_tag' AND t.slug = %s
		)";
		$params[] = $tag;
	}

	$sql     .= ' ORDER BY ( e.next_occurrence_utc IS NULL ), e.next_occurrence_utc ASC LIMIT 200';
	$rows     = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
	$fallback = cc_events_venue_fallbacks();
	$points   = array();

	foreach ( $rows ? $rows : array() as $row ) {
		if ( '' === $tag && ! cc_events_has_picture( $row ) ) {
			continue;
		}
		$lat = is_numeric( $row->lat ) ? (float) $row->lat : null;
		$lng = is_numeric( $row->lng ) ? (float) $row->lng : null;
		if ( ( null === $lat || null === $lng || ( 0.0 === $lat && 0.0 === $lng ) ) && is_numeric( $row->venue_lat ) && is_numeric( $row->venue_lng ) ) {
			$lat = (float) $row->venue_lat;
			$lng = (float) $row->venue_lng;
		}
		if ( ( null === $lat || null === $lng || ( 0.0 === $lat && 0.0 === $lng ) ) && ! empty( $row->venue_slug ) && isset( $fallback[ $row->venue_slug ] ) ) {
			$lat = $fallback[ $row->venue_slug ][0];
			$lng = $fallback[ $row->venue_slug ][1];
		}
		if ( null === $lat || null === $lng || ( 0.0 === $lat && 0.0 === $lng ) ) {
			continue;
		}
		$points[] = array(
			'id'    => (int) $row->id,
			'title' => (string) $row->title,
			'url'   => home_url( '/event/' . $row->slug . '/' ),
			'lat'   => $lat,
			'lng'   => $lng,
			'place' => cc_events_place_label( $row->venue, $row->city ),
		);
		if ( count( $points ) >= 48 ) {
			break;
		}
	}

	return $points;
}

/**
 * Map markup placed beside the events grid.
 *
 * @return string
 */
function cc_events_map_html() {
	$points = cc_events_map_points();
	ob_start();
	?>
	<div class="cc-events-map listora-map-wrapper">
		<div
			id="cc-events-map"
			class="cc-events-map__canvas listora-map"
			role="application"
			aria-label="<?php echo esc_attr__( 'Map of event locations', 'crucial-crucian-events' ); ?>"
			data-points="<?php echo esc_attr( wp_json_encode( $points ) ); ?>"
		></div>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Drop the visible Events heading from the browse markup.
 *
 * @param string $html Browse markup.
 * @return string
 */
function cc_events_strip_browse_title( $html ) {
	if ( ! is_string( $html ) ) {
		return $html;
	}
	$stripped = preg_replace( '#<h1\b[^>]*\bcc-events-browse__title\b[^>]*>.*?</h1>#is', '', $html, 1 );
	return is_string( $stripped ) ? $stripped : $html;
}

/**
 * Append the map after the events browse markup.
 *
 * @param string $html Page HTML or content.
 * @return string
 */
function cc_events_append_map( $html ) {
	$html = cc_events_inject_tag_pills( cc_events_strip_browse_title( cc_events_require_browse_pictures( $html ) ) );
	if ( ! is_string( $html ) || false === strpos( $html, 'cc-events-browse' ) || false !== strpos( $html, 'cc-events-map' ) ) {
		return $html;
	}

	$map   = cc_events_map_html();
	$start = strpos( $html, 'class="cc-events-browse' );
	if ( false === $start ) {
		return $html . $map;
	}

	$open = strrpos( substr( $html, 0, $start ), '<div' );
	if ( false === $open ) {
		return $html . $map;
	}

	$depth  = 0;
	$length = strlen( $html );
	for ( $i = $open; $i < $length; $i++ ) {
		if ( 0 === substr_compare( $html, '<div', $i, 4, true ) ) {
			$depth++;
			continue;
		}
		if ( 0 === substr_compare( $html, '</div>', $i, 6, true ) ) {
			$depth--;
			if ( 0 === $depth ) {
				$end = $i + 6;
				return substr( $html, 0, $end ) . $map . substr( $html, $end );
			}
		}
	}

	return $html . $map;
}

add_filter(
	'body_class',
	function ( $classes ) {
		if ( cc_events_is_map_view() ) {
			$classes[] = 'cc-events-split';
		}
		if ( cc_events_is_single_event() ) {
			$classes[] = 'cc-single-event';
		}
		return $classes;
	}
);

add_filter(
	'the_content',
	function ( $content ) {
		if ( ! is_page( 46575 ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		return cc_events_append_map( $content );
	},
	25
);

add_filter(
	'the_content',
	function ( $content ) {
		if ( is_admin() || ! is_string( $content ) ) {
			return $content;
		}
		if ( cc_events_is_map_view() && '' !== cc_events_selected_tag() ) {
			return $content;
		}
		if ( is_front_page() || false !== strpos( $content, 'cc-event-card' ) || false !== strpos( $content, 'cc-annual-banner__slide' ) ) {
			return cc_events_strip_unpictured_cards( $content );
		}
		return $content;
	},
	30
);

add_filter(
	'rest_post_dispatch',
	function ( $response, $server, $request ) {
		unset( $server );
		if ( ! $response instanceof WP_REST_Response || ! $request instanceof WP_REST_Request ) {
			return $response;
		}
		if ( 'GET' !== $request->get_method() ) {
			return $response;
		}
		$route = (string) $request->get_route();
		if ( 0 !== strpos( $route, '/eventonomy/v1/events' ) ) {
			return $response;
		}
		if ( is_user_logged_in() && current_user_can( 'edit_posts' ) && false !== strpos( (string) $request->get_header( 'referer' ), '/wp-admin/' ) ) {
			return $response;
		}
		$data = $response->get_data();
		if ( ! is_array( $data ) || empty( $data['items'] ) || ! is_array( $data['items'] ) ) {
			return $response;
		}
		$kept = array();
		foreach ( $data['items'] as $item ) {
			if ( cc_events_has_picture( $item ) ) {
				$kept[] = $item;
			}
		}
		$data['items'] = $kept;
		if ( isset( $data['total'] ) ) {
			$data['total'] = count( $kept );
		}
		$response->set_data( $data );
		return $response;
	},
	30,
	3
);

add_action(
	'template_redirect',
	function () {
		if ( is_admin() || ( ! is_front_page() && ! cc_events_is_map_view() ) ) {
			return;
		}
		if ( cc_events_is_map_view() ) {
			return;
		}
		ob_start( 'cc_events_strip_unpictured_cards' );
	},
	3
);

/**
 * The child theme treats every Events-page request as the archive, including
 * single events. Put the event back when that replacement has already run.
 *
 * @param string $content Page content.
 * @return string
 */
function cc_events_restore_single_event( $content ) {
	if ( ! cc_events_is_single_event() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( is_string( $content ) && false !== strpos( $content, 'evnm-single-event' ) ) {
		return $content;
	}
	return do_blocks( '<!-- wp:eventonomy/single-event {"align":"wide"} /-->' );
}
add_filter( 'the_content', 'cc_events_restore_single_event', 40 );

add_action(
	'template_redirect',
	function () {
		if ( is_page( 46575 ) || ! cc_events_is_map_view() ) {
			return;
		}
		ob_start( 'cc_events_append_map' );
	},
	2
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! cc_events_is_map_view() ) {
			return;
		}
		if ( class_exists( '\WBListora\Assets' ) ) {
			\WBListora\Assets::enqueue_leaflet( false );
		} else {
			wp_enqueue_style( 'leaflet', plugins_url( 'wb-listora/assets/vendor/leaflet.css' ), array(), '1.9.4' );
			wp_enqueue_script( 'leaflet', plugins_url( 'wb-listora/assets/vendor/leaflet.js' ), array(), '1.9.4', true );
		}
		wp_enqueue_style( 'cc-events-map', CC_EVENTS_URL . 'assets/events-layout.css', array( 'leaflet' ), CC_EVENTS_VERSION );
		wp_enqueue_script( 'cc-events-map', CC_EVENTS_URL . 'assets/events-map.js', array( 'leaflet' ), CC_EVENTS_VERSION, true );
	},
	140
);

/**
 * Eventonomy stores events in a custom table, so Rank Math cannot list them
 * as a post type. Add published public events to the Rank Math sitemap.
 *
 * @param array $providers Rank Math sitemap providers.
 * @return array
 */
function cc_events_register_rank_math_sitemap( $providers ) {
	if ( ! class_exists( 'CC_Events_Rank_Math_Sitemap_Provider' ) ) {
		return $providers;
	}
	$providers[] = new CC_Events_Rank_Math_Sitemap_Provider();
	return $providers;
}
add_filter( 'rank_math/sitemap/providers', 'cc_events_register_rank_math_sitemap' );

/**
 * Rank Math sitemap provider for published Eventonomy events.
 */
class CC_Events_Rank_Math_Sitemap_Provider {

	/**
	 * Sitemap type slug. Rank Math serves this as event-sitemap.xml.
	 *
	 * @var string
	 */
	private $type = 'event';

	/**
	 * Check if this provider builds the requested sitemap.
	 *
	 * @param string $type Sitemap type.
	 * @return bool
	 */
	public function handles_type( $type ) {
		return $this->type === $type;
	}

	/**
	 * Index entries for the event sitemap.
	 *
	 * @param int $max_entries URLs per sitemap page.
	 * @return array
	 */
	public function get_index_links( $max_entries ) {
		$total = $this->count_events();
		if ( $total < 1 ) {
			return array();
		}

		$max_entries = max( 1, (int) $max_entries );
		$pages       = (int) ceil( $total / $max_entries );
		$index       = array();
		$lastmod     = $this->latest_updated();

		for ( $page = 1; $page <= $pages; $page++ ) {
			$suffix  = ( 1 === $pages ) ? '' : (string) $page;
			$item    = array(
				'loc' => \RankMath\Sitemap\Router::get_base_url( $this->type . '-sitemap' . $suffix . '.xml' ),
			);
			if ( $lastmod ) {
				$item['lastmod'] = $lastmod;
			}
			$index[] = $item;
		}

		return $index;
	}

	/**
	 * Event URLs for one sitemap page.
	 *
	 * @param string $type         Sitemap type.
	 * @param int    $max_entries  URLs per sitemap page.
	 * @param int    $current_page Page number.
	 * @return array
	 */
	public function get_sitemap_links( $type, $max_entries, $current_page ) {
		if ( ! $this->handles_type( $type ) ) {
			return array();
		}

		$max_entries  = max( 1, (int) $max_entries );
		$current_page = max( 1, (int) $current_page );
		$offset       = ( $current_page - 1 ) * $max_entries;
		$rows         = $this->get_events( $max_entries, $offset );
		$links        = array();

		foreach ( $rows as $row ) {
			$slug = isset( $row->slug ) ? (string) $row->slug : '';
			if ( '' === $slug ) {
				continue;
			}
			$entry = array(
				'loc' => home_url( '/event/' . $slug . '/' ),
			);
			if ( ! empty( $row->updated_at ) && '0000-00-00 00:00:00' !== $row->updated_at ) {
				$entry['mod'] = $row->updated_at;
			}
			$links[] = $entry;
		}

		return $links;
	}

	/**
	 * Count published public events with a slug.
	 *
	 * @return int
	 */
	private function count_events() {
		global $wpdb;
		$table = $wpdb->prefix . 'evnm_events';
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'published' AND visibility = 'public' AND slug <> ''" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Latest event update timestamp.
	 *
	 * @return string
	 */
	private function latest_updated() {
		global $wpdb;
		$table = $wpdb->prefix . 'evnm_events';
		$value = $wpdb->get_var( "SELECT MAX(updated_at) FROM {$table} WHERE status = 'published' AND visibility = 'public' AND slug <> ''" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return is_string( $value ) ? $value : '';
	}

	/**
	 * Published public events for one sitemap page.
	 *
	 * @param int $limit  Page size.
	 * @param int $offset Offset.
	 * @return array
	 */
	private function get_events( $limit, $offset ) {
		global $wpdb;
		$table = $wpdb->prefix . 'evnm_events';
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT slug, updated_at FROM {$table} WHERE status = 'published' AND visibility = 'public' AND slug <> '' ORDER BY id ASC LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$limit,
				$offset
			)
		);
		return is_array( $rows ) ? $rows : array();
	}
}
