<?php
/**
 * Site footer: compact island directory, category row, and grouped links.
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
			CC_DIRECTORY_URL . 'assets/footer-links.css',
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
	 * Gather the compact footer groups.
	 *
	 * Islands stay at island level. Neighborhoods stay in search and the map.
	 *
	 * @return array<string, mixed>
	 */
	public static function collect() {
		return array(
			'year'        => function_exists( 'current_time' ) ? current_time( 'Y' ) : gmdate( 'Y' ),
			'islands'     => self::island_links(),
			'categories'  => self::category_links(),
			'columns'     => self::link_columns(),
			'credit_url'  => 'https://spokencode.com/',
			'credit_logo' => CC_DIRECTORY_URL . 'assets/spokencode-logo.png',
			'social'      => self::social_links(),
		);
	}

	/**
	 * Footer HTML.
	 *
	 * @param array<string, mixed> $data Footer data from collect().
	 * @return string
	 */
	public static function markup( $data ) {
		$year = isset( $data['year'] ) ? $data['year'] : gmdate( 'Y' );

		ob_start();
		echo '<div id="cc-site-footer" class="cc-foot">';

		echo '<div class="cc-foot__panel">';
		echo '<div class="cc-foot__inner">';
		echo '<h2 class="cc-foot__heading">' . esc_html__( 'Explore the Virgin Islands', 'crucial-crucian-directory' ) . '</h2>';
		if ( ! empty( $data['islands'] ) ) {
			echo '<ul class="cc-foot__islands-grid">';
			foreach ( $data['islands'] as $island ) {
				echo '<li>';
				echo '<a class="cc-foot__island-link" href="' . esc_url( $island['url'] ) . '">' . esc_html( $island['name'] ) . '</a>';
				if ( ! empty( $island['region'] ) ) {
					echo '<span class="cc-foot__island-region">' . esc_html( $island['region'] ) . '</span>';
				}
				echo '</li>';
			}
			echo '</ul>';
		}
		echo '</div>';
		echo '</div>';

		if ( ! empty( $data['categories'] ) ) {
			echo '<nav class="cc-foot__cats" aria-label="' . esc_attr__( 'Site categories', 'crucial-crucian-directory' ) . '">';
			echo '<div class="cc-foot__inner">';
			$parts = array();
			foreach ( $data['categories'] as $item ) {
				$parts[] = '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a>';
			}
			echo implode( '<span class="cc-foot__dot" aria-hidden="true"> · </span>', $parts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</div>';
			echo '</nav>';
		}

		if ( ! empty( $data['columns'] ) ) {
			echo '<div class="cc-foot__columns">';
			echo '<div class="cc-foot__inner cc-foot__columns-inner">';
			foreach ( $data['columns'] as $column ) {
				if ( empty( $column['links'] ) ) {
					continue;
				}
				echo '<section class="cc-foot__column">';
				echo '<h3 class="cc-foot__column-title">' . esc_html( $column['title'] ) . '</h3>';
				echo '<ul>';
				foreach ( $column['links'] as $item ) {
					echo '<li><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a></li>';
				}
				echo '</ul>';
				echo '</section>';
			}
			echo '</div>';
			echo '</div>';
		}

		echo '<div class="cc-foot__legal">';
		echo '<div class="cc-foot__legal-inner">';
		echo '<div class="cc-foot__legal-start">';
		echo '<p>' . esc_html( sprintf( '© %s Crucial Crucian', $year ) ) . '</p>';
		$social = ! empty( $data['social'] ) && is_array( $data['social'] ) ? $data['social'] : self::social_links();
		if ( $social ) {
			echo '<nav class="cc-foot__social" aria-label="' . esc_attr__( 'Social', 'crucial-crucian-directory' ) . '">';
			foreach ( $social as $item ) {
				echo '<a class="cc-foot__social-link" href="' . esc_url( $item['url'] ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( $item['label'] ) . '">';
				echo $item['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Inline SVG from social_links().
				echo '</a>';
			}
			echo '</nav>';
		}
		echo '</div>';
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
	 * Island links for the light directory.
	 *
	 * @return array<int, array<string, string>>
	 */
	private static function island_links() {
		if ( ! function_exists( 'cc_directory_location_tree' ) ) {
			return array();
		}
		$index  = self::location_index();
		$islands = array();
		foreach ( cc_directory_location_tree() as $territory ) {
			foreach ( $territory['islands'] as $island ) {
				$item      = self::location_item( $island, $index );
				$islands[] = array(
					'name'   => $item['name'],
					'url'    => $item['url'],
					'region' => $territory['name'],
				);
			}
		}
		return $islands;
	}

	/**
	 * Category row under the island directory.
	 *
	 * @return array<int, array<string, string>>
	 */
	private static function category_links() {
		return array(
			array( 'name' => __( 'Attractions', 'crucial-crucian-directory' ), 'url' => home_url( '/listing-category/attractions/' ) ),
			array( 'name' => __( 'Beaches', 'crucial-crucian-directory' ), 'url' => home_url( '/listing-category/beaches/' ) ),
			array( 'name' => __( 'Dining', 'crucial-crucian-directory' ), 'url' => home_url( '/listing-category/dining/' ) ),
			array( 'name' => __( 'Events', 'crucial-crucian-directory' ), 'url' => home_url( '/events/' ) ),
			array( 'name' => __( 'Excursions', 'crucial-crucian-directory' ), 'url' => home_url( '/listing-category/excursions/' ) ),
			array( 'name' => __( 'Lodging', 'crucial-crucian-directory' ), 'url' => home_url( '/listing-category/lodging/' ) ),
			array( 'name' => __( 'Shopping', 'crucial-crucian-directory' ), 'url' => home_url( '/listing-category/shopping/' ) ),
			array( 'name' => __( 'Directory', 'crucial-crucian-directory' ), 'url' => home_url( '/listings/' ) ),
			array( 'name' => __( 'Articles', 'crucial-crucian-directory' ), 'url' => self::articles_url() ),
			array( 'name' => __( 'Activity', 'crucial-crucian-directory' ), 'url' => home_url( '/activity/' ) ),
		);
	}

	/**
	 * Public social profiles shown beside the footer credit.
	 *
	 * @return array<int, array<string, string>>
	 */
	private static function social_links() {
		return array(
			array(
				'label' => 'Facebook',
				'url'   => 'https://www.facebook.com/profile.php?id=100093376683675',
				'icon'  => '<svg class="cc-foot__social-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M22 12.07C22 6.48 17.52 2 11.93 2S1.86 6.48 1.86 12.07c0 5.02 3.66 9.18 8.44 9.93v-7.03H7.9v-2.9h2.4V9.84c0-2.37 1.4-3.69 3.56-3.69 1.03 0 2.12.19 2.12.19v2.33h-1.2c-1.18 0-1.55.73-1.55 1.48v1.78h2.64l-.42 2.9h-2.22V22c4.78-.75 8.44-4.91 8.44-9.93z"/></svg>',
			),
			array(
				'label' => 'Instagram',
				'url'   => 'https://www.instagram.com/crucial_crucian/',
				'icon'  => '<svg class="cc-foot__social-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7.5 3h9A4.5 4.5 0 0 1 21 7.5v9A4.5 4.5 0 0 1 16.5 21h-9A4.5 4.5 0 0 1 3 16.5v-9A4.5 4.5 0 0 1 7.5 3zm0 1.8A2.7 2.7 0 0 0 4.8 7.5v9A2.7 2.7 0 0 0 7.5 19.2h9a2.7 2.7 0 0 0 2.7-2.7v-9A2.7 2.7 0 0 0 16.5 4.8h-9zM17.4 6.3a1.05 1.05 0 1 1 0 2.1 1.05 1.05 0 0 1 0-2.1zM12 8.1A3.9 3.9 0 1 1 8.1 12 3.9 3.9 0 0 1 12 8.1zm0 1.8A2.1 2.1 0 1 0 14.1 12 2.1 2.1 0 0 0 12 9.9z"/></svg>',
			),
		);
	}

	/**
	 * Grouped footer columns.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function link_columns() {
		$columns = array(
			array(
				'title' => __( 'Support', 'crucial-crucian-directory' ),
				'links' => self::existing_links(
					array(
						'contact'    => __( 'Contact', 'crucial-crucian-directory' ),
						'login'      => __( 'Login', 'crucial-crucian-directory' ),
						'register-2' => __( 'Register', 'crucial-crucian-directory' ),
					)
				),
			),
			array(
				'title' => __( 'Discover', 'crucial-crucian-directory' ),
				'links' => array(
					array( 'name' => __( 'Directory', 'crucial-crucian-directory' ), 'url' => home_url( '/listings/' ) ),
					array( 'name' => __( 'Market', 'crucial-crucian-directory' ), 'url' => self::marketplace_url() ),
					array( 'name' => __( 'Events', 'crucial-crucian-directory' ), 'url' => home_url( '/events/' ) ),
					array( 'name' => __( 'Articles', 'crucial-crucian-directory' ), 'url' => self::articles_url() ),
					array( 'name' => __( 'Activity', 'crucial-crucian-directory' ), 'url' => home_url( '/activity/' ) ),
					array( 'name' => __( 'Members', 'crucial-crucian-directory' ), 'url' => home_url( '/members/' ) ),
				),
			),
			array(
				'title' => __( 'Terms', 'crucial-crucian-directory' ),
				'links' => self::legal_links(),
			),
			array(
				'title' => __( 'Partners', 'crucial-crucian-directory' ),
				'links' => array_merge(
					self::first_existing_link(
						array( 'add-listing', 'add-listing-2' ),
						__( 'Add a listing', 'crucial-crucian-directory' )
					),
					self::existing_links(
						array(
							'add-event' => __( 'Add an event', 'crucial-crucian-directory' ),
							'advertise' => __( 'Advertise', 'crucial-crucian-directory' ),
						)
					)
				),
			),
		);

		return $columns;
	}

	/**
	 * Marketplace archive URL. The shop page slug is marketplace, not market.
	 *
	 * @return string
	 */
	private static function marketplace_url() {
		if ( function_exists( 'wc_get_page_permalink' ) ) {
			$url = wc_get_page_permalink( 'shop' );
			if ( is_string( $url ) && $url ) {
				return $url;
			}
		}

		$url = self::page_url( 'marketplace' );
		if ( $url ) {
			return $url;
		}

		return home_url( '/marketplace/' );
	}

	/**
	 * Articles archive URL. The posts page slug is articles, not blog.
	 *
	 * @return string
	 */
	private static function articles_url() {
		$page_id = (int) get_option( 'page_for_posts' );
		if ( $page_id ) {
			$url = get_permalink( $page_id );
			if ( is_string( $url ) && $url ) {
				return $url;
			}
		}
		return home_url( '/articles/' );
	}

	/**
	 * Page links that exist on this site.
	 *
	 * @param array<string, string> $pages Slug to label.
	 * @return array<int, array<string, string>>
	 */
	private static function existing_links( $pages ) {
		$items = array();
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
	 * First published page among candidate slugs.
	 *
	 * @param array<int, string> $paths Page slugs.
	 * @param string             $label Link label.
	 * @return array<int, array<string, string>>
	 */
	private static function first_existing_link( $paths, $label ) {
		foreach ( $paths as $path ) {
			$url = self::page_url( $path );
			if ( $url ) {
				return array(
					array(
						'name' => $label,
						'url'  => $url,
					),
				);
			}
		}
		return array();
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
}
