<?php
/**
 * Listing page grouping checks. No WordPress load.
 */

define( 'ABSPATH', __DIR__ );

function wp_strip_all_tags( $text ) {
	return trim( strip_tags( (string) $text ) );
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_url( $url ) {
	return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' );
}

function esc_html__( $text ) {
	return esc_html( $text );
}

require dirname( __DIR__ ) . '/includes/class-cc-listing-page.php';

$failed = 0;

function cc_listing_assert( $label, $condition ) {
	global $failed;
	if ( $condition ) {
		echo "ok  $label\n";
		return;
	}
	$failed++;
	echo "FAIL $label\n";
}

$source = '<section class="port-ship-calls">'
	. '<h2>Ship calls</h2>'
	. '<p>Cruise ship calls at this dock (3), from October 2026 through September 2027. Times are Atlantic.</p>'
	. '<ul>'
	. '<li><a href="https://example.test/event/rhapsody/">04 Oct 2026, 8:00 am–5:00 pm AST · Rhapsody of the Seas at Crown Bay</a></li>'
	. '<li><a href="https://example.test/event/harmony/">20 Oct 2026, 7:00 am–2:30 pm AST · Harmony of the Seas at Crown Bay</a></li>'
	. '<li><a href="https://example.test/event/adventure/">20 Oct 2026, 8:00 am–6:00 pm AST · Adventure of the Seas at Crown Bay</a></li>'
	. '</ul>'
	. '</section>';

$with_css = '<style>.port-ship-calls__day{margin:0}</style><div>' . $source . '</div>';
$grouped  = CC_Listing_Page::group_port_ship_calls( $with_css );

cc_listing_assert( 'times are removed', false === strpos( $grouped, '8:00 am' ) && false === strpos( $grouped, 'AST' ) );
cc_listing_assert( 'atlantic note is removed', false === strpos( $grouped, 'Times are Atlantic' ) );
cc_listing_assert( 'month heading is present', false !== strpos( $grouped, '<h3>October 2026</h3>' ) );
cc_listing_assert( 'shared date is grouped once', 1 === substr_count( $grouped, '<h4>20 Oct 2026</h4>' ) );
cc_listing_assert( 'same-day ships stay together', false !== strpos( $grouped, 'Harmony of the Seas at Crown Bay' ) && false !== strpos( $grouped, 'Adventure of the Seas at Crown Bay' ) );
cc_listing_assert( 'ship links stay', false !== strpos( $grouped, 'https://example.test/event/harmony/' ) );
cc_listing_assert( 'already grouped html is unchanged', $grouped === CC_Listing_Page::group_port_ship_calls( $grouped ) );
cc_listing_assert( 'css class names do not skip grouping', false !== strpos( $grouped, '<div class="port-ship-calls__day">' ) );

$cancelled = '<section class="port-ship-calls"><h2>Ship calls</h2><ul>'
	. '<li><a href="https://example.test/event/cancelled/">19 Nov 2026, 8:00 am–6:00 pm AST · RHAPSODY/SEAS at Frederiksted Pier (cancelled)</a></li>'
	. '</ul></section>';
$cancelled_grouped = CC_Listing_Page::group_port_ship_calls( $cancelled );
cc_listing_assert( 'cancelled note stays', false !== strpos( $cancelled_grouped, 'RHAPSODY/SEAS at Frederiksted Pier (cancelled)' ) );
cc_listing_assert( 'cancelled time is gone', false === strpos( $cancelled_grouped, '8:00 am' ) );

$plain = '<p>No ship calls here.</p>';
cc_listing_assert( 'other listings stay unchanged', $plain === CC_Listing_Page::group_port_ship_calls( $plain ) );

if ( $failed ) {
	echo "$failed failed\n";
	exit( 1 );
}
echo "all passed\n";
