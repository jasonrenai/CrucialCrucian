<?php
/**
 * Cruise Ships archive: port calls, filtered by port.
 *
 * @package Crucial_Crucian_Cruise
 */

defined( 'ABSPATH' ) || exit;

/**
 * Replaces the port listings on the Cruise Ships page.
 */
class CC_Cruise {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'replace_content' ), 40 );
		add_filter( 'render_block', array( __CLASS__, 'append_port_listing' ), 20, 2 );
		add_filter( 'render_block', array( __CLASS__, 'hide_listing_blocks' ), 20, 2 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'document_title_parts', array( __CLASS__, 'title' ) );
		add_filter( 'pre_get_document_title', array( __CLASS__, 'document_title' ), 20 );
		add_filter( 'rank_math/frontend/title', array( __CLASS__, 'document_title' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 150 );
		add_action( 'init', array( __CLASS__, 'disable_cruise_rsvp' ), 40 );
	}

	/**
	 * Cruise ship calls are port schedules, so they take no RSVP.
	 *
	 * @return void
	 */
	public static function disable_cruise_rsvp() {
		global $wpdb;
		$table = $wpdb->prefix . 'evnm_events';
		$rows  = $wpdb->get_results( "SELECT id, settings FROM {$table} WHERE excerpt LIKE 'port-call:%' AND ( settings IS NULL OR settings NOT LIKE '%\"registration_mode\":\"none\"%' )" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! is_array( $rows ) ) {
			return;
		}
		foreach ( $rows as $row ) {
			$next = cc_cruise_settings_without_rsvp( $row->settings );
			if ( $next === (string) $row->settings ) {
				continue;
			}
			$wpdb->update(
				$table,
				array( 'settings' => $next ),
				array( 'id' => (int) $row->id ),
				array( '%s' ),
				array( '%d' )
			);
		}
	}

	/**
	 * Whether this request is the Cruise Ships page.
	 *
	 * @return bool
	 */
	public static function is_page() {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
		return 'listing-feature/cruise-ship' === trim( $path, '/' );
	}

	/**
	 * Page title.
	 *
	 * @param array<string, string> $parts Title parts.
	 * @return array<string, string>
	 */
	public static function title( $parts ) {
		if ( self::is_page() ) {
			$parts['title'] = __( 'Cruise Ships', 'crucial-crucian-cruise' );
		}
		return $parts;
	}

	/**
	 * Browser title. Rank Math otherwise keeps the directory title.
	 *
	 * @param string $title Current title.
	 * @return string
	 */
	public static function document_title( $title ) {
		if ( ! self::is_page() ) {
			return $title;
		}
		return __( 'Cruise Ships', 'crucial-crucian-cruise' ) . ' - ' . get_bloginfo( 'name' );
	}

	/**
	 * Mark cruise ship event pages so the port column can sit beside the event.
	 *
	 * @param array<int, string> $classes Body classes.
	 * @return array<int, string>
	 */
	public static function body_class( $classes ) {
		if ( self::current_call() ) {
			$classes[] = 'cc-cruise-event';
		}
		return $classes;
	}

	/**
	 * Styles for the calendar and the port column.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( ! self::is_page() && ! self::current_call() ) {
			return;
		}
		wp_enqueue_style(
			'cc-cruise',
			plugins_url( 'assets/cruise.css', CC_CRUISE_FILE ),
			array(),
			CC_CRUISE_VERSION
		);
	}

	/**
	 * Drop Listora listing blocks if they render through the block API.
	 *
	 * @param string $html  Block HTML.
	 * @param array  $block Block data.
	 * @return string
	 */
	public static function hide_listing_blocks( $html, $block ) {
		if ( ! self::is_page() ) {
			return $html;
		}
		$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
		if ( in_array( $name, array( 'listora/listing-search', 'listora/listing-map', 'listora/listing-grid', 'listora/listing-card' ), true ) ) {
			return '';
		}
		return $html;
	}

	/**
	 * Put the matching port listing in place of a cruise event's blank image.
	 *
	 * @param string $html  Block HTML.
	 * @param array  $block Block data.
	 * @return string
	 */
	public static function append_port_listing( $html, $block ) {
		$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
		if ( 'eventonomy/single-event' !== $name || ! is_string( $html ) || false !== strpos( $html, 'cc-cruise-port' ) ) {
			return $html;
		}
		$call = self::current_call();
		if ( ! $call ) {
			return $html;
		}
		$port = self::port_listing_html( $call, true );
		if ( '' === $port ) {
			return $html;
		}
		$replaced = preg_replace(
			'#<div class="evnm-single-event__media[^"]*evnm-single-event__media--plate"[^>]*>.*?</div>#s',
			$port,
			$html,
			1,
			$count
		);
		if ( $count && is_string( $replaced ) ) {
			return $replaced;
		}
		return $html . self::port_listing_html( $call );
	}

	/**
	 * Replace the port directory with the call calendar.
	 *
	 * @param string $content Page content.
	 * @return string
	 */
	public static function replace_content( $content ) {
		if ( ! self::is_page() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		return self::page_html();
	}

	/**
	 * Filters, month navigation, and the call calendar.
	 *
	 * @return string
	 */
	public static function page_html() {
		$port  = cc_cruise_selected_port( isset( $_GET['port'] ) ? sanitize_text_field( wp_unslash( $_GET['port'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$month = self::selected_month( isset( $_GET['cruise_month'] ) ? sanitize_text_field( wp_unslash( $_GET['cruise_month'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$rows  = self::query_month( $port, $month );
		$by_day = self::group_by_day( $rows );

		ob_start();
		?>
		<section class="cc-cruise" aria-label="<?php esc_attr_e( 'Cruise ship calls', 'crucial-crucian-cruise' ); ?>">
			<h1 class="cc-cruise__title"><?php esc_html_e( 'Cruise Ships', 'crucial-crucian-cruise' ); ?></h1>
			<nav class="cc-cruise__filters" aria-label="<?php esc_attr_e( 'Filter by port', 'crucial-crucian-cruise' ); ?>">
				<?php self::filter_link( '', __( 'All ports', 'crucial-crucian-cruise' ), $port, $month ); ?>
				<?php foreach ( cc_cruise_ports() as $slug => $info ) : ?>
					<?php self::filter_link( $slug, $info['label'], $port, $month ); ?>
				<?php endforeach; ?>
			</nav>
			<div class="cc-cruise__toolbar">
				<p class="cc-cruise__count">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of port calls in the selected month. */
							_n( '%d call this month', '%d calls this month', count( $rows ), 'crucial-crucian-cruise' ),
							count( $rows )
						)
					);
					?>
				</p>
				<nav class="cc-cruise__months" aria-label="<?php esc_attr_e( 'Cruise ship months', 'crucial-crucian-cruise' ); ?>">
					<a href="<?php echo esc_url( self::page_url( $port, self::shift_month( $month, -1 ) ) ); ?>"><?php esc_html_e( 'Previous month', 'crucial-crucian-cruise' ); ?></a>
					<strong><?php echo esc_html( self::month_label( $month ) ); ?></strong>
					<a href="<?php echo esc_url( self::page_url( $port, self::shift_month( $month, 1 ) ) ); ?>"><?php esc_html_e( 'Next month', 'crucial-crucian-cruise' ); ?></a>
				</nav>
			</div>
			<?php if ( ! $rows ) : ?>
				<p class="cc-cruise__empty"><?php esc_html_e( 'No cruise ship calls this month.', 'crucial-crucian-cruise' ); ?></p>
			<?php endif; ?>
			<?php echo self::calendar_html( $month, $by_day ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo self::agenda_html( $by_day ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</section>
		<?php
		return ob_get_clean();
	}

	/**
	 * One port filter.
	 *
	 * @param string $slug    Port slug, empty for all.
	 * @param string $label   Visible label.
	 * @param string $current Selected slug.
	 * @param string $month   Selected month.
	 * @return void
	 */
	private static function filter_link( $slug, $label, $current, $month ) {
		$url   = self::page_url( $slug, $month );
		$class = 'cc-cruise__filter' . ( $slug === $current ? ' is-current' : '' );
		echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . ( $slug === $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}

	/**
	 * Cruise Ships URL for a port and month.
	 *
	 * @param string $port  Port slug.
	 * @param string $month Month as YYYY-MM.
	 * @return string
	 */
	private static function page_url( $port, $month ) {
		$args = array();
		if ( '' !== $port ) {
			$args['port'] = $port;
		}
		if ( $month !== wp_date( 'Y-m' ) ) {
			$args['cruise_month'] = $month;
		}
		return add_query_arg( $args, home_url( '/listing-feature/cruise-ship/' ) );
	}

	/**
	 * Month to display, defaulting to the current month.
	 *
	 * @param string $raw Query value.
	 * @return string
	 */
	private static function selected_month( $raw ) {
		if ( preg_match( '/^\d{4}-\d{2}$/', $raw ) ) {
			$stamp = strtotime( $raw . '-01 00:00:00' );
			if ( $stamp ) {
				return $raw;
			}
		}
		return wp_date( 'Y-m' );
	}

	/**
	 * Adjacent month.
	 *
	 * @param string $month Month as YYYY-MM.
	 * @param int    $delta Months to add.
	 * @return string
	 */
	private static function shift_month( $month, $delta ) {
		$date = new DateTimeImmutable( $month . '-01', wp_timezone() );
		return $date->modify( ( $delta >= 0 ? '+' : '' ) . (int) $delta . ' month' )->format( 'Y-m' );
	}

	/**
	 * Visible month name.
	 *
	 * @param string $month Month as YYYY-MM.
	 * @return string
	 */
	private static function month_label( $month ) {
		$date = new DateTimeImmutable( $month . '-01', wp_timezone() );
		return wp_date( 'F Y', $date->getTimestamp() );
	}

	/**
	 * Published public port calls that arrive in the selected month.
	 *
	 * @param string $port  Port slug.
	 * @param string $month Month as YYYY-MM.
	 * @return array<int, object>
	 */
	private static function query_month( $port, $month ) {
		global $wpdb;
		$table = $wpdb->prefix . 'evnm_events';
		$start = new DateTimeImmutable( $month . '-01 00:00:00', wp_timezone() );
		$end   = $start->modify( 'first day of next month' );
		$where = "status = 'published' AND visibility = 'public' AND excerpt LIKE %s AND next_occurrence_utc >= %s AND next_occurrence_utc < %s";
		$args  = array(
			$wpdb->esc_like( 'port-call:' ) . '%',
			$start->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
			$end->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
		);
		$venue = cc_cruise_port_venue_id( $port );
		if ( $venue ) {
			$where .= ' AND venue_id = %d';
			$args[] = $venue;
		}
		$sql  = "SELECT id, title, slug, next_occurrence_utc, current_until_utc, venue, city, venue_id
			FROM {$table}
			WHERE {$where}
			ORDER BY next_occurrence_utc ASC, id ASC";
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Calls keyed by local arrival date.
	 *
	 * @param array<int, object> $rows Event rows.
	 * @return array<string, array<int, object>>
	 */
	private static function group_by_day( $rows ) {
		$days = array();
		foreach ( $rows as $event ) {
			if ( empty( $event->next_occurrence_utc ) ) {
				continue;
			}
			$key = wp_date( 'Y-m-d', strtotime( $event->next_occurrence_utc . ' UTC' ) );
			if ( ! isset( $days[ $key ] ) ) {
				$days[ $key ] = array();
			}
			$days[ $key ][] = $event;
		}
		return $days;
	}

	/**
	 * Desktop month grid.
	 *
	 * @param string                              $month  Month as YYYY-MM.
	 * @param array<string, array<int, object>>   $by_day Calls by date.
	 * @return string
	 */
	private static function calendar_html( $month, $by_day ) {
		$start    = new DateTimeImmutable( $month . '-01', wp_timezone() );
		$days     = (int) $start->format( 't' );
		$lead     = (int) $start->format( 'w' );
		$today    = wp_date( 'Y-m-d' );
		$weekdays = array( 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' );
		ob_start();
		?>
		<div class="cc-cruise__calendar" role="grid" aria-label="<?php echo esc_attr( self::month_label( $month ) ); ?>">
			<?php foreach ( $weekdays as $weekday ) : ?>
				<div class="cc-cruise__weekday" role="columnheader"><?php echo esc_html( $weekday ); ?></div>
			<?php endforeach; ?>
			<?php for ( $i = 0; $i < $lead; $i++ ) : ?>
				<div class="cc-cruise__day is-empty" role="gridcell"></div>
			<?php endfor; ?>
			<?php for ( $day = 1; $day <= $days; $day++ ) : ?>
				<?php
				$key   = $month . '-' . str_pad( (string) $day, 2, '0', STR_PAD_LEFT );
				$calls = isset( $by_day[ $key ] ) ? $by_day[ $key ] : array();
				$class = 'cc-cruise__day' . ( $key === $today ? ' is-today' : '' ) . ( $calls ? ' has-calls' : '' );
				?>
				<div class="<?php echo esc_attr( $class ); ?>" role="gridcell">
					<span class="cc-cruise__date"><?php echo esc_html( (string) $day ); ?></span>
					<?php foreach ( $calls as $event ) : ?>
						<?php echo self::call_link( $event ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endforeach; ?>
				</div>
			<?php endfor; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Phone agenda for the same month.
	 *
	 * @param array<string, array<int, object>> $by_day Calls by date.
	 * @return string
	 */
	private static function agenda_html( $by_day ) {
		if ( ! $by_day ) {
			return '';
		}
		ob_start();
		?>
		<ol class="cc-cruise__agenda">
			<?php foreach ( $by_day as $key => $calls ) : ?>
				<li class="cc-cruise__agenda-day">
					<h2><?php echo esc_html( wp_date( 'D, M j', strtotime( $key . ' 12:00:00' ) ) ); ?></h2>
					<?php foreach ( $calls as $event ) : ?>
						<?php echo self::call_link( $event, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endforeach; ?>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php
		return ob_get_clean();
	}

	/**
	 * One call link.
	 *
	 * @param object $event Event row.
	 * @param bool   $show_port Whether to include the port name.
	 * @return string
	 */
	private static function call_link( $event, $show_port = false ) {
		$url  = home_url( '/event/' . $event->slug . '/' );
		$when = self::when_parts( $event );
		$place = self::place_label( $event );
		ob_start();
		?>
		<a class="cc-cruise__call" href="<?php echo esc_url( $url ); ?>">
			<span class="cc-cruise__time"><?php echo esc_html( $when['time'] ); ?></span>
			<span class="cc-cruise__name"><?php echo esc_html( $event->title ); ?></span>
			<?php if ( $show_port && $place ) : ?>
				<span class="cc-cruise__port"><?php echo esc_html( $place ); ?></span>
			<?php endif; ?>
		</a>
		<?php
		return ob_get_clean();
	}

	/**
	 * Arrival and departure in the site timezone.
	 *
	 * @param object $event Event row.
	 * @return array{day: string, time: string}
	 */
	private static function when_parts( $event ) {
		if ( empty( $event->next_occurrence_utc ) ) {
			return array(
				'day'  => '',
				'time' => '',
			);
		}
		$start = strtotime( $event->next_occurrence_utc . ' UTC' );
		$end   = ! empty( $event->current_until_utc ) ? strtotime( $event->current_until_utc . ' UTC' ) : $start;
		$from  = wp_date( 'g:i a', $start );
		$to    = wp_date( 'g:i a', $end );
		$time  = $from . ' – ' . $to;
		if ( wp_date( 'Y-m-d', $start ) !== wp_date( 'Y-m-d', $end ) ) {
			$time = $from . ' – ' . wp_date( 'D, M j', $end ) . ' ' . $to;
		}
		return array(
			'day'  => wp_date( 'D, M j, Y', $start ),
			'time' => $time,
		);
	}

	/**
	 * Port name from the stored venue.
	 *
	 * @param object $event Event row.
	 * @return string
	 */
	private static function place_label( $event ) {
		$venue = json_decode( (string) $event->venue, true );
		if ( is_array( $venue ) && ! empty( $venue['name'] ) ) {
			return (string) $venue['name'];
		}
		return ! empty( $event->city ) ? (string) $event->city : '';
	}

	/**
	 * Current cruise ship event, when this request is one.
	 *
	 * @return object|null
	 */
	private static function current_call() {
		static $loaded = false;
		static $call   = null;
		if ( $loaded ) {
			return $call;
		}
		$loaded = true;
		if ( ! self::is_single_event() ) {
			return null;
		}
		global $wpdb;
		$table = $wpdb->prefix . 'evnm_events';
		$id    = (int) get_query_var( 'evnm_event_id' );
		$slug  = get_query_var( 'evnm_event_slug' );
		if ( $id > 0 ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, title, slug, venue_id, venue, city, excerpt FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} elseif ( is_string( $slug ) && '' !== $slug ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, title, slug, venue_id, venue, city, excerpt FROM {$table} WHERE slug = %s", $slug ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$row = null;
		}
		if ( ! $row || 0 !== strpos( (string) $row->excerpt, 'port-call:' ) ) {
			return null;
		}
		if ( ! cc_cruise_port_for_venue( (int) $row->venue_id ) ) {
			return null;
		}
		$call = $row;
		return $call;
	}

	/**
	 * Whether Eventonomy is rendering a single event.
	 *
	 * @return bool
	 */
	private static function is_single_event() {
		if ( class_exists( '\Eventonomy\Frontend\EventPermalinks' ) && \Eventonomy\Frontend\EventPermalinks::is_virtual() ) {
			return true;
		}
		$slug = get_query_var( 'evnm_event_slug' );
		return ( is_string( $slug ) && '' !== $slug ) || (int) get_query_var( 'evnm_event_id' ) > 0;
	}

	/**
	 * Port listing card for the event's dock.
	 *
	 * @param object $call  Event row.
	 * @param bool   $media Whether the card replaces the event image placeholder.
	 * @return string
	 */
	private static function port_listing_html( $call, $media = false ) {
		$port = cc_cruise_port_for_venue( (int) $call->venue_id );
		if ( ! $port ) {
			return '';
		}
		$listing_id = (int) $port['listing_id'];
		$listing    = get_post( $listing_id );
		if ( ! $listing || 'publish' !== $listing->post_status ) {
			return '';
		}
		$url   = get_permalink( $listing_id );
		$image = get_the_post_thumbnail_url( $listing_id, 'medium_large' );
		ob_start();
		?>
		<aside class="cc-cruise-port<?php echo $media ? ' cc-cruise-port--media' : ''; ?>" aria-label="<?php esc_attr_e( 'Port listing', 'crucial-crucian-cruise' ); ?>">
			<a class="cc-cruise-port__card" href="<?php echo esc_url( $url ); ?>">
				<?php if ( $image ) : ?>
					<img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( get_the_title( $listing_id ) ); ?>">
				<?php endif; ?>
				<span class="cc-cruise-port__kicker"><?php echo esc_html( $port['label'] ); ?></span>
				<strong class="cc-cruise-port__title"><?php echo esc_html( get_the_title( $listing_id ) ); ?></strong>
				<span class="cc-cruise-port__place"><?php echo esc_html( $port['place'] ); ?></span>
			</a>
		</aside>
		<?php
		return ob_get_clean();
	}
}
