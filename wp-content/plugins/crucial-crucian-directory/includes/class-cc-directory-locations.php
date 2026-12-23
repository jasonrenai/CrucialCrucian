<?php
/**
 * Location taxonomy seeding, shopping-center listings, and listing assignment.
 *
 * @package Crucial_Crucian_Directory
 */

defined( 'ABSPATH' ) || exit;

/**
 * Locations service.
 */
class CC_Directory_Locations {

	const META_CENTER     = '_cc_shopping_center';
	const META_CENTER_SLUG = '_cc_shopping_center_slug';
	const OPTION_SEEDED   = 'cc_directory_locations_seeded';

	/**
	 * @var bool
	 */
	private static $assigning = false;

	/**
	 * Hook assignment on listing save and WP-CLI.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'save_post_listora_listing', array( __CLASS__, 'maybe_assign_listing' ), 30, 2 );
		add_action( 'init', array( __CLASS__, 'maybe_seed' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'archive_body_class' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'archive_layout' ), 140 );
		add_filter( 'wb_listora_map_config', array( __CLASS__, 'archive_map_config' ) );
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'cc-directory seed', array( __CLASS__, 'cli_seed' ) );
		}
	}

	/**
	 * Location archives use the same side-by-side map as category archives.
	 *
	 * @param array<int, string> $classes Body classes.
	 * @return array<int, string>
	 */
	public static function archive_body_class( $classes ) {
		if ( self::is_location_archive() ) {
			$classes[] = 'cc-split-map';
		}
		return $classes;
	}

	/**
	 * Hide the in-page search on location archives, matching category archives.
	 *
	 * @return void
	 */
	public static function archive_layout() {
		if ( ! self::is_location_archive() ) {
			return;
		}
		$css = 'body.listora-term-archive--listora_listing_location .listora-search__type-tabs-wrap,'
			. 'body.listora-term-archive--listora_listing_location .listora-search__actions-row,'
			. 'body.listora-term-archive--listora_listing_location .listora-search__filters-toggle,'
			. 'body.listora-term-archive--listora_listing_location .listora-search__filters-panel,'
			. 'body.listora-term-archive--listora_listing_location .listora-search{display:none !important}';
		wp_register_style( 'cc-directory-location-archive', false );
		wp_enqueue_style( 'cc-directory-location-archive' );
		wp_add_inline_style( 'cc-directory-location-archive', $css );
	}

	/**
	 * Keep a location archive map on that island instead of the New York default.
	 *
	 * @param array<string, mixed> $config Map configuration.
	 * @return array<string, mixed>
	 */
	public static function archive_map_config( $config ) {
		if ( ! self::is_location_archive() || ! is_array( $config ) ) {
			return $config;
		}

		$markers = isset( $config['markers'] ) && is_array( $config['markers'] ) ? $config['markers'] : array();
		$lats    = array();
		$lngs    = array();
		foreach ( $markers as $marker ) {
			if ( ! isset( $marker['lat'], $marker['lng'] ) ) {
				continue;
			}
			$lats[] = (float) $marker['lat'];
			$lngs[] = (float) $marker['lng'];
		}

		if ( $lats && $lngs ) {
			sort( $lats );
			sort( $lngs );
			$mid                 = (int) floor( ( count( $lats ) - 1 ) / 2 );
			$config['centerLat'] = $lats[ $mid ];
			$config['centerLng'] = $lngs[ $mid ];
			$config['zoom']      = 13;
			return $config;
		}

		$center = self::archive_island_center();
		if ( $center ) {
			$config['centerLat'] = $center[0];
			$config['centerLng'] = $center[1];
			$config['zoom']      = 12;
		}
		return $config;
	}

	/**
	 * Whether the current request is a listing location archive.
	 *
	 * @return bool
	 */
	private static function is_location_archive() {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
		$path = trim( $path, '/' );
		return 'listing-location' === $path || 0 === strpos( $path, 'listing-location/' );
	}

