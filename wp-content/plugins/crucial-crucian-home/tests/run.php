<?php
/**
 * Homepage row and status-excerpt checks. No WordPress load.
 */

define( 'ABSPATH', __DIR__ );

function wp_strip_all_tags( $text ) {
	return trim( preg_replace( '/<[^>]+>/', '', (string) $text ) );
}

require dirname( __DIR__ ) . '/includes/rows.php';
require dirname( __DIR__ ) . '/includes/class-cc-listing-activity.php';

$failed = 0;

function cc_home_assert( $label, $condition ) {
	global $failed;
	if ( $condition ) {
		echo "ok  $label\n";
		return;
	}
	$failed++;
	echo "FAIL $label\n";
}

$rows   = cc_home_row_definitions( 'https://example.test' );
$titles = array_column( $rows, 'title' );
$kinds  = array_column( $rows, 'kind' );

cc_home_assert( 'no cruise ships row', ! in_array( 'Cruise Ships', $titles, true ) );
cc_home_assert( 'no events scroller', ! in_array( 'Events', $titles, true ) );
cc_home_assert( 'no social members row', ! in_array( 'Social', $titles, true ) );
cc_home_assert( 'activity row is last', 'Activity' === $titles[ count( $titles ) - 1 ] );
cc_home_assert( 'activity kind', in_array( 'activity', $kinds, true ) );
cc_home_assert( 'activity links to the directory', '/activity/' === substr( $rows[ count( $rows ) - 1 ]['view_all'], -10 ) );
cc_home_assert( 'dining remains', in_array( 'Dining', $titles, true ) );
cc_home_assert( 'status types', array( 'activity_update', 'activity_status' ) === cc_home_status_types() );

$mention = cc_home_status_excerpt( '<a class="bp-suggestions-mention" href="https://example.test/members/aducard/">@aducard</a> Hey hey' );
cc_home_assert( 'mention becomes plain text', '@aducard Hey hey' === $mention );

$long = cc_home_status_excerpt( str_repeat( 'word ', 80 ) );
cc_home_assert( 'long status is trimmed', mb_strlen( $long ) <= 180 && '…' === mb_substr( $long, -1 ) );
cc_home_assert( 'empty html is empty', '' === cc_home_status_excerpt( '<p>   </p>' ) );
cc_home_assert( 'sales post is off topic', cc_home_status_is_offtopic( 'Mary Janes for sale this weekend' ) );
cc_home_assert( 'island update stays', ! cc_home_status_is_offtopic( 'Sunset at Rainbow Beach tonight' ) );
cc_home_assert( 'listing announcement is detected', CC_Listing_Activity::content_announces_listing( 'added a new listing' ) );
cc_home_assert( 'member post is not a listing announcement', ! CC_Listing_Activity::content_announces_listing( 'Sunset at Rainbow Beach tonight' ) );
cc_home_assert( 'listing card is dropped', CC_Listing_Activity::is_listing_added_card( array( 'type' => 'listing', 'content' => 'added a new listing' ) ) );
cc_home_assert( 'event card stays', ! CC_Listing_Activity::is_listing_added_card( array( 'type' => 'event', 'content' => 'scheduled an event' ) ) );
cc_home_assert( 'review card stays', ! CC_Listing_Activity::is_listing_added_card( array( 'type' => 'listing', 'content' => 'reviewed a listing', 'link_meta' => array( 'listing_id' => 12, 'review_id' => 4 ) ) ) );

if ( $failed ) {
	echo "$failed failed\n";
	exit( 1 );
}
echo "all passed\n";
