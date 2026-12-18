<?php
/**
 * Pure matching helpers for listing-page related content.
 *
 * @package Crucial_Crucian_Listing
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lowercase a string and collapse whitespace.
 *
 * @param string $value Raw text.
 * @return string
 */
function cc_listing_normalize( $value ) {
	$value = strtolower( trim( wp_strip_all_tags( (string) $value ) ) );
	$value = preg_replace( '/\s+/', ' ', $value );
	return is_string( $value ) ? $value : '';
}

/**
 * Whether a product SKU is an internal package rather than merchandise.
 *
 * @param string $sku Product SKU.
 * @return bool
 */
function cc_listing_product_excluded( $sku ) {
	$sku = strtolower( trim( (string) $sku ) );
	if ( '' === $sku ) {
		return false;
	}
	return 0 === strpos( $sku, 'cc-ad-credits' ) || 0 === strpos( $sku, 'gd_' );
}

/**
 * Words that are too broad to relate a product to a listing.
 *
 * @return array<int, string>
 */
function cc_listing_product_stopwords() {
	return array(
		'st croix',
		'st. croix',
		'christiansted',
		'frederiksted',
		'virgin islands',
		'usvi',
		'restaurant',
		'government office',
		'american restaurant',
		'place',
		'listing',
	);
}

/**
 * Whether an event belongs with a listing.
 *
 * @param array<string, mixed> $event   Event fields.
 * @param array<string, mixed> $listing Listing fields.
 * @return bool
 */
function cc_listing_event_matches( $event, $listing ) {
	$title     = cc_listing_normalize( isset( $listing['title'] ) ? $listing['title'] : '' );
	$permalink = cc_listing_normalize( isset( $listing['permalink'] ) ? $listing['permalink'] : '' );
	$path      = cc_listing_normalize( isset( $listing['path'] ) ? $listing['path'] : '' );
	$venue     = '';
	if ( isset( $event['venue'] ) && is_array( $event['venue'] ) && isset( $event['venue']['name'] ) ) {
		$venue = cc_listing_normalize( $event['venue']['name'] );
	} elseif ( isset( $event['venue'] ) && is_string( $event['venue'] ) ) {
		$venue = cc_listing_normalize( $event['venue'] );
	}
	$event_title = cc_listing_normalize( isset( $event['title'] ) ? $event['title'] : '' );
	$content     = cc_listing_normalize(
		( isset( $event['content'] ) ? $event['content'] : '' ) . ' ' . ( isset( $event['excerpt'] ) ? $event['excerpt'] : '' )
	);

	if ( '' !== $permalink && false !== strpos( $content, $permalink ) ) {
		return true;
	}
	if ( '' !== $path && strlen( $path ) >= 8 && false !== strpos( $content, $path ) ) {
		return true;
	}
	if ( strlen( $title ) >= 6 && '' !== $venue && ( $venue === $title || false !== strpos( $venue, $title ) || false !== strpos( $title, $venue ) ) ) {
		return true;
	}
	if ( strlen( $title ) >= 6 && false !== strpos( $event_title, $title ) ) {
		return true;
	}
	return false;
}

/**
 * Whether a product is related to a listing.
 *
 * @param array<string, mixed> $product Product fields.
 * @param array<string, mixed> $listing Listing fields.
 * @return bool
 */
function cc_listing_product_matches( $product, $listing ) {
	if ( cc_listing_product_excluded( isset( $product['sku'] ) ? $product['sku'] : '' ) ) {
		return false;
	}
	$haystack = cc_listing_normalize(
		( isset( $product['name'] ) ? $product['name'] : '' ) . ' ' .
		( isset( $product['description'] ) ? $product['description'] : '' ) . ' ' .
		( isset( $product['tags'] ) ? implode( ' ', (array) $product['tags'] ) : '' )
	);
	if ( '' === $haystack ) {
		return false;
	}

	$title = cc_listing_normalize( isset( $listing['title'] ) ? $listing['title'] : '' );
	if ( strlen( $title ) >= 5 && false !== strpos( $haystack, $title ) ) {
		return true;
	}

	$stop   = cc_listing_product_stopwords();
	$labels = array_merge(
		isset( $listing['tags'] ) ? (array) $listing['tags'] : array(),
		isset( $listing['features'] ) ? (array) $listing['features'] : array()
	);
	foreach ( $labels as $label ) {
		$token = cc_listing_normalize( $label );
		if ( strlen( $token ) < 5 || in_array( $token, $stop, true ) ) {
			continue;
		}
		if ( preg_match( '/\b' . preg_quote( $token, '/' ) . '\b/', $haystack ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Whether an activity post is about a listing.
 *
 * @param array<string, mixed> $post    Activity fields.
 * @param array<string, mixed> $listing Listing fields.
 * @return bool
 */
function cc_listing_activity_matches( $post, $listing ) {
	$status  = isset( $post['status'] ) ? (string) $post['status'] : 'published';
	$privacy = isset( $post['privacy'] ) ? (string) $post['privacy'] : 'public';
	if ( 'published' !== $status || 'public' !== $privacy ) {
		return false;
	}

	$listing_id = isset( $listing['id'] ) ? (int) $listing['id'] : 0;
	$meta       = isset( $post['link_meta'] ) ? $post['link_meta'] : array();
	if ( is_string( $meta ) ) {
		$decoded = json_decode( $meta, true );
		$meta    = is_array( $decoded ) ? $decoded : array();
	}
	if ( $listing_id && isset( $meta['listing_id'] ) && (int) $meta['listing_id'] === $listing_id ) {
		return true;
	}

	$link      = cc_listing_normalize( isset( $post['link_url'] ) ? $post['link_url'] : '' );
	$permalink = cc_listing_normalize( isset( $listing['permalink'] ) ? $listing['permalink'] : '' );
	$path      = cc_listing_normalize( isset( $listing['path'] ) ? $listing['path'] : '' );
	if ( '' !== $permalink && '' !== $link && false !== strpos( $link, $permalink ) ) {
		return true;
	}
	if ( '' !== $path && strlen( $path ) >= 8 && '' !== $link && false !== strpos( $link, $path ) ) {
		return true;
	}
	return false;
}
