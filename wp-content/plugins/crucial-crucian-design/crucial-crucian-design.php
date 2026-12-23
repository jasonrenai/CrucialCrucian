<?php
/**
 * Plugin Name: Crucial Crucian Design
 * Plugin URI:  https://crucialcrucian.com/
 * Description: Quiet chrome, picture-forward cards, and content-first layouts for the public site.
 * Version:     1.0.99
 * Author:      Crucial Crucian
 * License:     GPL-2.0-or-later
 * Text Domain: crucial-crucian-design
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Crucial_Crucian_Design
 */

defined( 'ABSPATH' ) || exit;

define( 'CC_DESIGN_VERSION', '1.0.99' );
define( 'CC_DESIGN_FILE', __FILE__ );
define( 'CC_DESIGN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Front-end styles and layout scripts.
 *
 * @return void
 */
function cc_design_enqueue() {
	if ( is_admin() ) {
		return;
	}

	wp_enqueue_style(
		'cc-design-fonts',
		'https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'cc-design',
		CC_DESIGN_URL . 'assets/design-pages-61.css',
		array( 'cc-design-fonts' ),
		CC_DESIGN_VERSION
	);

	wp_enqueue_script(
		'cc-design',
		CC_DESIGN_URL . 'assets/design-2.js',
		array(),
		CC_DESIGN_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'cc_design_enqueue', 200 );

/**
 * Current request path without leading or trailing slashes.
 *
 * @return string
 */
function cc_design_request_path() {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	return trim( $path, '/' );
}

/**
 * Category slug when this request is a listing category archive.
 *
 * @return string
 */
function cc_design_category_slug() {
	$path = cc_design_request_path();
	if ( 0 !== strpos( $path, 'listing-category/' ) ) {
		return '';
	}

	$slug = substr( $path, strlen( 'listing-category/' ) );
	$slug = strtok( $slug, '/' );
	return is_string( $slug ) ? sanitize_title( $slug ) : '';
}

/**
 * Read a Listora filter from the current URL.
 *
 * @param string $name Filter name without the listora_ prefix.
 * @return string
 */
function cc_design_listora_query_arg( $name ) {
	foreach ( array( 'listora_' . $name, $name ) as $key ) {
		if ( isset( $_GET[ $key ] ) && ! is_array( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return sanitize_title( wp_unslash( $_GET[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
	}

	return '';
}

/**
 * Listing IDs currently shown for a category archive.
 *
 * @param string $category_slug Category slug.
 * @return int[]
 */
function cc_design_category_listing_ids( $category_slug ) {
	if ( class_exists( '\WBListora\Search\Search_Engine' ) ) {
		$engine = new \WBListora\Search\Search_Engine();
		$result = $engine->search(
			array(
				'category' => $category_slug,
				'per_page' => 200,
			)
		);
		if ( ! empty( $result['listing_ids'] ) && is_array( $result['listing_ids'] ) ) {
			return array_map( 'intval', $result['listing_ids'] );
		}
	}

	$term = get_term_by( 'slug', $category_slug, 'listora_listing_cat' );
	if ( ! $term || is_wp_error( $term ) ) {
		return array();
	}

	$query = new WP_Query(
		array(
			'post_type'      => 'listora_listing',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'tax_query'      => array(
				array(
					'taxonomy' => 'listora_listing_cat',
					'field'    => 'term_id',
					'terms'    => (int) $term->term_id,
				),
			),
		)
	);

	return array_map( 'intval', $query->posts );
}

/**
 * Count taxonomy terms used by a set of listings.
 *
 * @param int[]  $listing_ids Listing IDs.
 * @param string $taxonomy    Taxonomy name.
 * @return array<int, array{term: WP_Term, count: int}>
 */
function cc_design_count_listing_terms( $listing_ids, $taxonomy ) {
	$counts = array();

	foreach ( $listing_ids as $listing_id ) {
		$terms = wp_get_object_terms( $listing_id, $taxonomy );
		if ( is_wp_error( $terms ) ) {
			continue;
		}
		foreach ( $terms as $term ) {
			if ( ! isset( $counts[ $term->term_id ] ) ) {
				$counts[ $term->term_id ] = array(
					'term'  => $term,
					'count' => 0,
				);
			}
			++$counts[ $term->term_id ]['count'];
		}
	}

	uasort(
		$counts,
		static function ( $left, $right ) {
			if ( $left['count'] === $right['count'] ) {
				return strcasecmp( $left['term']->name, $right['term']->name );
			}
			return $right['count'] <=> $left['count'];
		}
	);

	return $counts;
}

/**
 * Most popular browse chips for a category.
 *
 * Listing tags come first. Categories with no tags fall back to features.
 * Tags used on nearly every listing, and generic features, are left out.
 *
 * @param string $category_slug Category slug.
 * @return array<int, array{term: WP_Term, count: int, filter: string}>
 */
function cc_design_category_popular_terms( $category_slug ) {
	$listing_ids = cc_design_category_listing_ids( $category_slug );
	$total       = count( $listing_ids );
	if ( $total < 1 ) {
		return array();
	}

	$skip_features = array( 'website', 'wheelchair', 'wheelchair-accessible' );
	$sources       = array(
		array(
			'taxonomy' => 'listora_listing_tag',
			'filter'   => 'tags',
			'skip'     => array(),
		),
		array(
			'taxonomy' => 'listora_listing_feature',
			'filter'   => 'features',
			'skip'     => $skip_features,
		),
	);

	foreach ( $sources as $source ) {
		$picked = array();
		$counts = cc_design_count_listing_terms( $listing_ids, $source['taxonomy'] );

		foreach ( $counts as $row ) {
			$slug = $row['term']->slug;
			if ( in_array( $slug, $source['skip'], true ) ) {
				continue;
			}
			if ( $row['count'] < 2 ) {
				continue;
			}
			if ( ( $row['count'] / $total ) >= 0.75 ) {
				continue;
			}
			$picked[] = array(
				'term'   => $row['term'],
				'count'  => $row['count'],
				'filter' => $source['filter'],
			);
			if ( count( $picked ) >= 8 ) {
				break;
			}
		}

		if ( $picked ) {
			return $picked;
		}
	}

	return array();
}

/**
 * Markup for the category tag row.
 *
 * @param string $category_slug Category slug.
 * @return string
 */
function cc_design_category_tags_html( $category_slug ) {
	$terms = cc_design_category_popular_terms( $category_slug );
	if ( ! $terms ) {
		return '';
	}

	$base     = home_url( '/listing-category/' . $category_slug . '/' );
	$selected = cc_design_listora_query_arg( $terms[0]['filter'] );
	$html     = '<nav class="cc-category-tags" aria-label="' . esc_attr__( 'Popular tags', 'crucial-crucian-design' ) . '">';

	foreach ( $terms as $row ) {
		$term      = $row['term'];
		$is_active = ( $selected === $term->slug );
		$url       = $is_active ? $base : add_query_arg( 'listora_' . $row['filter'], $term->slug, $base );
		$class     = 'cc-category-tags__chip' . ( $is_active ? ' is-active' : '' );
		$html     .= '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . ( $is_active ? ' aria-current="true"' : '' ) . '>' . esc_html( wp_specialchars_decode( $term->name ) ) . '</a>';
	}

	$html .= '</nav>';

	return $html;
}

/**
 * Replace category breadcrumbs with the popular tag row.
 *
 * @param string $content Post content.
 * @return string
 */
function cc_design_category_intro( $content ) {
	$slug = cc_design_category_slug();
	if ( '' === $slug || ! is_string( $content ) || false === strpos( $content, 'listora-term-archive' ) ) {
		return $content;
	}

	$replacement = '<div class="listora-term-archive cc-category-intro">' . cc_design_category_tags_html( $slug ) . '</div>';
	$updated     = preg_replace( '#<div class="listora-term-archive">.*?</div>#s', $replacement, $content, 1 );

	return is_string( $updated ) ? $updated : $content;
}
add_filter( 'the_content', 'cc_design_category_intro', 20 );