	/**
	 * Map center for the island named in the location archive URL.
	 *
	 * @return array{0:float,1:float}|null
	 */
	private static function archive_island_center() {
		$path     = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
		$segments = array_values( array_filter( explode( '/', trim( $path, '/' ) ) ) );
		$centers  = array(
			'st-croix'                 => array( 17.7275, -64.7470 ),
			'st-thomas'                => array( 18.3381, -64.8941 ),
			'st-john'                  => array( 18.3315, -64.7430 ),
			'water-island'             => array( 18.3180, -64.9530 ),
			'tortola'                  => array( 18.4333, -64.6167 ),
			'virgin-gorda'             => array( 18.4814, -64.3960 ),
			'anegada'                  => array( 18.7290, -64.3330 ),
			'jost-van-dyke'            => array( 18.4500, -64.7500 ),
			'u-s-virgin-islands'       => array( 18.0500, -64.8000 ),
			'british-virgin-islands'   => array( 18.4200, -64.6200 ),
		);
		for ( $i = count( $segments ) - 1; $i >= 0; $i-- ) {
			$slug = $segments[ $i ];
			if ( isset( $centers[ $slug ] ) ) {
				return $centers[ $slug ];
			}
		}
		return array( 18.0500, -64.8000 );
	}

	/**
	 * Seed once after install if activation did not run.
	 *
	 * @return void
	 */
	public static function maybe_seed() {
		if ( get_option( self::OPTION_SEEDED ) ) {
			return;
		}
		if ( ! taxonomy_exists( 'listora_listing_location' ) ) {
			return;
		}
		self::seed();
	}

	/**
	 * WP-CLI: wp cc-directory seed
	 *
	 * @return void
	 */
	public static function cli_seed() {
		$result = self::seed();
		\WP_CLI::success(
			sprintf(
				'Locations ready. Terms: %d. Shopping centers: %d. Listings assigned: %d.',
				$result['terms'],
				$result['centers'],
				$result['assigned']
			)
		);
	}

	/**
	 * Create the location tree, shopping-center listings, and assign listings.
	 *
	 * @return array{terms:int,centers:int,assigned:int}
	 */
	public static function seed() {
		$term_count = 0;
		$centers    = 0;

		foreach ( cc_directory_location_tree() as $territory ) {
			$territory_id = self::ensure_term( $territory['name'], $territory['slug'], 0 );
			++$term_count;
			foreach ( $territory['islands'] as $island ) {
				$island_id = self::ensure_term( $island['name'], $island['slug'], $territory_id );
				++$term_count;
				$neighborhood_ids = array();
				foreach ( $island['neighborhoods'] as $neighborhood ) {
					$neighborhood_ids[ $neighborhood['slug'] ] = self::ensure_term( $neighborhood['name'], $neighborhood['slug'], $island_id );
					++$term_count;
				}
				foreach ( $island['shopping'] as $center ) {
					$parent_id = $island_id;
					if ( ! empty( $center['neighborhood'] ) && isset( $neighborhood_ids[ $center['neighborhood'] ] ) ) {
						$parent_id = $neighborhood_ids[ $center['neighborhood'] ];
					}
					$term_id = self::ensure_term( $center['name'], $center['slug'], $parent_id );
					++$term_count;
					self::ensure_center_listing( $center, $term_id, $island, $territory );
					++$centers;
				}
			}
		}

		$assigned = self::assign_all_listings();
		update_option( self::OPTION_SEEDED, CC_DIRECTORY_VERSION, false );

		return array(
			'terms'    => $term_count,
			'centers'  => $centers,
			'assigned' => $assigned,
		);
	}

	/**
	 * Create or update a location term.
	 *
	 * @param string $name      Term name.
	 * @param string $slug      Term slug.
	 * @param int    $parent_id Parent term ID.
	 * @return int
	 */
	public static function ensure_term( $name, $slug, $parent_id ) {
		$existing = get_term_by( 'slug', $slug, 'listora_listing_location' );
		if ( $existing && ! is_wp_error( $existing ) ) {
			$update = array();
			if ( (int) $existing->parent !== (int) $parent_id ) {
				$update['parent'] = (int) $parent_id;
			}
			if ( $existing->name !== $name ) {
				$update['name'] = $name;
			}
			if ( $update ) {
				wp_update_term( (int) $existing->term_id, 'listora_listing_location', $update );
			}
			return (int) $existing->term_id;
		}

		$created = wp_insert_term(
			$name,
			'listora_listing_location',
			array(
				'slug'   => $slug,
				'parent' => (int) $parent_id,
			)
		);
		if ( is_wp_error( $created ) ) {
			$by_name = get_term_by( 'name', $name, 'listora_listing_location' );
			if ( $by_name && ! is_wp_error( $by_name ) && (int) $by_name->parent === (int) $parent_id ) {
				return (int) $by_name->term_id;
			}
			$created = wp_insert_term(
				$name,
				'listora_listing_location',
				array(
					'slug'   => $slug . '-' . (int) $parent_id,
					'parent' => (int) $parent_id,
				)
			);
		}
		if ( is_wp_error( $created ) ) {
			return 0;
		}
		return (int) $created['term_id'];
	}

