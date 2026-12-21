<?php
/**
 * Matching tests that do not need WordPress.
 *
 * @package Crucial_Crucian_Listing
 */

define( 'ABSPATH', __DIR__ );

/**
 * Minimal tag stripper for the matcher tests.
 *
 * @param string $text Text.
 * @return string
 */
function wp_strip_all_tags( $text ) {
	return trim( strip_tags( (string) $text ) );
}

require dirname( __DIR__ ) . '/includes/cc-listing-match.php';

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

$pier = array(
	'id'        => 45478,
	'title'     => 'Frederiksted Pier',
	'permalink' => 'https://example.test/listing/frederiksted-pier/',
	'path'      => '/listing/frederiksted-pier/',
	'tags'      => array(),
	'features'  => array( 'Cruise Ship', 'Water View' ),
);

cc_assert(
	cc_listing_event_matches(
		array(
			'title'   => 'RHAPSODY/SEAS at Frederiksted Pier',
			'venue'   => array( 'name' => 'Frederiksted Pier' ),
			'content' => 'See https://example.test/listing/frederiksted-pier/',
			'status'  => 'published',
		),
		$pier
	),
	'pier event matches venue and listing link'
);

cc_assert(
	! cc_listing_event_matches(
		array(
			'title'   => 'Harbor night market',
			'venue'   => array( 'name' => 'Christiansted Boardwalk' ),
			'content' => 'An evening in town.',
		),
		$pier
	),
	'unrelated event does not match the pier'
);

cc_assert( cc_listing_product_excluded( 'cc-ad-credits-starter' ), 'ad credits are excluded' );
cc_assert( cc_listing_product_excluded( 'gd_place-package-1' ), 'directory packages are excluded' );
cc_assert( ! cc_listing_product_excluded( '' ), 'blank sku is merchandise' );

cc_assert(
	! cc_listing_product_matches(
		array(
			'sku'         => '',
			'name'        => 'Tropical Seashell Hawaiian Shirt — Men’s Beach Aloha Shirt',
			'description' => 'Ocean print',
			'tags'        => array(),
		),
		$pier
	),
	'pier features do not pull unrelated merch'
);

$beach = $pier;
$beach['title'] = 'Cane Bay Beach';
$beach['tags']  = array( 'Beach' );
cc_assert(
	cc_listing_product_matches(
		array(
			'sku'         => '',
			'name'        => 'Tropical Seashell Hawaiian Shirt — Men’s Beach Aloha Shirt',
			'description' => '',
			'tags'        => array(),
		),
		$beach
	),
	'beach tag matches a beach shirt'
);

cc_assert(
	! cc_listing_product_matches(
		array(
			'sku'         => 'cc-ad-credits-starter',
			'name'        => 'Ad credits — Starter',
			'description' => 'Cane Bay Beach',
			'tags'        => array(),
		),
		$beach
	),
	'excluded products stay hidden even when the text matches'
);

$legislature = array(
	'id'        => 47711,
	'title'     => 'Legislature of the Virgin Islands St. Croix',
	'permalink' => 'https://example.test/listing/legislature-of-the-virgin-islands-st-croix/',
	'path'      => '/listing/legislature-of-the-virgin-islands-st-croix/',
	'tags'      => array( 'Government office' ),
	'features'  => array(),
);

cc_assert(
	cc_listing_activity_matches(
		array(
			'status'    => 'published',
			'privacy'   => 'public',
			'link_url'  => 'https://example.test/listing/legislature-of-the-virgin-islands-st-croix/',
			'link_meta' => array( 'listing_id' => 47711 ),
		),
		$legislature
	),
	'listing activity matches listing id'
);

cc_assert(
	! cc_listing_activity_matches(
		array(
			'status'    => 'published',
			'privacy'   => 'public',
			'link_url'  => 'https://example.test/listing/frederiksted-pier/',
			'link_meta' => array( 'listing_id' => 45478 ),
		),
		$legislature
	),
	'activity for another listing does not match'
);

cc_assert(
	! cc_listing_activity_matches(
		array(
			'status'    => 'published',
			'privacy'   => 'private',
			'link_url'  => 'https://example.test/listing/legislature-of-the-virgin-islands-st-croix/',
			'link_meta' => array( 'listing_id' => 47711 ),
		),
		$legislature
	),
	'private activity stays hidden'
);

if ( $failures ) {
	fwrite( STDERR, "{$failures} failed\n" );
	exit( 1 );
}
echo "all passed\n";
