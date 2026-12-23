<?php
/**
 * Plugin Name: Crucial Crucian Events
 * Description: Events browse uses the same split map layout as the listing archives.
 * Version: 1.0.4
 * Author: Crucial Crucian
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Crucial_Crucian_Events
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CC_EVENTS_VERSION', '1.0.4' );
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
	if ( ! is_tax( 'evnm_event_category' ) ) {
		return false;
	}
	$term = get_queried_object();
	return $term && isset( $term->slug ) && 'cruise-ship' !== $term->slug;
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

	$sql = "SELECT e.id, e.title, e.slug, e.lat, e.lng, e.venue, e.city, v.slug AS venue_slug, v.lat AS venue_lat, v.lng AS venue_lng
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

	$sql     .= ' ORDER BY ( e.next_occurrence_utc IS NULL ), e.next_occurrence_utc ASC LIMIT 48';
	$rows     = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
	$fallback = cc_events_venue_fallbacks();
	$points   = array();

	foreach ( $rows ? $rows : array() as $row ) {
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
 * Append the map after the events browse markup.
 *
 * @param string $html Page HTML or content.
 * @return string
 */
function cc_events_append_map( $html ) {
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