	/**
	 * Create the listing that represents a shopping center.
	 *
	 * @param array<string, mixed> $center    Center data.
	 * @param int                  $term_id   Location term ID.
	 * @param array<string, mixed> $island    Island data.
	 * @param array<string, mixed> $territory Territory data.
	 * @return int
	 */
	private static function ensure_center_listing( $center, $term_id, $island, $territory ) {
		$existing = get_posts(
			array(
				'post_type'      => 'listora_listing',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::META_CENTER_SLUG,
				'meta_value'     => $center['slug'],
			)
		);
		$post_id = $existing ? (int) $existing[0] : 0;

		$country = ( 'british-virgin-islands' === $territory['slug'] ) ? 'British Virgin Islands' : 'US Virgin Islands';
		$content = $center['description'];

		if ( ! $post_id ) {
			$post_id = wp_insert_post(
				array(
					'post_type'    => 'listora_listing',
					'post_status'  => 'publish',
					'post_title'   => $center['name'],
					'post_name'    => $center['slug'],
					'post_content' => $content,
					'post_author'  => self::listing_author_id(),
				),
				true
			);
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				return 0;
			}
		} else {
			wp_update_post(
				array(
					'ID'           => $post_id,
					'post_title'   => $center['name'],
					'post_content' => $content,
					'post_status'  => 'publish',
				)
			);
		}

		update_post_meta( $post_id, self::META_CENTER, 1 );
		update_post_meta( $post_id, self::META_CENTER_SLUG, $center['slug'] );
		update_post_meta(
			$post_id,
			'_listora_address',
			array(
				'address'     => $center['address'],
				'city'        => $center['city'],
				'state'       => $center['state'] ? $center['state'] : $island['name'],
				'country'     => $country,
				'postal_code' => '',
				'lat'         => $center['lat'],
				'lng'         => $center['lng'],
			)
		);

		$term_ids = array_filter( array( (int) $term_id ) );
		if ( $term_ids ) {
			wp_set_object_terms( $post_id, $term_ids, 'listora_listing_location' );
		}

		$shopping = get_term_by( 'slug', 'shopping', 'listora_listing_cat' );
		if ( $shopping && ! is_wp_error( $shopping ) ) {
			wp_set_object_terms( $post_id, array( (int) $shopping->term_id ), 'listora_listing_cat' );
		}
		$place = get_term_by( 'slug', 'place', 'listora_listing_type' );
		if ( $place && ! is_wp_error( $place ) ) {
			wp_set_object_terms( $post_id, array( (int) $place->term_id ), 'listora_listing_type' );
		}

