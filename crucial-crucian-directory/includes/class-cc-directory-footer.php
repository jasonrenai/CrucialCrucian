<?php
/**
 * Site footer: categories with listings, the location tree, and listing icons.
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
	 * Categories are limited to terms that have listings. Locations are the
	 * directory tree: territory, island, neighborhood, and shopping center.
	 *
	 * @return array<string, mixed>
	 */
	public static function collect() {
		$locations = self::location_index();

		return array(
			'home'          => home_url( '/' ),
			'search_action' => self::listings_url(),
			'year'          => function_exists( 'current_time' ) ? current_time( 'Y' ) : gmdate( 'Y' ),
			'types'         => self::type_links(),
			'categories'    => self::category_links(),
			'explore'       => self::explore_links(),
			'account'       => self::account_links(),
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
		echo self::link_column( __( 'Explore', 'crucial-crucian-directory' ), isset( $data['explore'] ) ? $data['explore'] : array() );
		echo self::link_column( __( 'Account', 'crucial-crucian-directory' ), isset( $data['account'] ) ? $data['account'] : array() );
		echo '</div>';

		if ( ! empty( $data['types'] ) ) {
			echo '<section class="cc-foot__section" aria-labelledby="cc-foot-types">';
			echo '<h2 id="cc-foot-types" class="cc-foot__heading">' . esc_html__( 'Listing types', 'crucial-crucian-directory' ) . '</h2>';
			echo '<ul class="cc-foot__types">';
			foreach ( $data['types'] as $item ) {
				echo '<li>' . self::chip( $item, 'cc-foot__type' ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</ul>';
			echo '</section>';
		}

		if ( ! empty( $data['categories'] ) ) {
			echo '<section class="cc-foot__section" aria-labelledby="cc-foot-categories">';
			echo '<h2 id="cc-foot-categories" class="cc-foot__heading">' . esc_html__( 'Categories', 'crucial-crucian-directory' ) . '</h2>';
			echo '<ul class="cc-foot__cats">';
			foreach ( $data['categories'] as $item ) {
				echo '<li>' . self::chip( $item, 'cc-foot__cat' ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</ul>';
			echo '</section>';
		}

		if ( ! empty( $data['territories'] ) ) {
			echo '<section class="cc-foot__section" aria-labelledby="cc-foot-locations">';
			echo '<h2 id="cc-foot-locations" class="cc-foot__heading">' . esc_html__( 'Locations', 'crucial-crucian-directory' ) . '</h2>';
			echo '<p class="cc-foot__note">' . esc_html__( 'Every island, neighborhood, and shopping district in the directory.', 'crucial-crucian-directory' ) . '</p>';
			foreach ( $data['territories'] as $territory ) {
				echo '<div class="cc-foot__territory">';
				echo '<h3 class="cc-foot__territory-name"><a href="' . esc_url( $territory['url'] ) . '">' . esc_html( $territory['name'] ) . '</a></h3>';
				echo '<div class="cc-foot__islands">';
				foreach ( $territory['islands'] as $island ) {
					echo '<div class="cc-foot__island">';
					echo '<h4 class="cc-foot__island-name"><a href="' . esc_url( $island['url'] ) . '">' . esc_html( $island['name'] ) . '</a>';
					echo self::count_html( isset( $island['count'] ) ? $island['count'] : 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo '</h4>';
					echo '<ul class="cc-foot__places">';
					foreach ( $island['places'] as $place ) {
						echo '<li>';
						echo '<a href="' . esc_url( $place['url'] ) . '">' . esc_html( $place['name'] ) . '</a>';
						echo self::count_html( isset( $place['count'] ) ? $place['count'] : 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						if ( ! empty( $place['children'] ) ) {
							echo '<ul>';
							foreach ( $place['children'] as $child ) {
								echo '<li><a href="' . esc_url( $child['url'] ) . '">' . esc_html( $child['name'] ) . '</a>';
								echo self::count_html( isset( $child['count'] ) ? $child['count'] : 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								echo '</li>';
							}
							echo '</ul>';
						}
						echo '</li>';
					}
					echo '</ul>';
					echo '</div>';
				}
				echo '</div>';
				echo '</div>';
			}
			echo '</section>';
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
	 * Icon-and-label link used for types and categories.
	 *
	 * @param array<string, mixed> $item  Link data.
	 * @param string               $class CSS class.
	 * @return string
	 */
	private static function chip( $item, $class ) {
		$color = self::hex_color( isset( $item['color'] ) ? $item['color'] : '' );
		$icon  = self::icon_svg( isset( $item['icon'] ) ? $item['icon'] : 'map-pin', 'cc-foot__type' === $class ? 22 : 18 );
		$html  = '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $item['url'] ) . '">';
		$html .= '<span class="cc-foot__glyph" style="color:' . esc_attr( $color ) . '">' . $icon . '</span>';
		$html .= '<span class="cc-foot__label">' . esc_html( $item['name'] ) . '</span>';
		$html .= self::count_html( isset( $item['count'] ) ? $item['count'] : 0 );
		$html .= '</a>';
		return $html;
	}

	/**
	 * A short list of text links with icons.
	 *
	 * @param string                    $title Section title.
	 * @param array<int, array<string, mixed>> $items Links.
	 * @return string
	 */
	private static function link_column( $title, $items ) {
		if ( ! $items ) {
			return '';
		}
		$html  = '<nav class="cc-foot__col" aria-label="' . esc_attr( $title ) . '">';
		$html .= '<h2 class="cc-foot__heading">' . esc_html( $title ) . '</h2>';
		$html .= '<ul class="cc-foot__links">';
		foreach ( $items as $item ) {
			$icon  = self::icon_svg( isset( $item['icon'] ) ? $item['icon'] : 'map-pin', 16 );
			$html .= '<li><a href="' . esc_url( $item['url'] ) . '">';
			$html .= '<span class="cc-foot__glyph cc-foot__glyph--small">' . $icon . '</span>';
			$html .= '<span>' . esc_html( $item['name'] ) . '</span>';
			$html .= '</a></li>';
		}
		$html .= '</ul></nav>';
		return $html;
	}

	/**
	 * Muted count, omitted when nothing is published.
	 *
	 * @param int $count Listing count.
	 * @return string
	 */
	private static function count_html( $count ) {
		$count = (int) $count;
		if ( $count < 1 ) {
			return '';
		}
		return '<span class="cc-foot__count">' . esc_html( (string) $count ) . '</span>';
	}

	/**
	 * Listing types, including types that do not have listings yet, so every type icon is present.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function type_links() {
		if ( ! taxonomy_exists( 'listora_listing_type' ) ) {
			return array();
		}
		$terms = get_terms(
			array(
				'taxonomy'   => 'listora_listing_type',
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) || ! $terms ) {
			return array();
		}

		$items = array();
		foreach ( $terms as $term ) {
			$url = get_term_link( $term );
			if ( is_wp_error( $url ) ) {
				continue;
			}
			$fallback = self::type_icon( $term->slug );
			list( $icon, $color ) = self::term_icon_color( $term, $fallback['icon'], $fallback['color'] );
			$items[] = array(
				'name'  => $term->name,
				'url'   => $url,
				'icon'  => $icon,
				'color' => $color,
				'count' => (int) $term->count,
				'slug'  => $term->slug,
			);
		}

		usort(
			$items,
			static function ( $a, $b ) {
				if ( $a['count'] === $b['count'] ) {
					return strcasecmp( $a['name'], $b['name'] );
				}
				return $a['count'] > $b['count'] ? -1 : 1;
			}
		);

		return $items;
	}

	/**
	 * Categories that currently have listings.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function category_links() {
		if ( ! taxonomy_exists( 'listora_listing_cat' ) ) {
			return array();
		}
		$terms = get_terms(
			array(
				'taxonomy'   => 'listora_listing_cat',
				'hide_empty' => true,
			)
		);
		if ( is_wp_error( $terms ) || ! $terms ) {
			return array();
		}

		$items = array();
		foreach ( $terms as $term ) {
			if ( (int) $term->count < 1 ) {
				continue;
			}
			$url = get_term_link( $term );
			if ( is_wp_error( $url ) ) {
				continue;
			}
			$icon    = self::category_icon( $term->slug );
			$color   = self::category_color( $term->slug );
			$from_db = self::term_icon_color( $term, $icon, $color );
			$items[] = array(
				'name'  => $term->name,
				'url'   => $url,
				'icon'  => $from_db[0],
				'color' => $from_db[1],
				'count' => (int) $term->count,
				'slug'  => $term->slug,
			);
		}

		$rank = self::category_order();
		usort(
			$items,
			static function ( $a, $b ) use ( $rank ) {
				$ra = isset( $rank[ $a['slug'] ] ) ? $rank[ $a['slug'] ] : 100;
				$rb = isset( $rank[ $b['slug'] ] ) ? $rank[ $b['slug'] ] : 100;
				if ( $ra === $rb ) {
					return strcasecmp( $a['name'], $b['name'] );
				}
				return $ra < $rb ? -1 : 1;
			}
		);

		return $items;
	}

	/**
	 * Directory, events, cruise schedules, and contact pages that exist on this site.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function explore_links() {
		$items   = array();
		$items[] = array(
			'name' => __( 'Directory', 'crucial-crucian-directory' ),
			'url'  => self::listings_url(),
			'icon' => 'map',
		);

		$pages = array(
			'events'                         => array( __( 'Events', 'crucial-crucian-directory' ), 'calendar' ),
			'st-croix-cruise-ship-schedule'  => array( __( 'St. Croix cruise schedule', 'crucial-crucian-directory' ), 'ship' ),
			'st-thomas-cruise-ship-schedule' => array( __( 'St. Thomas cruise schedule', 'crucial-crucian-directory' ), 'ship' ),
			'weather'                        => array( __( 'Weather', 'crucial-crucian-directory' ), 'cloud-sun' ),
			'blog'                           => array( __( 'Blog', 'crucial-crucian-directory' ), 'newspaper' ),
			'add-listing-2'                  => array( __( 'Add a listing', 'crucial-crucian-directory' ), 'plus' ),
			'advertise'                      => array( __( 'Advertise', 'crucial-crucian-directory' ), 'megaphone' ),
			'contact'                        => array( __( 'Contact', 'crucial-crucian-directory' ), 'mail' ),
		);
		foreach ( $pages as $path => $meta ) {
			$url = self::page_url( $path );
			if ( ! $url ) {
				continue;
			}
			$items[] = array(
				'name' => $meta[0],
				'url'  => $url,
				'icon' => $meta[1],
			);
		}

		$cruise = self::term_url( 'cruise-ship', 'listora_listing_feature' );
		if ( $cruise ) {
			array_splice(
				$items,
				1,
				0,
				array(
					array(
						'name' => __( 'Cruise ships', 'crucial-crucian-directory' ),
						'url'  => $cruise,
						'icon' => 'ship',
					),
				)
			);
		}

		return $items;
	}

	/**
	 * Sign-in links.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function account_links() {
		$items = array();
		$pages = array(
			'login'      => array( __( 'Login', 'crucial-crucian-directory' ), 'log-in' ),
			'register-2' => array( __( 'Register', 'crucial-crucian-directory' ), 'user-plus' ),
		);
		foreach ( $pages as $path => $meta ) {
			$url = self::page_url( $path );
			if ( ! $url ) {
				continue;
			}
			$items[] = array(
				'name' => $meta[0],
				'url'  => $url,
				'icon' => $meta[1],
			);
		}
		return $items;
	}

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
	 * Territory, island, neighborhood, and shopping-center links.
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
				$shopping = array();
				foreach ( $island['shopping'] as $center ) {
					$key = isset( $center['neighborhood'] ) ? $center['neighborhood'] : '';
					if ( ! isset( $shopping[ $key ] ) ) {
						$shopping[ $key ] = array();
					}
					$shopping[ $key ][] = $center;
				}

				$used   = array();
				$places = array();
				foreach ( $island['neighborhoods'] as $neighborhood ) {
					$children = array();
					$slug     = $neighborhood['slug'];
					if ( isset( $shopping[ $slug ] ) ) {
						foreach ( $shopping[ $slug ] as $center ) {
							$children[] = self::location_item( $center, $index );
						}
						$used[ $slug ] = true;
					}
					$place             = self::location_item( $neighborhood, $index );
					$place['children'] = $children;
					$places[]          = $place;
				}

				foreach ( $shopping as $slug => $centers ) {
					if ( isset( $used[ $slug ] ) ) {
						continue;
					}
					foreach ( $centers as $center ) {
						$places[] = self::location_item( $center, $index );
					}
				}

				$island_item           = self::location_item( $island, $index );
				$island_item['places'] = $places;
				$islands[]             = $island_item;
			}

			$territory_item            = self::location_item( $territory, $index );
			$territory_item['islands'] = $islands;
			$territories[]             = $territory_item;
		}

		return $territories;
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
	 * Icon and color stored on the term, when Listora saved one we can draw.
	 *
	 * @param WP_Term $term            Term.
	 * @param string  $fallback_icon   Icon name.
	 * @param string  $fallback_color  Hex color.
	 * @return array{0:string,1:string}
	 */
	private static function term_icon_color( $term, $fallback_icon, $fallback_color ) {
		$icon  = '';
		$color = '';
		$all   = get_term_meta( $term->term_id );
		if ( is_array( $all ) ) {
			foreach ( $all as $key => $values ) {
				$value = is_array( $values ) ? (string) reset( $values ) : (string) $values;
				$key   = strtolower( (string) $key );
				if ( '' === $value || strlen( $value ) > 48 ) {
					continue;
				}
				if ( false !== strpos( $key, 'icon' ) && preg_match( '/^[a-z0-9-]+$/', $value ) && self::has_icon( $value ) ) {
					$icon = $value;
				}
				if ( false !== strpos( $key, 'color' ) && preg_match( '/^#?[0-9a-fA-F]{6}$/', $value ) ) {
					$color = $value;
				}
			}
		}
		if ( ! $icon ) {
			$icon = $fallback_icon;
		}
		if ( ! $color ) {
			$color = $fallback_color;
		}
		return array( $icon, self::hex_color( $color ) );
	}

	/**
	 * @param string $slug Term slug.
	 * @return array{icon:string,color:string}
	 */
	private static function type_icon( $slug ) {
		$map = array(
			'beach'       => array( 'waves', '#2a9d8f' ),
			'business'    => array( 'building-2', '#6ea8fe' ),
			'classified'  => array( 'tag', '#e0b15a' ),
			'education-2' => array( 'graduation-cap', '#9b8cff' ),
			'event'       => array( 'calendar', '#e0a15a' ),
			'healthcare'  => array( 'heart-pulse', '#f08a9a' ),
			'hotel'       => array( 'bed', '#c4a6e8' ),
			'job'         => array( 'briefcase', '#7ec8d4' ),
			'place'       => array( 'map-pin', '#5ec2b7' ),
			'real-estate' => array( 'home', '#8fce9a' ),
			'restaurant'  => array( 'utensils', '#f09a7a' ),
		);
		if ( isset( $map[ $slug ] ) ) {
			return array(
				'icon'  => $map[ $slug ][0],
				'color' => $map[ $slug ][1],
			);
		}
		return array(
			'icon'  => 'map-pin',
			'color' => '#e4b15a',
		);
	}

	/**
	 * @param string $slug Category slug.
	 * @return string
	 */
	private static function category_icon( $slug ) {
		$map = array(
			'attractions'     => 'landmark',
			'automotive'      => 'car',
			'beach'           => 'waves',
			'beaches'         => 'umbrella',
			'dining'          => 'utensils',
			'entertainment'   => 'ticket',
			'excursions'      => 'compass',
			'food-drink'      => 'wine',
			'health-wellness' => 'heart-pulse',
			'history'         => 'scroll',
			'lodging'         => 'bed',
			'retail'          => 'shopping-bag',
			'services'        => 'wrench',
			'shopping'        => 'shopping-bag',
		);
		return isset( $map[ $slug ] ) ? $map[ $slug ] : 'map-pin';
	}

	/**
	 * @param string $slug Category slug.
	 * @return string
	 */
	private static function category_color( $slug ) {
		$map = array(
			'attractions'     => '#8eb7d8',
			'automotive'      => '#b7c0c7',
			'beach'           => '#5ec2b7',
			'beaches'         => '#5ec2b7',
			'dining'          => '#f09a7a',
			'entertainment'   => '#e0b15a',
			'excursions'      => '#8fce9a',
			'food-drink'      => '#e7a07a',
			'health-wellness' => '#f08a9a',
			'history'         => '#d2b48c',
			'lodging'         => '#c4a6e8',
			'retail'          => '#e4b15a',
			'services'        => '#8fb4c9',
			'shopping'        => '#e4b15a',
		);
		return isset( $map[ $slug ] ) ? $map[ $slug ] : '#e4b15a';
	}

	/**
	 * Editorial order for the categories already used in the main menu, then the rest.
	 *
	 * @return array<string, int>
	 */
	private static function category_order() {
		$slugs = array(
			'attractions',
			'beaches',
			'beach',
			'dining',
			'entertainment',
			'excursions',
			'history',
			'lodging',
			'services',
			'shopping',
			'food-drink',
			'retail',
			'health-wellness',
			'automotive',
		);
		$rank = array();
		foreach ( $slugs as $index => $slug ) {
			$rank[ $slug ] = $index;
		}
		return $rank;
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
	 * @param string $slug     Term slug.
	 * @param string $taxonomy Taxonomy name.
	 * @return string
	 */
	private static function term_url( $slug, $taxonomy ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return '';
		}
		$term = get_term_by( 'slug', $slug, $taxonomy );
		if ( ! $term || is_wp_error( $term ) ) {
			return '';
		}
		$url = get_term_link( $term );
		return is_wp_error( $url ) ? '' : $url;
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

	/**
	 * @param string $color Color from data or term meta.
	 * @return string
	 */
	private static function hex_color( $color ) {
		$color = trim( (string) $color );
		if ( preg_match( '/^[0-9a-fA-F]{6}$/', $color ) ) {
			$color = '#' . $color;
		}
		if ( ! preg_match( '/^#[0-9a-fA-F]{6}$/', $color ) ) {
			return '#e4b15a';
		}
		return strtolower( $color );
	}

	/**
	 * @param string $name Icon name.
	 * @return bool
	 */
	private static function has_icon( $name ) {
		$paths = self::icon_paths();
		return isset( $paths[ $name ] );
	}

	/**
	 * Trusted SVG for a known icon name.
	 *
	 * @param string $name Icon name.
	 * @param int    $size Pixel size.
	 * @return string
	 */
	public static function icon_svg( $name, $size = 22 ) {
		$paths = self::icon_paths();
		if ( ! isset( $paths[ $name ] ) ) {
			$name = 'map-pin';
		}
		$size = max( 12, min( 32, (int) $size ) );
		return '<svg class="cc-foot__svg" viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/**
	 * Stroke icons for listing types, categories, and footer utilities.
	 *
	 * @return array<string, string>
	 */
	private static function icon_paths() {
		return array(
			'map-pin'         => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
			'map'             => '<path d="M14.106 5.553a2 2 0 0 0 1.788 0l3.659-1.83A1 1 0 0 1 21 4.619v12.764a1 1 0 0 1-.553.894l-4.553 2.277a2 2 0 0 1-1.788 0l-4.212-2.106a2 2 0 0 0-1.788 0l-3.659 1.83A1 1 0 0 1 3 19.381V6.618a1 1 0 0 1 .553-.894l4.553-2.277a2 2 0 0 1 1.788 0z"/><path d="M15 5.764v15"/><path d="M9 3.236v15"/>',
			'utensils'        => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
			'waves'           => '<path d="M2 6c.6.5 1.2 1 2.5 1C7 7 7 5 9.5 5c2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M2 12c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M2 18c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/>',
			'umbrella'        => '<path d="M22 12a10.06 10.06 1 0 0-20 0Z"/><path d="M12 12v8a2 2 0 0 0 4 0"/><path d="M12 2v1"/>',
			'bed'             => '<path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/>',
			'building-2'      => '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/>',
			'heart-pulse'     => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/><path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"/>',
			'home'            => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
			'briefcase'       => '<path d="M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/><rect width="20" height="14" x="2" y="6" rx="2"/>',
			'calendar'        => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
			'graduation-cap'  => '<path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>',
			'tag'             => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
			'landmark'        => '<path d="M3 22h18"/><path d="M6 18v-7"/><path d="M10 18v-7"/><path d="M14 18v-7"/><path d="M18 18v-7"/><path d="m12 2 8 5H4z"/>',
			'ticket'          => '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/>',
			'compass'         => '<circle cx="12" cy="12" r="10"/><path d="m16.24 7.76-2.12 6.36-6.36 2.12 2.12-6.36 6.36-2.12z"/>',
			'wine'            => '<path d="M8 22h8"/><path d="M7 10h10"/><path d="M12 15v7"/><path d="M12 15a5 5 0 0 0 5-5c0-2-.5-4-2-8H9c-1.5 4-2 6-2 8a5 5 0 0 0 5 5Z"/>',
			'wrench'          => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
			'shopping-bag'    => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
			'car'             => '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
			'scroll'          => '<path d="M19 17V5a2 2 0 0 0-2-2H4"/><path d="M8 21h12a2 2 0 0 0 2-2v-1a1 1 0 0 0-1-1H11a1 1 0 0 0-1 1v1a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v2a1 1 0 0 0 1 1h3"/>',
			'ship'            => '<path d="M2 21c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M19.38 20A11.6 11.6 0 0 0 21 14l-9-4-9 4c0 2.9.94 5.34 2.81 7.76"/><path d="M19 13V7a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v6"/><path d="M12 10v4"/><path d="M12 2v3"/>',
			'cloud-sun'       => '<path d="M12 2v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="M20 12h2"/><path d="m19.07 4.93-1.41 1.41"/><path d="M15.947 12.65a4 4 0 0 0-5.925-4.128"/><path d="M13 22H7a5 5 0 1 1 4.9-6H13a3 3 0 0 1 0 6Z"/>',
			'newspaper'       => '<path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/>',
			'plus'            => '<path d="M5 12h14"/><path d="M12 5v14"/>',
			'megaphone'       => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
			'mail'            => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
			'log-in'          => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/>',
			'user-plus'       => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="M22 11h-6"/>',
		);
	}
}
