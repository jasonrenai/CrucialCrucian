<?php
/**
 * Plugin Name: Crucial Crucian Design
 * Plugin URI:  https://crucialcrucian.com/
 * Description: Quiet chrome, picture-forward cards, and content-first layouts for the public site.
 * Version:     1.0.112
 * Author:      Crucial Crucian
 * License:     GPL-2.0-or-later
 * Text Domain: crucial-crucian-design
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Crucial_Crucian_Design
 */

defined( 'ABSPATH' ) || exit;

define( 'CC_DESIGN_VERSION', '1.0.112' );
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
		CC_DESIGN_URL . 'assets/design-pages-70.css',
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

/**
 * Marketplace archive URL.
 *
 * @return string
 */
function cc_design_marketplace_url() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'shop' );
		if ( is_string( $url ) && $url ) {
			return $url;
		}
	}

	$page = get_page_by_path( 'marketplace' );
	if ( $page && 'publish' === $page->post_status ) {
		$url = get_permalink( $page );
		if ( is_string( $url ) && $url ) {
			return $url;
		}
	}

	return home_url( '/marketplace/' );
}

/**
 * Keep a Marketplace link in the Spectra header when the saved block omits it.
 *
 * @param string $block_content Rendered block HTML.
 * @param array  $block         Block data.
 * @return string
 */
function cc_design_header_marketplace_link( $block_content, $block ) {
	if ( ! is_string( $block_content ) || false === strpos( $block_content, 'cc-spectra-header' ) ) {
		return $block_content;
	}

	if ( false !== strpos( $block_content, 'spectra-button__link">Marketplace' ) ) {
		return $block_content;
	}

	$url  = esc_url( cc_design_marketplace_url() );
	$item = '<a href="' . $url . '" class="wp-block-button__link wp-element-button wp-block-spectra-button spectra-has-gap cc-nav-marketplace">'
		. '<svg class="spectra-button__icon spectra-button__icon-position-before spectra-icon" xmlns="https://www.w3.org/2000/svg" viewBox="0 0 576 512" fill="currentColor" focusable="false" aria-hidden="true"><path d="M547.6 103.8L490.3 13.1C485.2 5 476.1 0 466.4 0L109.6 0C99.9 0 90.8 5 85.7 13.1L28.4 103.8c-29.6 46.8-3.4 111.9 51.9 119.4c4 .5 8.1 .8 12.1 .8c26.1 0 49.3-11.4 65.2-29.5c15.9 18.1 39.1 29.5 65.2 29.5c26.1 0 49.3-11.4 65.2-29.5c15.9 18.1 39.1 29.5 65.2 29.5c26.2 0 49.3-11.4 65.2-29.5c16 18.1 39.1 29.5 65.2 29.5c4.1 0 8.1-.3 12.1-.8c55.5-7.4 81.8-72.5 52.1-119.4zM499.7 254.9c0 0 0 0 0 0c-5.3 .7-10.7 1.1-16.2 1.1c-12.4 0-24.3-1.9-35.4-5.3L448 384l-320 0 0-133.4c-11.2 3.5-23.2 5.4-35.6 5.4c-5.5 0-11-.4-16.3-1.1l0 145.1c0 35.3 28.7 64 64 64l320 0c35.3 0 64-28.7 64-64l0-145.1z"/></svg>'
		. '<span class="spectra-button__link">Marketplace</span></a>';

	$updated = preg_replace(
		'#(<span class="spectra-button__link">Shopping</span></a>)#',
		'$1' . $item,
		$block_content,
		1
	);

	if ( is_string( $updated ) && $updated !== $block_content ) {
		return $updated;
	}

	$updated = preg_replace(
		'#(<span class="spectra-button__link">Social</span></a>)#',
		$item . '$1',
		$block_content,
		1
	);

	return is_string( $updated ) ? $updated : $block_content;
}
add_filter( 'render_block', 'cc_design_header_marketplace_link', 20, 2 );

/**
 * Social URL used by the public header.
 *
 * @return string
 */
function cc_design_social_url() {
	return home_url( '/activity/' );
}

/**
 * Bookmarks URL for a signed-in member.
 *
 * @return string
 */
function cc_design_bookmarks_url() {
	return home_url( '/me/bookmarks/' );
}

/**
 * My Listings URL.
 *
 * @return string
 */
function cc_design_my_listings_url() {
	$page_id = (int) get_option( 'wb_listora_dashboard_page_id' );
	if ( $page_id > 0 ) {
		$url = get_permalink( $page_id );
		if ( is_string( $url ) && $url ) {
			return $url;
		}
	}

	return home_url( '/my-listings/' );
}

/**
 * Logged-out header actions for visitor destinations.
 *
 * @return string
 */
function cc_design_visitor_actions_html() {
	if ( is_user_logged_in() ) {
		return '';
	}

	$items = array(
		array(
			'label' => __( 'Social', 'crucial-crucian-design' ),
			'url'   => cc_design_social_url(),
			'class' => 'cc-visitor-action cc-visitor-action--social',
		),
		array(
			'label' => __( 'My Listings', 'crucial-crucian-design' ),
			'url'   => cc_design_my_listings_url(),
			'class' => 'cc-visitor-action cc-visitor-action--listings',
		),
		array(
			'label' => __( 'Bookmarks', 'crucial-crucian-design' ),
			'url'   => cc_design_bookmarks_url(),
			'class' => 'cc-visitor-action cc-visitor-action--bookmarks',
		),
	);

	$html = '<nav class="cc-visitor-actions" aria-label="' . esc_attr__( 'Visitor destinations', 'crucial-crucian-design' ) . '">';
	foreach ( $items as $item ) {
		$html .= '<a class="' . esc_attr( $item['class'] ) . '" href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['label'] ) . '</a>';
	}
	$html .= '</nav>';

	return $html;
}

/**
 * Print visitor header actions for logged-out visitors.
 *
 * @return void
 */
function cc_design_print_visitor_actions() {
	if ( is_admin() ) {
		return;
	}

	$html = cc_design_visitor_actions_html();
	if ( '' === $html ) {
		return;
	}

	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_footer', 'cc_design_print_visitor_actions', 5 );
