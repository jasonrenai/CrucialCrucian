<?php
/**
 * Plugin Name: Crucial Crucian Search
 * Plugin URI:  https://crucialcrucian.com/
 * Description: Header listing search with autocomplete, mobile Near me, and directory-style search results.
 * Version:     1.0.2
 * Author:      Crucial Crucian
 * License:     GPL-2.0-or-later
 * Text Domain: crucial-crucian-search
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Crucial_Crucian_Search
 */

defined( 'ABSPATH' ) || exit;

define( 'CC_SEARCH_VERSION', '1.0.2' );
define( 'CC_SEARCH_FILE', __FILE__ );
define( 'CC_SEARCH_DIR', plugin_dir_path( __FILE__ ) );
define( 'CC_SEARCH_URL', plugin_dir_url( __FILE__ ) );

/**
 * Front-end assets for header autocomplete and Near me.
 *
 * @return void
 */
function cc_search_enqueue_assets() {
	if ( is_admin() ) {
		return;
	}

	wp_enqueue_style(
		'cc-header-search',
		CC_SEARCH_URL . 'assets/css/header-search.css',
		array(),
		CC_SEARCH_VERSION
	);

	wp_enqueue_script(
		'cc-header-search',
		CC_SEARCH_URL . 'assets/js/header-search.js',
		array(),
		CC_SEARCH_VERSION,
		true
	);

	wp_localize_script(
		'cc-header-search',
		'ccHeaderSearch',
		array(
			'suggestUrl'   => rest_url( 'listora/v1/search/suggest' ),
			'locationsUrl' => rest_url( 'wp/v2/listing-locations' ),
			'listingsUrl'  => home_url( '/listings/' ),
			'radius'       => 5,
			'i18n'         => array(
				'searchListings' => __( 'Search listings', 'crucial-crucian-search' ),
				'noMatches'      => __( 'No matches', 'crucial-crucian-search' ),
				'nearMe'         => __( 'Near me', 'crucial-crucian-search' ),
				'locating'       => __( 'Finding your location…', 'crucial-crucian-search' ),
				'geoDenied'      => __( 'Location access was denied.', 'crucial-crucian-search' ),
				'geoUnsupported' => __( 'Location is not available in this browser.', 'crucial-crucian-search' ),
				'seeAll'         => __( 'See all results', 'crucial-crucian-search' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'cc_search_enqueue_assets', 140 );

/**
 * Send WordPress search results to the listings directory.
 * That page already uses the archive 50/50 map layout.
 *
 * @return void
 */
function cc_search_redirect_to_directory() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( ! is_search() ) {
		return;
	}

	$query = get_search_query();
	$args  = array();
	if ( '' !== $query ) {
		$args['listora_keyword'] = $query;
	}

	$location = isset( $_GET['listora_location'] ) ? sanitize_text_field( wp_unslash( $_GET['listora_location'] ) ) : '';
	if ( '' !== $location ) {
		$args['listora_location'] = $location;
	}

	wp_safe_redirect( add_query_arg( $args, home_url( '/listings/' ) ), 302 );
	exit;
}
add_action( 'template_redirect', 'cc_search_redirect_to_directory', -1 );

/**
 * Replace the header search form after the child theme rewrite.
 *
 * @return void
 */
function cc_search_buffer_start() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	ob_start( 'cc_search_rewrite_header' );
}
add_action( 'template_redirect', 'cc_search_buffer_start', 0 );

/**
 * Swap the header form and point the mobile search icon at listing search.
 *
 * @param string $html Full page HTML.
 * @return string
 */
function cc_search_rewrite_header( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}

	$form  = cc_search_header_form_html();
	$start = strpos( $html, '<form class="bn-search-form' );
	if ( false !== $start ) {
		$end = strpos( $html, '</form>', $start );
		if ( false !== $end ) {
			$html = substr( $html, 0, $start ) . $form . substr( $html, $end + 7 );
		}
	}

	$icon = strpos( $html, '<a class="bn-header-search"' );
	if ( false !== $icon ) {
		$icon_end = strpos( $html, '>', $icon );
		if ( false !== $icon_end ) {
			$replacement = '<a class="bn-header-search cc-header-search-toggle" href="' . esc_url( home_url( '/listings/' ) ) . '" aria-label="' . esc_attr__( 'Search listings', 'crucial-crucian-search' ) . '">';
			$html        = substr( $html, 0, $icon ) . $replacement . substr( $html, $icon_end + 1 );
		}
	}

	return $html;
}

/**
 * Header search markup: keyword, location, suggestions, and Near me.
 *
 * @return string
 */
function cc_search_header_form_html() {
	$keyword  = isset( $_GET['listora_keyword'] ) ? sanitize_text_field( wp_unslash( $_GET['listora_keyword'] ) ) : '';
	$location = isset( $_GET['listora_location'] ) ? sanitize_text_field( wp_unslash( $_GET['listora_location'] ) ) : '';
	if ( '' === $keyword && is_search() ) {
		$keyword = get_search_query();
	}

	return '<form class="bn-search-form cc-header-search" role="search" action="' . esc_url( home_url( '/listings/' ) ) . '" method="get" data-cc-header-search>'
		. '<label class="screen-reader-text" for="cc-header-keyword">' . esc_html__( 'Search listings', 'crucial-crucian-search' ) . '</label>'
		. '<div class="bn-search-input-wrap cc-header-search__field">'
		. '<input type="search" id="cc-header-keyword" name="listora_keyword" class="bn-input bn-search-input" placeholder="' . esc_attr__( 'Search listings…', 'crucial-crucian-search' ) . '" value="' . esc_attr( $keyword ) . '" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="cc-header-keyword-suggestions" aria-haspopup="listbox">'
		. '<div id="cc-header-keyword-suggestions" class="cc-header-search__suggestions" role="listbox" hidden></div>'
		. '</div>'
		. '<label class="screen-reader-text" for="cc-header-location">' . esc_html__( 'Location', 'crucial-crucian-search' ) . '</label>'
		. '<div class="bn-search-input-wrap cc-header-search__location cc-header-search__field">'
		. '<input type="search" id="cc-header-location" name="listora_location" class="bn-input bn-search-input" placeholder="' . esc_attr__( 'Location…', 'crucial-crucian-search' ) . '" value="' . esc_attr( $location ) . '" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="cc-header-location-suggestions" aria-haspopup="listbox">'
		. '<button type="button" class="cc-header-search__near-me" data-cc-near-me title="' . esc_attr__( 'Find listings near me', 'crucial-crucian-search' ) . '" aria-label="' . esc_attr__( 'Find listings near your location', 'crucial-crucian-search' ) . '">'
		. '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polygon points="3 11 22 2 13 21 11 13 3 11"></polygon></svg>'
		. '<span class="cc-header-search__near-me-label">' . esc_html__( 'Near me', 'crucial-crucian-search' ) . '</span>'
		. '</button>'
		. '<div id="cc-header-location-suggestions" class="cc-header-search__suggestions" role="listbox" hidden></div>'
		. '</div>'
		. '<input type="hidden" name="listora_lat" value="" data-cc-lat disabled>'
		. '<input type="hidden" name="listora_lng" value="" data-cc-lng disabled>'
		. '<input type="hidden" name="listora_radius" value="" data-cc-radius disabled>'
		. '<input type="hidden" name="listora_sort" value="" data-cc-sort disabled>'
		. '<p class="cc-header-search__status" data-cc-search-status hidden></p>'
		. '</form>';
}
