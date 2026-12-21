<?php
/**
 * Pure helpers for blog archive maps.
 *
 * @package Crucial_Crucian_Blog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Listing category slug that matches a blog category, when one exists.
 *
 * @param string             $blog_slug     Blog category slug.
 * @param array<int, string> $listing_slugs Listing category slugs.
 * @return string
 */
function cc_blog_listing_category_slug( $blog_slug, $listing_slugs ) {
	$blog_slug = sanitize_title( (string) $blog_slug );
	if ( '' === $blog_slug ) {
		return '';
	}
	foreach ( (array) $listing_slugs as $slug ) {
		if ( sanitize_title( (string) $slug ) === $blog_slug ) {
			return $blog_slug;
		}
	}
	return '';
}