		return (int) $post_id;
	}

	/**
	 * Prefer the existing directory owner when present.
	 *
	 * @return int
	 */
	private static function listing_author_id() {
		$user = get_user_by( 'id', 33 );
		if ( $user ) {
			return 33;
		}
		return (int) get_current_user_id() ? (int) get_current_user_id() : 1;
	}

	/**
	 * Assign every listing to the most specific matching location.
	 *
	 * @return int
	 */
	public static function assign_all_listings() {
		$ids = get_posts(
			array(
				'post_type'      => 'listora_listing',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		$count = 0;
		foreach ( $ids as $id ) {
			if ( self::assign_listing( (int) $id ) ) {
				++$count;
			}
		}
		return $count;
	}

	/**
	 * Assign a listing after it is saved.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public static function maybe_assign_listing( $post_id, $post ) {
		if ( self::$assigning || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! $post || 'listora_listing' !== $post->post_type ) {
			return;
		}
		self::assign_listing( (int) $post_id );
	}

	/**
	 * Assign one listing to island, neighborhood, and shopping-center terms.
	 *
	 * @param int $post_id Listing ID.
	 * @return bool
	 */
	public static function assign_listing( $post_id ) {
		self::$assigning = true;
		$center_slug     = get_post_meta( $post_id, self::META_CENTER_SLUG, true );
		if ( $center_slug ) {
			$term = get_term_by( 'slug', $center_slug, 'listora_listing_location' );
			if ( $term && ! is_wp_error( $term ) ) {
				wp_set_object_terms( $post_id, array( (int) $term->term_id ), 'listora_listing_location' );
				self::$assigning = false;
				return true;
			}
		}

		$haystack = self::listing_haystack( $post_id );
		$match    = self::match_location( $haystack );
		if ( ! $match ) {
			self::$assigning = false;
			return false;
		}

		wp_set_object_terms( $post_id, array( (int) $match ), 'listora_listing_location' );
		self::$assigning = false;
		return true;
	}

	/**
	 * Build a lowercase search string from title and address.
	 *
	 * @param int $post_id Listing ID.
	 * @return string
	 */
	private static function listing_haystack( $post_id ) {
		$addr  = get_post_meta( $post_id, '_listora_address', true );
		$parts = array( get_the_title( $post_id ) );
		if ( is_array( $addr ) ) {
			foreach ( array( 'address', 'city', 'state', 'country', 'postal_code' ) as $key ) {
				if ( ! empty( $addr[ $key ] ) ) {
					$parts[] = (string) $addr[ $key ];
				}
			}
		} elseif ( is_string( $addr ) && '' !== $addr ) {
			$parts[] = $addr;
		}
		$text = strtolower( wp_strip_all_tags( implode( ' ', $parts ) ) );
		$text = str_replace( array( '’', '‘', '“', '”' ), array( '\'', '\'', '"', '"' ), $text );
		return $text;
	}

	/**
	 * Find the most specific location term for a listing.
	 *
	 * @param string $haystack Lowercase listing text.
	 * @return int
	 */
	private static function match_location( $haystack ) {
		$island_slug = self::detect_island_slug( $haystack );
		$best_id     = 0;
		$best_score  = 0;

		foreach ( cc_directory_location_tree() as $territory ) {
			$territory_hit = self::aliases_hit( $haystack, $territory['aliases'] );
			foreach ( $territory['islands'] as $island ) {
				if ( $island_slug && $island['slug'] !== $island_slug ) {
					continue;
				}
				$island_hit  = self::aliases_hit( $haystack, $island['aliases'] ) || ( $island_slug === $island['slug'] );
				$island_term = get_term_by( 'slug', $island['slug'], 'listora_listing_location' );
				if ( $island_hit && $island_term && 10 > $best_score ) {
					$best_id    = (int) $island_term->term_id;
					$best_score = 10;
				}

				foreach ( $island['neighborhoods'] as $neighborhood ) {
					if ( ! self::aliases_hit( $haystack, $neighborhood['aliases'] ) ) {
						continue;
					}
					if ( ! $island_slug && self::alias_is_ambiguous( $neighborhood['aliases'] ) ) {
						continue;
					}
					$term = get_term_by( 'slug', $neighborhood['slug'], 'listora_listing_location' );
					if ( ! $term || is_wp_error( $term ) ) {
						continue;
					}
					$score = self::neighborhood_score( $neighborhood );
					if ( $score > $best_score ) {
						$best_id    = (int) $term->term_id;
						$best_score = $score;
					}
				}

				foreach ( $island['shopping'] as $center ) {
					if ( ! self::aliases_hit( $haystack, $center['aliases'] ) ) {
						continue;
					}
					$term = get_term_by( 'slug', $center['slug'], 'listora_listing_location' );
					if ( ! $term || is_wp_error( $term ) ) {
						continue;
					}
					$score = 80 + self::longest_alias( $center['aliases'] );
					if ( $score > $best_score ) {
						$best_id    = (int) $term->term_id;
						$best_score = $score;
					}
				}
			}

			if ( $territory_hit && 0 === $best_id ) {
				$term = get_term_by( 'slug', $territory['slug'], 'listora_listing_location' );
				if ( $term && ! is_wp_error( $term ) ) {
					$best_id = (int) $term->term_id;
				}
			}
		}

		return $best_id;
	}

	/**
	 * Detect the island slug from listing text.
	 *
	 * @param string $haystack Haystack.
	 * @return string
	 */
	private static function detect_island_slug( $haystack ) {
		$found = '';
		$best  = 0;
		foreach ( cc_directory_location_tree() as $territory ) {
			foreach ( $territory['islands'] as $island ) {
				foreach ( $island['aliases'] as $alias ) {
					$alias = strtolower( (string) $alias );
					if ( '' !== $alias && false !== strpos( $haystack, $alias ) && strlen( $alias ) > $best ) {
						$found = $island['slug'];
						$best  = strlen( $alias );
					}
				}
			}
		}
		if ( $found ) {
			return $found;
		}

		$hints = array(
			'west indian company' => 'st-thomas',
			'havensight'          => 'st-thomas',
			'monsanto'            => 'st-thomas',
			'crown bay'           => 'st-thomas',
			'charlotte amalie'    => 'st-thomas',
			'cruz bay'            => 'st-john',
			'christiansted'       => 'st-croix',
			'frederiksted'        => 'st-croix',
			'kingshill'           => 'st-croix',
			'road town'           => 'tortola',
			'spanish town'        => 'virgin-gorda',
		);
		foreach ( $hints as $hint => $slug ) {
			if ( false !== strpos( $haystack, $hint ) ) {
				return $slug;
			}
		}
		return '';
	}

	/**
	 * Ambiguous neighborhood aliases need an island before they can match.
	 *
	 * @param array<int, string> $aliases Aliases.
	 * @return bool
	 */
	private static function alias_is_ambiguous( $aliases ) {
		$ambiguous = array( 'east end', 'west end', 'north shore', 'north side', 'northside', 'long bay', 'altona', 'bordeaux', 'carolina' );
		foreach ( (array) $aliases as $alias ) {
			if ( in_array( strtolower( (string) $alias ), $ambiguous, true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Town names score below smaller neighborhoods so Cane Bay beats Christiansted.
	 *
	 * @param array<string, mixed> $neighborhood Neighborhood data.
	 * @return int
	 */
	private static function neighborhood_score( $neighborhood ) {
		$towns = array(
			'christiansted',
			'frederiksted',
			'kingshill',
			'charlotte-amalie',
			'cruz-bay',
			'coral-bay',
			'road-town',
			'spanish-town',
			'the-settlement',
			'great-harbour',
		);
		$base = in_array( $neighborhood['slug'], $towns, true ) ? 25 : 40;
		return $base + self::longest_alias( $neighborhood['aliases'] );
	}

	/**
	 * Whether any alias appears in the haystack.
	 *
	 * @param string             $haystack Haystack.
	 * @param array<int, string> $aliases  Aliases.
	 * @return bool
	 */
	private static function aliases_hit( $haystack, $aliases ) {
		foreach ( (array) $aliases as $alias ) {
			$alias = strtolower( trim( (string) $alias ) );
			if ( '' === $alias ) {
				continue;
			}
			if ( false !== strpos( $haystack, $alias ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Length of the longest alias, used to prefer more specific names.
	 *
	 * @param array<int, string> $aliases Aliases.
	 * @return int
	 */
	private static function longest_alias( $aliases ) {
		$max = 0;
		foreach ( (array) $aliases as $alias ) {
			$max = max( $max, strlen( (string) $alias ) );
		}
		return $max;
	}

	/**
	 * Whether a listing is a shopping-center listing.
	 *
	 * @param int $post_id Listing ID.
	 * @return bool
	 */
	public static function is_shopping_center( $post_id ) {
		return (bool) get_post_meta( $post_id, self::META_CENTER, true );
	}

	/**
	 * Location term ID for a shopping-center listing.
	 *
	 * @param int $post_id Listing ID.
	 * @return int
	 */
	public static function shopping_center_term_id( $post_id ) {
		$slug = get_post_meta( $post_id, self::META_CENTER_SLUG, true );
		if ( ! $slug ) {
			return 0;
		}
		$term = get_term_by( 'slug', $slug, 'listora_listing_location' );
		if ( ! $term || is_wp_error( $term ) ) {
			return 0;
		}
		return (int) $term->term_id;
	}

	/**
	 * Location term IDs whose listings belong on a shopping-center page.
	 *
	 * District centers also include the parent neighborhood.
	 *
	 * @param int $post_id Shopping-center listing ID.
	 * @return array<int, int>
	 */
	public static function shopping_center_query_term_ids( $post_id ) {
		$term_id = self::shopping_center_term_id( $post_id );
		if ( ! $term_id ) {
			return array();
		}
		$ids  = array( $term_id );
		$slug = get_post_meta( $post_id, self::META_CENTER_SLUG, true );
		if ( self::center_is_district( $slug ) ) {
			$term = get_term( $term_id, 'listora_listing_location' );
			if ( $term && ! is_wp_error( $term ) && (int) $term->parent ) {
				$ids[] = (int) $term->parent;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * Whether a shopping center is a district rather than a single mall.
	 *
	 * @param string $slug Center slug.
	 * @return bool
	 */
	public static function center_is_district( $slug ) {
		$districts = array(
			'gallows-bay-shopping',
			'kings-alley-shopping',
			'christiansted-boardwalk-shopping',
			'frederiksted-waterfront-shopping',
			'downtown-charlotte-amalie-shopping',
			'wickhams-cay-shopping',
			'spanish-town-harbour',
			'coral-bay-shopping',
			'the-settlement-shopping',
			'great-harbour-shopping',
		);
		return in_array( $slug, $districts, true );
	}
}
