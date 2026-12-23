<?php
/**
 * Plugin Name: Crucial Crucian Design
 * Plugin URI:  https://crucialcrucian.com/
 * Description: Quiet chrome, picture-forward cards, and content-first layouts for the public site.
 * Version:     1.0.74
 * Author:      Crucial Crucian
 * License:     GPL-2.0-or-later
 * Text Domain: crucial-crucian-design
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Crucial_Crucian_Design
 */

defined( 'ABSPATH' ) || exit;

define( 'CC_DESIGN_VERSION', '1.0.74' );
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
		'cc-design',
		CC_DESIGN_URL . 'assets/design-pages-45.css',
		array(),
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
 * Enqueue Spectra Pro assets used by the pre-footer wave row.
 *
 * @return void
 */
function cc_design_enqueue_wave_blocks() {
	if ( is_admin() || ! class_exists( 'WP_Block_Type_Registry' ) ) {
		return;
	}

	$registry = WP_Block_Type_Registry::get_instance();
	foreach ( array( 'spectra/container', 'spectra-pro/svg-animators', 'spectra-pro/svg-animator' ) as $name ) {
		$type = $registry->get_registered( $name );
		if ( ! $type ) {
			continue;
		}
		foreach ( (array) $type->style_handles as $handle ) {
			wp_enqueue_style( $handle );
		}
		foreach ( (array) $type->view_script_handles as $handle ) {
			wp_enqueue_script( $handle );
		}
		if ( ! empty( $type->view_script_module_ids ) ) {
			foreach ( (array) $type->view_script_module_ids as $module_id ) {
				wp_enqueue_script_module( $module_id );
			}
		}
	}
}
add_action( 'wp_enqueue_scripts', 'cc_design_enqueue_wave_blocks', 210 );

/**
 * One Spectra Pro SVG animator wave.
 *
 * @param string $color Wave fill.
 * @param string $path  SVG path data.
 * @param int    $delay Animation delay in milliseconds.
 * @return array<string, mixed>
 */
function cc_design_wave_block( $color, $path, $delay ) {
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 160" preserveAspectRatio="none"><path fill="' . esc_attr( $color ) . '" d="' . esc_attr( $path ) . '"></path></svg>';

	return array(
		'blockName'    => 'spectra-pro/svg-animator',
		'attrs'        => array(
			'svgIcon'            => $svg,
			'fillColor'          => $color,
			'fillBehavior'       => 'always',
			'animationType'      => 'fade',
			'animationTrigger'   => 'viewport',
			'animationDuration'  => 1400,
			'animationDelay'     => $delay,
			'size'               => '100%',
			'accessibilityMode'  => '',
		),
		'innerBlocks'  => array(),
		'innerHTML'    => '',
		'innerContent' => array(),
	);
}

/**
 * Pre-footer wave row built from Spectra and Spectra Pro blocks.
 *
 * @return string
 */
function cc_design_prefooter_markup() {
	$waves = array(
		array( '#C5E4DE', 'M0,78 C180,28 360,118 540,70 C720,22 900,112 1080,64 C1260,16 1350,86 1440,52 L1440,160 L0,160 Z', 0 ),
		array( '#7FBFB4', 'M0,86 C200,42 380,124 580,78 C780,32 960,118 1140,74 C1280,42 1360,96 1440,68 L1440,160 L0,160 Z', 80 ),
		array( '#3AA3A4', 'M0,92 C160,54 340,128 540,86 C740,44 920,126 1120,82 C1280,50 1360,104 1440,78 L1440,160 L0,160 Z', 160 ),
		array( '#1A7A86', 'M0,98 C190,64 370,132 560,94 C750,56 940,130 1130,90 C1290,62 1370,110 1440,86 L1440,160 L0,160 Z', 240 ),
		array( '#0D4D58', 'M0,106 C210,76 390,136 580,104 C770,72 950,134 1140,100 C1300,76 1380,116 1440,96 L1440,160 L0,160 Z', 320 ),
		array( '#06262C', 'M0,114 C180,92 400,140 600,112 C800,84 980,138 1160,110 C1310,90 1380,122 1440,106 L1440,160 L0,160 Z', 400 ),
		array( '#03161A', 'M0,124 C220,108 420,142 640,122 C860,102 1040,140 1220,120 C1340,108 1400,128 1440,118 L1440,160 L0,160 Z', 480 ),
	);

	$inner = array();
	foreach ( $waves as $index => $wave ) {
		$inner[] = cc_design_wave_block( $wave[0], $wave[1], $wave[2] );
	}

	$blocks = array(
		array(
			'blockName'    => 'spectra/container',
			'attrs'        => array(
				'anchor'             => 'cc-prefooter',
				'align'              => 'full',
				'variationSelected'  => true,
				'backgroundColor'    => '#F4F7F6',
				'layout'             => array(
					'type'        => 'flex',
					'orientation' => 'vertical',
					'flexWrap'    => 'nowrap',
				),
			),
			'innerBlocks'  => array(
				array(
					'blockName'    => 'spectra-pro/svg-animators',
					'attrs'        => array(
						'align'  => 'full',
						'layout' => array(
							'type'               => 'flex',
							'flexWrap'           => 'nowrap',
							'justifyContent'     => 'center',
							'verticalAlignment'  => 'bottom',
						),
					),
					'innerBlocks'  => $inner,
					'innerHTML'    => '',
					'innerContent' => array_fill( 0, count( $inner ), null ),
				),
			),
			'innerHTML'    => '',
			'innerContent' => array( null ),
		),
	);

	$html = '';
	foreach ( $blocks as $block ) {
		$html .= render_block( $block );
	}

	return $html;
}

/**
 * Print the Spectra Pro wave row before the site footer.
 *
 * @return void
 */
function cc_design_render_prefooter() {
	if ( is_admin() ) {
		return;
	}

	echo cc_design_prefooter_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_footer', 'cc_design_render_prefooter', 0 );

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
