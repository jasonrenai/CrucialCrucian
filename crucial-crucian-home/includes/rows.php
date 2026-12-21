<?php
/**
 * Homepage row list and status-update text.
 *
 * @package Crucial_Crucian_Home
 */

defined( 'ABSPATH' ) || exit;

/**
 * Directory and activity rows shown on the homepage.
 *
 * Cruise ship listings, the events scroller, and member avatars are not rows.
 *
 * @param string $home Site home URL without a trailing slash.
 * @return array<int, array<string, string>>
 */
function cc_home_row_definitions( $home ) {
	$home = rtrim( (string) $home, '/' );

	return array(
		array(
			'title'    => 'Attractions',
			'view_all' => $home . '/listing-category/attractions/',
			'kind'     => 'listings',
			'taxonomy' => 'listora_listing_cat',
			'slug'     => 'attractions',
		),
		array(
			'title'    => 'Beaches',
			'view_all' => $home . '/listing-category/beaches/',
			'kind'     => 'listings',
			'taxonomy' => 'listora_listing_cat',
			'slug'     => 'beaches',
		),
		array(
			'title'    => 'Dining',
			'view_all' => $home . '/listing-category/dining/',
			'kind'     => 'listings',
			'taxonomy' => 'listora_listing_cat',
			'slug'     => 'dining',
		),
		array(
			'title'    => 'Entertainment',
			'view_all' => $home . '/listing-category/entertainment/',
			'kind'     => 'listings',
			'taxonomy' => 'listora_listing_cat',
			'slug'     => 'entertainment',
		),
		array(
			'title'    => 'Excursions',
			'view_all' => $home . '/listing-category/excursions/',
			'kind'     => 'listings',
			'taxonomy' => 'listora_listing_cat',
			'slug'     => 'excursions',
		),
		array(
			'title'    => 'Lodging',
			'view_all' => $home . '/listing-category/lodging/',
			'kind'     => 'listings',
			'taxonomy' => 'listora_listing_cat',
			'slug'     => 'lodging',
		),
		array(
			'title'    => 'Services',
			'view_all' => $home . '/listing-category/services/',
			'kind'     => 'listings',
			'taxonomy' => 'listora_listing_cat',
			'slug'     => 'services',
		),
		array(
			'title'    => 'Shopping',
			'view_all' => $home . '/listing-category/shopping/',
			'kind'     => 'listings',
			'taxonomy' => 'listora_listing_cat',
			'slug'     => 'shopping',
		),
		array(
			'title'    => 'Activity',
			'view_all' => $home . '/activity/',
			'kind'     => 'activity',
			'taxonomy' => '',
			'slug'     => '',
		),
	);
}

/**
 * BuddyPress activity types that are a person's own status update.
 *
 * @return string[]
 */
function cc_home_status_types() {
	return array( 'activity_update', 'activity_status' );
}

/**
 * Sales posts that do not belong in the homepage Activity row.
 *
 * @param string $html Activity content.
 * @return bool
 */
function cc_home_status_is_offtopic( $html ) {
	$text = strtolower( html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' ) );
	$needles = array( 'mary jane', 'maryjane', 'for sale', 'buy now', 'crypto', 'casino', 'viagra' );
	foreach ( $needles as $needle ) {
		if ( false !== strpos( $text, $needle ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Plain text for a status card, trimmed to one short paragraph.
 *
 * @param string $html Activity content.
 * @return string
 */
function cc_home_status_excerpt( $html ) {
	$text = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' );
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	if ( '' === $text ) {
		return '';
	}
	$limit = 180;
	if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > $limit ) {
		return rtrim( mb_substr( $text, 0, $limit - 1 ) ) . '…';
	}
	if ( ! function_exists( 'mb_strlen' ) && strlen( $text ) > $limit ) {
		return rtrim( substr( $text, 0, $limit - 1 ) ) . '…';
	}
	return $text;
}
