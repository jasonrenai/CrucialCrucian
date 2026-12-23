<?php
/**
 * Homepage event scroller: upcoming pictured events, large cards, text over image.
 *
 * @package Crucial_Crucian_Home
 */

defined( 'ABSPATH' ) || exit;

/**
 * Upcoming public events that have a real picture.
 *
 * Cruise-ship calls and port-call rows stay off this feed.
 *
 * @param int $limit Maximum events.
 * @return array<int, object>
 */
function cc_home_upcoming_pictured_events( $limit = 12 ) {
	global $wpdb;

	$limit = max( 1, (int) $limit );
	$table = $wpdb->prefix . 'evnm_events';
	$now   = gmdate( 'Y-m-d H:i:s' );

	$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
	if ( $found !== $table ) {
		return array();
	}

	$sql = "SELECT e.id, e.title, e.slug, e.settings, e.next_occurrence_utc, e.current_until_utc, e.excerpt
		FROM {$table} e
		WHERE e.status = 'published' AND e.visibility = 'public'
		AND e.excerpt NOT LIKE 'port-call:%'
		AND e.id NOT IN (
			SELECT tr.object_id FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
			WHERE tt.taxonomy IN ('evnm_event_tag','evnm_event_category') AND t.slug = 'cruise-ship'
		)
		AND (
			e.current_until_utc >= %s
			OR e.next_occurrence_utc >= %s
			OR ( e.current_until_utc IS NULL AND e.next_occurrence_utc IS NULL )
		)
		ORDER BY ( e.next_occurrence_utc IS NULL ), e.next_occurrence_utc ASC
		LIMIT 80";

	$rows = $wpdb->get_results( $wpdb->prepare( $sql, $now, $now ) );
	$kept = array();

	foreach ( $rows ? $rows : array() as $row ) {
		$image = cc_home_event_picture_url( $row );
		if ( '' === $image ) {
			continue;
		}
		$row->cc_image = $image;
		$kept[]        = $row;
		if ( count( $kept ) >= $limit ) {
			break;
		}
	}

	return $kept;
}

/**
 * Real picture URL for an event row.
 *
 * @param object $event Event row.
 * @return string
 */
function cc_home_event_picture_url( $event ) {
	if ( function_exists( 'cc_events_picture_url' ) ) {
		return (string) cc_events_picture_url( $event );
	}

	$settings = isset( $event->settings ) ? json_decode( (string) $event->settings, true ) : null;
	$image    = ( is_array( $settings ) && ! empty( $settings['image'] ) && is_string( $settings['image'] ) ) ? $settings['image'] : '';
	$image    = trim( $image );
	if ( '' === $image || false !== stripos( $image, 'placeholder' ) ) {
		return '';
	}
	return $image;
}

/**
 * Date label for a homepage event card.
 *
 * @param object $event Event row.
 * @return string
 */
function cc_home_event_when_label( $event ) {
	if ( function_exists( 'cc_future_event_when' ) ) {
		$label = (string) cc_future_event_when( $event );
		if ( '' !== $label ) {
			return $label;
		}
	}

	if ( empty( $event->next_occurrence_utc ) ) {
		return '';
	}

	$start_ts = strtotime( $event->next_occurrence_utc . ' UTC' );
	$end_ts   = ! empty( $event->current_until_utc ) ? strtotime( $event->current_until_utc . ' UTC' ) : $start_ts;
	if ( ! $start_ts ) {
		return '';
	}

	$start = wp_date( 'F j, Y', $start_ts );
	if ( wp_date( 'Y-m-d', $start_ts ) === wp_date( 'Y-m-d', $end_ts ) ) {
		return $start;
	}
	if ( wp_date( 'F Y', $start_ts ) === wp_date( 'F Y', $end_ts ) ) {
		return wp_date( 'F j', $start_ts ) . '–' . wp_date( 'j, Y', $end_ts );
	}
	return $start . ' – ' . wp_date( 'F j, Y', $end_ts );
}

/**
 * Short kicker above the event title.
 *
 * @param object $event Event row.
 * @return string
 */
function cc_home_event_kicker( $event ) {
	$now     = time();
	$start   = ! empty( $event->next_occurrence_utc ) ? strtotime( $event->next_occurrence_utc . ' UTC' ) : 0;
	$until   = ! empty( $event->current_until_utc ) ? strtotime( $event->current_until_utc . ' UTC' ) : 0;
	$excerpt = isset( $event->excerpt ) ? (string) $event->excerpt : '';

	if ( $start && $until && $start <= $now && $until >= $now ) {
		return __( 'Happening now', 'crucial-crucian-home' );
	}
	if ( 0 === strpos( $excerpt, 'annual-event:' ) ) {
		return __( 'Annual event', 'crucial-crucian-home' );
	}
	return __( 'Upcoming event', 'crucial-crucian-home' );
}

/**
 * Large horizontal event scroller for the homepage banner slot.
 *
 * @return string
 */
function cc_home_event_scroller() {
	$events = cc_home_upcoming_pictured_events( 12 );
	if ( ! $events ) {
		return '';
	}

	$home = untrailingslashit( home_url() );
	ob_start();
	?>
	<section class="cc-home-event-scroller" id="cc-home-event-scroller" aria-label="<?php echo esc_attr__( 'Upcoming events', 'crucial-crucian-home' ); ?>">
		<div class="cc-home-event-scroller__head">
			<h2 class="cc-home-event-scroller__title"><?php esc_html_e( 'Events', 'crucial-crucian-home' ); ?></h2>
			<div class="cc-home-row__tools">
				<button type="button" class="cc-home-row__btn" data-cc-home-scroll="prev" aria-label="<?php echo esc_attr__( 'Previous events', 'crucial-crucian-home' ); ?>">&#8592;</button>
				<button type="button" class="cc-home-row__btn" data-cc-home-scroll="next" aria-label="<?php echo esc_attr__( 'Next events', 'crucial-crucian-home' ); ?>">&#8594;</button>
				<a class="cc-home-row__all" href="<?php echo esc_url( $home . '/events/' ); ?>"><?php esc_html_e( 'View all', 'crucial-crucian-home' ); ?></a>
			</div>
		</div>
		<div class="cc-home-event-scroller__track">
			<?php foreach ( $events as $event ) : ?>
				<?php
				$url   = home_url( '/event/' . $event->slug . '/' );
				$when  = cc_home_event_when_label( $event );
				$title = (string) $event->title;
				?>
				<article class="cc-event-card cc-home-event-card">
					<a href="<?php echo esc_url( $url ); ?>">
						<img src="<?php echo esc_url( $event->cc_image ); ?>" alt="<?php echo esc_attr( $title ); ?>" />
						<span class="cc-home-event-card__shade" aria-hidden="true"></span>
						<span class="cc-home-event-card__copy">
							<span class="cc-home-event-card__kicker"><?php echo esc_html( cc_home_event_kicker( $event ) ); ?></span>
							<span class="cc-home-event-card__title"><?php echo esc_html( $title ); ?></span>
							<?php if ( $when ) : ?>
								<span class="cc-home-event-card__when"><?php echo esc_html( $when ); ?></span>
							<?php endif; ?>
						</span>
					</a>
				</article>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}
