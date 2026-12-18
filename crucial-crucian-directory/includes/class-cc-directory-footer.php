<?php
/**
 * Site footer: islands, areas, and shopping centers.
 *
 * @package Crucial_Crucian_Directory
 */

defined( 'ABSPATH' ) || exit;

/**
 * Footer renderer.
 */
class CC_Directory_Footer {

	/**
	 * Hook assets and markup on public pages.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render' ), 1 );
	}

	/**
	 * Enqueue footer styles.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( is_admin() ) {
			return;
		}
		wp_enqueue_style(
			'cc-directory-footer',
			CC_DIRECTORY_URL . 'assets/footer.css',
			array(),
			CC_DIRECTORY_VERSION
		);
	}

	/**
	 * Print the footer and move it into the theme footer element.
	 *
	 * @return void
	 */
	public static function render() {
		static $printed = false;
		if ( $printed || is_admin() ) {
			return;
		}
		$printed = true;

		echo self::markup( self::collect() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<script>(function(){var node=document.getElementById("cc-site-footer");var slot=document.querySelector("#page > footer, body > footer, footer");if(node&&slot&&slot!==node&&!slot.contains(node)){slot.appendChild(node);}})();</script>';
	}

	/**
	 * Gather links from the live directory.
	 *
	 * Locations are split into islands, areas, and shopping centers.
	 * A shopping center is omitted when its name repeats the area it sits in.
	 *
	 * @return array<string, mixed>
	 */
	public static function collect() {
		$locations = self::location_index();

		return array(
			'home'          => home_url( '/' ),
			'search_action' => self::listings_url(),
			'year'          => function_exists( 'current_time' ) ? current_time( 'Y' ) : gmdate( 'Y' ),
			'legal'         => self::legal_links(),
			'territories'   => self::territory_links( $locations ),
			'credit_url'    => 'https://spokencode.com/',
			'credit_logo'   => CC_DIRECTORY_URL . 'assets/spokencode-logo.png',
		);
	}

	/**
	 * Footer HTML.
	 *
	 * @param array<string, mixed> $data Footer data from collect().
	 * @return string
	 */
	public static function markup( $data ) {
		$home = isset( $data['home'] ) ? $data['home'] : '/';
		$year = isset( $data['year'] ) ? $data['year'] : gmdate( 'Y' );

		ob_start();
		echo '<div id="cc-site-footer" class="cc-foot">';
		echo '<div class="cc-foot__inner">';

		echo '<div class="cc-foot__top">';
		echo '<div class="cc-foot__brand">';
		echo '<a class="cc-foot__logo" href="' . esc_url( $home ) . '">Crucial Crucian</a>';
		echo '<p class="cc-foot__tagline">' . esc_html__( 'The directory for St. Croix and the Virgin Islands. Dining, beaches, lodging, shopping, and the places around them.', 'crucial-crucian-directory' ) . '</p>';
		echo '<form class="cc-foot__search" role="search" method="get" action="' . esc_url( $data['search_action'] ) . '">';
		echo '<label class="cc-foot__sr" for="cc-foot-keyword">' . esc_html__( 'Search listings', 'crucial-crucian-directory' ) . '</label>';
		echo '<input id="cc-foot-keyword" type="search" name="listora_keyword" placeholder="' . esc_attr__( 'Search listings', 'crucial-crucian-directory' ) . '" autocomplete="off">';
		echo '<button type="submit">' . esc_html__( 'Search', 'crucial-crucian-directory' ) . '</button>';
		echo '</form>';
		echo '</div>';
		echo '</div>';

		if ( ! empty( $data['territories'] ) ) {
			echo '<section class="cc-foot__section" aria-labelledby="cc-foot-islands">';
			echo '<h2 id="cc-foot-islands" class="cc-foot__heading">' . esc_html__( 'Islands', 'crucial-crucian-directory' ) . '</h2>';
			echo '<ul class="cc-foot__island-links">';
			foreach ( $data['territories'] as $territory ) {
				foreach ( $territory['islands'] as $island ) {
					echo '<li><a href="' . esc_url( $island['url'] ) . '">' . esc_html( $island['name'] ) . '</a></li>';
				}
			}
			echo '</ul>';
			echo '</section>';

			echo self::place_section( $data['territories'], 'areas', 'cc-foot-areas', __( 'Areas', 'crucial-crucian-directory' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo self::place_section( $data['territories'], 'shops', 'cc-foot-shopping', __( 'Shopping', 'crucial-crucian-directory' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo '</div>';

		echo '<div class="cc-foot__legal">';
		echo '<div class="cc-foot__legal-inner">';
		echo '<p>' . esc_html( sprintf( '© %s Crucial Crucian', $year ) ) . '</p>';
		if ( ! empty( $data['legal'] ) ) {
			echo '<ul class="cc-foot__legal-links">';
			foreach ( $data['legal'] as $item ) {
				echo '<li><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a></li>';
			}
			echo '</ul>';
		}
		$credit_url  = ! empty( $data['credit_url'] ) ? $data['credit_url'] : 'https://spokencode.com/';
		$credit_logo = isset( $data['credit_logo'] ) ? $data['credit_logo'] : '';
		if ( $credit_logo ) {
			echo '<a class="cc-foot__spokencode" href="' . esc_url( $credit_url ) . '" target="_blank" rel="noopener noreferrer">';
			echo '<img src="' . esc_url( $credit_logo ) . '" alt="' . esc_attr__( 'Spokencode', 'crucial-crucian-directory' ) . '" width="150" height="24">';
			echo '</a>';
		}
		echo '</div>';
		echo '</div>';

		echo '</div>';

		return ob_get_clean();
	}

	/**
	 * Areas or shopping centers, grouped by territory and island.
	 *
	 * @param array<int, array<string, mixed>> $territories Location tree.
	 * @param string                           $key         Island key: areas or shops.
	 * @param string                           $heading_id  Heading element id.
	 * @param string                           $title       Section title.
	 * @return string
	 */
	private static function place_section( $territories, $key, $heading_id, $title ) {
		$html = '<section class="cc-foot__section" aria-labelledby="' . esc_attr( $heading_id ) . '">';
		$html .= '<h2 id="' . esc_attr( $heading_id ) . '" class="cc-foot__heading">' . esc_html( $title ) . '</h2>';

		foreach ( $territories as $territory ) {
			$islands = array();
			foreach ( $territory['islands'] as $island ) {
				if ( ! empty( $island[ $key ] ) ) {
					$islands[] = $island;
				}
			}
			if ( ! $islands ) {
				continue;
			}

			$html .= '<div class="cc-foot__territory">';
			$html .= '<h3 class="cc-foot__territory-name"><a href="' . esc_url( $territory['url'] ) . '">' . esc_html( $territory['name'] ) . '</a></h3>';
			$html .= '<div class="cc-foot__islands">';
			foreach ( $islands as $island ) {
				$html .= '<div class="cc-foot__island">';
				$html .= '<h4 class="cc-foot__island-name"><a href="' . esc_url( $island['url'] ) . '">' . esc_html( $island['name'] ) . '</a></h4>';
				$html .= '<ul class="cc-foot__places">';
				foreach ( $island[ $key ] as $place ) {
					$html .= '<li><a href="' . esc_url( $place['url'] ) . '">' . esc_html( $place['name'] ) . '</a></li>';
				}
				$html .= '</ul></div>';
			}
			$html .= '</div></div>';
		}

		$html .= '</section>';
		return $html;
	}

	/**
	 * Directory, events, cruise schedules, and contact pages that exist on this site.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	

	/**
	 * Sign-in links.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	

	/**
	 * Policy pages.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function legal_links() {
		$items = array();
		$pages = array(
			'privacy-policy'   => __( 'Privacy policy', 'crucial-crucian-directory' ),
			'terms-of-service' => __( 'Terms of service', 'crucial-crucian-directory' ),
			'refund_returns'   => __( 'Refunds and returns', 'crucial-crucian-directory' ),
			'login'            => __( 'Login', 'crucial-crucian-directory' ),
			'register-2'       => __( 'Register', 'crucial-crucian-directory' ),
		);
		foreach ( $pages as $path => $label ) {
			$url = self::page_url( $path );
			if ( ! $url ) {
				continue;
			}
			$items[] = array(
				'name' => $label,
				'url'  => $url,
			);
		}
		return $items;
	}

	/**
	 * Territory, island, area, and shopping-center links.
	 *
	 * Shopping centers whose names match an area on the same island are left out,
	 * so King's Alley is not listed twice.
	 *
	 * @param array<string, array<string, mixed>> $index Location terms keyed by slug.
	 * @return array<int, array<string, mixed>>
	 */
	private static function territory_links( $index ) {
		if ( ! function_exists( 'cc_directory_location_tree' ) ) {
			return array();
		}

		$territories = array();
		foreach ( cc_directory_location_tree() as $territory ) {
			$islands = array();
			foreach ( $territory['islands'] as $island ) {
				$areas      = array();
				$area_names = array();
				foreach ( $island['neighborhoods'] as $neighborhood ) {
					$area                    = self::location_item( $neighborhood, $index );
					$areas[]                 = $area;
					$area_names[ self::place_key( $area['name'] ) ] = true;
				}

				$shops = array();
				foreach ( $island['shopping'] as $center ) {
					$shop = self::location_item( $center, $index );
					if ( isset( $area_names[ self::place_key( $shop['name'] ) ] ) ) {
						continue;
					}
					$shops[] = $shop;
				}

				usort( $areas, array( __CLASS__, 'sort_by_name' ) );
				usort( $shops, array( __CLASS__, 'sort_by_name' ) );

				$island_item          = self::location_item( $island, $index );
				$island_item['areas'] = $areas;
				$island_item['shops'] = $shops;
				$islands[]            = $island_item;
			}

			usort( $islands, array( __CLASS__, 'sort_by_name' ) );

			$territory_item            = self::location_item( $territory, $index );
			$territory_item['islands'] = $islands;
			$territories[]             = $territory_item;
		}

		return $territories;
	}

	/**
	 * Alphabetical order for footer lists.
	 *
	 * @param array<string, mixed> $a First item.
	 * @param array<string, mixed> $b Second item.
	 * @return int
	 */
	private static function sort_by_name( $a, $b ) {
		return strcasecmp( (string) $a['name'], (string) $b['name'] );
	}

	/**
	 * Compare place names without case or apostrophes.
	 *
	 * @param string $name Place name.
	 * @return string
	 */
	private static function place_key( $name ) {
		$name = strtolower( (string) $name );
		$name = str_replace( array( "'", '’' ), '', $name );
		$name = preg_replace( '/\s+/', ' ', $name );
		return trim( (string) $name );
	}

	/**
	 * @param array<string, mixed>                $node  Tree node with name and slug.
	 * @param array<string, array<string, mixed>> $index Live terms.
	 * @return array<string, mixed>
	 */
	private static function location_item( $node, $index ) {
		$slug = $node['slug'];
		if ( isset( $index[ $slug ] ) ) {
			return array(
				'name'  => $index[ $slug ]['name'],
				'url'   => $index[ $slug ]['url'],
				'count' => (int) $index[ $slug ]['count'],
			);
		}
		return array(
			'name'  => $node['name'],
			'url'   => home_url( '/listing-location/' . rawurlencode( $slug ) . '/' ),
			'count' => 0,
		);
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private static function location_index() {
		$index = array();
		if ( ! taxonomy_exists( 'listora_listing_location' ) ) {
			return $index;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => 'listora_listing_location',
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) ) {
			return $index;
		}
		foreach ( $terms as $term ) {
			$url = get_term_link( $term );
			if ( is_wp_error( $url ) ) {
				continue;
			}
			$index[ $term->slug ] = array(
				'name'  => $term->name,
				'url'   => $url,
				'count' => (int) $term->count,
			);
		}
		return $index;
	}

	/**
	 * @param string $path Page slug.
	 * @return string
	 */
	private static function page_url( $path ) {
		$page = get_page_by_path( $path );
		if ( ! $page || 'publish' !== $page->post_status ) {
			return '';
		}
		$url = get_permalink( $page );
		return is_string( $url ) ? $url : '';
	}

	/**
	 * @return string
	 */
	private static function listings_url() {
		if ( function_exists( 'get_post_type_archive_link' ) ) {
			$url = get_post_type_archive_link( 'listora_listing' );
			if ( is_string( $url ) && $url ) {
				return $url;
			}
		}
		return home_url( '/listings/' );
	}
}
