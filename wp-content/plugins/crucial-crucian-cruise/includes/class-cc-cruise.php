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

	const PER_PAGE = 30;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'replace_content' ), 40 );
		add_filter( 'render_block', array( __CLASS__, 'hide_listing_blocks' ), 20, 2 );
		add_filter( 'document_title_parts', array( __CLASS__, 'title' ) );
		add_filter( 'pre_get_document_title', array( __CLASS__, 'document_title' ), 20 );
		add_filter( 'rank_math/frontend/title', array( __CLASS__, 'document_title' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 150 );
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
	 * Styles for the call list.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( ! self::is_page() ) {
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
	 * Replace the port directory with the call list.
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
	 * Filters, calls, and pagination.
	 *
	 * @return string
	 */
	public static function page_html() {
		$port  = cc_cruise_selected_port( isset( $_GET['port'] ) ? sanitize_text_field( wp_unslash( $_GET['port'] ) ) : '' );
		$page  = isset( $_GET['cruise_page'] ) ? max( 1, (int) $_GET['cruise_page'] ) : 1;
		$query = self::query_calls( $port, $page );
		$pages = max( 1, (int) ceil( $query['total'] / self::PER_PAGE ) );
		if ( $page > $pages ) {
			$page  = $pages;
			$query = self::query_calls( $port, $page );
		}

		ob_start();
		?>
		<section class="cc-cruise" aria-label="<?php esc_attr_e( 'Cruise ship calls', 'crucial-crucian-cruise' ); ?>">
			<h1 class="cc-cruise__title"><?php esc_html_e( 'Cruise Ships', 'crucial-crucian-cruise' ); ?></h1>
			<nav class="cc-cruise__filters" aria-label="<?php esc_attr_e( 'Filter by port', 'crucial-crucian-cruise' ); ?>">
				<?php self::filter_link( '', __( 'All ports', 'crucial-crucian-cruise' ), $port ); ?>
				<?php foreach ( cc_cruise_ports() as $slug => $info ) : ?>
					<?php self::filter_link( $slug, $info['label'], $port ); ?>
				<?php endforeach; ?>
			</nav>
			<p class="cc-cruise__count">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: number of upcoming port calls. */
						_n( '%d upcoming call', '%d upcoming calls', $query['total'], 'crucial-crucian-cruise' ),
						$query['total']
					)
				);
				?>
			</p>
			<?php if ( ! $query['rows'] ) : ?>
				<p class="cc-cruise__empty"><?php esc_html_e( 'No cruise ship calls to show.', 'crucial-crucian-cruise' ); ?></p>
			<?php else : ?>
				<ol class="cc-cruise__list">
					<?php foreach ( $query['rows'] as $event ) : ?>
						<?php echo self::call_html( $event ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
			<?php if ( $pages > 1 ) : ?>
				<nav class="cc-cruise__pages" aria-label="<?php esc_attr_e( 'Cruise ship pages', 'crucial-crucian-cruise' ); ?>">
					<?php if ( $page > 1 ) : ?>
						<a href="<?php echo esc_url( self::page_url( $port, $page - 1 ) ); ?>"><?php esc_html_e( 'Previous', 'crucial-crucian-cruise' ); ?></a>
					<?php endif; ?>
					<span><?php echo esc_html( sprintf( /* translators: 1: current page, 2: total pages. */ __( 'Page %1$d of %2$d', 'crucial-crucian-cruise' ), $page, $pages ) ); ?></span>
					<?php if ( $page < $pages ) : ?>
						<a href="<?php echo esc_url( self::page_url( $port, $page + 1 ) ); ?>"><?php esc_html_e( 'Next', 'crucial-crucian-cruise' ); ?></a>
					<?php endif; ?>
				</nav>
			<?php endif; ?>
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
	 * @return void
	 */
	private static function filter_link( $slug, $label, $current ) {
		$url   = self::page_url( $slug, 1 );
		$class = 'cc-cruise__filter' . ( $slug === $current ? ' is-current' : '' );
		echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . ( $slug === $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}

	/**
	 * Cruise Ships URL for a port and page.
	 *
	 * @param string $port Port slug.
	 * @param int    $page Page number.
	 * @return string
	 */
	private static function page_url( $port, $page ) {
		$args = array();
		if ( '' !== $port ) {
			$args['port'] = $port;
		}
		if ( $page > 1 ) {
			$args['cruise_page'] = (int) $page;
		}
		return add_query_arg( $args, home_url( '/listing-feature/cruise-ship/' ) );
	}

	/**
	 * Upcoming published port calls.
	 *
	 * @param string $port Port slug.
	 * @param int    $page Page number.
	 * @return array{total: int, rows: array<int, object>}
	 */
	private static function query_calls( $port, $page ) {
		global $wpdb;
		$table = $wpdb->prefix . 'evnm_events';
		$now   = gmdate( 'Y-m-d H:i:s' );
		$where = "status = 'published' AND visibility = 'public' AND excerpt LIKE %s AND current_until_utc >= %s";
		$args  = array( $wpdb->esc_like( 'port-call:' ) . '%', $now );
		$venue = cc_cruise_port_venue_id( $port );
		if ( $venue ) {
			$where .= ' AND venue_id = %d';
			$args[] = $venue;
		}
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$where}", $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$offset = ( max( 1, (int) $page ) - 1 ) * self::PER_PAGE;
		$sql    = "SELECT id, title, slug, next_occurrence_utc, current_until_utc, venue, city
			FROM {$table}
			WHERE {$where}
			ORDER BY next_occurrence_utc ASC, id ASC
			LIMIT %d OFFSET %d";
		$rows   = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $args, array( self::PER_PAGE, $offset ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return array(
			'total' => $total,
			'rows'  => is_array( $rows ) ? $rows : array(),
		);
	}

	/**
	 * One call in the list.
	 *
	 * @param object $event Event row.
	 * @return string
	 */
	private static function call_html( $event ) {
		$url   = home_url( '/event/' . $event->slug . '/' );
		$when  = self::when_parts( $event );
		$place = self::place_label( $event );
		ob_start();
		?>
		<li class="cc-cruise__call">
			<a class="cc-cruise__link" href="<?php echo esc_url( $url ); ?>">
				<span class="cc-cruise__when">
					<span class="cc-cruise__day"><?php echo esc_html( $when['day'] ); ?></span>
					<span class="cc-cruise__time"><?php echo esc_html( $when['time'] ); ?></span>
				</span>
				<span class="cc-cruise__name"><?php echo esc_html( $event->title ); ?></span>
				<?php if ( $place ) : ?>
					<span class="cc-cruise__port"><?php echo esc_html( $place ); ?></span>
				<?php endif; ?>
			</a>
		</li>
		<?php
		return ob_get_clean();
	}

	/**
	 * Arrival and departure in the site timezone.
	 *
	 * @param object $event Event row.
	 * @return string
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
}
