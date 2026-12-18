<?php
/**
 * Blog layout helper tests.
 *
 * @package Crucial_Crucian_Blog
 */

define( 'ABSPATH', __DIR__ );

/**
 * Slug stand-in for the matcher test.
 *
 * @param string $value Raw slug.
 * @return string
 */
function sanitize_title( $value ) {
	$value = strtolower( trim( (string) $value ) );
	$value = preg_replace( '/[^a-z0-9]+/', '-', $value );
	return trim( (string) $value, '-' );
}

require dirname( __DIR__ ) . '/includes/cc-blog-match.php';

$failures = 0;

/**
 * Assert a condition.
 *
 * @param bool   $ok      Result.
 * @param string $message Label.
 * @return void
 */
function cc_assert( $ok, $message ) {
	global $failures;
	if ( $ok ) {
		echo "ok  {$message}\n";
		return;
	}
	$failures++;
	echo "FAIL {$message}\n";
}

$slugs = array( 'beaches', 'attractions', 'services' );

cc_assert( 'beaches' === cc_blog_listing_category_slug( 'beaches', $slugs ), 'matching category slug is kept' );
cc_assert( 'services' === cc_blog_listing_category_slug( 'Services', $slugs ), 'category match ignores case' );
cc_assert( '' === cc_blog_listing_category_slug( 'uncategorized', $slugs ), 'unknown category does not invent a listing category' );
cc_assert( '' === cc_blog_listing_category_slug( '', $slugs ), 'blank category stays blank' );

if ( $failures ) {
	fwrite( STDERR, "{$failures} failed\n" );
	exit( 1 );
}
echo "all passed\n";
