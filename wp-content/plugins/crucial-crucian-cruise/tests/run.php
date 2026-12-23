<?php
/**
 * Port filter checks. No WordPress load.
 */

define( 'ABSPATH', __DIR__ );
require dirname( __DIR__ ) . '/includes/ports.php';

$failed = 0;

function cc_cruise_assert( $label, $condition ) {
	global $failed;
	if ( $condition ) {
		echo "ok  $label\n";
		return;
	}
	$failed++;
	echo "FAIL $label\n";
}

$ports = cc_cruise_ports();
cc_cruise_assert( 'three ports', 3 === count( $ports ) );
cc_cruise_assert( 'frederiksted venue', 6 === cc_cruise_port_venue_id( 'frederiksted' ) );
cc_cruise_assert( 'crown bay venue', 7 === cc_cruise_port_venue_id( 'crown-bay' ) );
cc_cruise_assert( 'havensight venue', 8 === cc_cruise_port_venue_id( 'havensight' ) );
cc_cruise_assert( 'unknown port is all ports', '' === cc_cruise_selected_port( 'st-thomas' ) );
cc_cruise_assert( 'port slug is normalized', 'crown-bay' === cc_cruise_selected_port( ' Crown-Bay ' ) );
cc_cruise_assert( 'all ports has no venue', 0 === cc_cruise_port_venue_id( '' ) );
cc_cruise_assert( 'frederiksted listing', 45478 === (int) cc_cruise_port_for_venue( 6 )['listing_id'] );
cc_cruise_assert( 'crown bay listing', 46599 === (int) cc_cruise_port_for_venue( 7 )['listing_id'] );
cc_cruise_assert( 'havensight listing', 46600 === (int) cc_cruise_port_for_venue( 8 )['listing_id'] );
cc_cruise_assert( 'unknown venue has no port', null === cc_cruise_port_for_venue( 1 ) );
cc_cruise_assert( 'rsvp settings become none', '{"registration_mode":"none"}' === cc_cruise_settings_without_rsvp( '{"registration_mode":"rsvp"}' ) );
cc_cruise_assert( 'none settings stay unchanged', '{"registration_mode":"none"}' === cc_cruise_settings_without_rsvp( '{"registration_mode":"none"}' ) );
$kept = json_decode( cc_cruise_settings_without_rsvp( '{"image":"ship.jpg","registration_mode":"rsvp"}' ), true );
cc_cruise_assert( 'other settings are kept', is_array( $kept ) && 'ship.jpg' === $kept['image'] && 'none' === $kept['registration_mode'] );

if ( $failed ) {
	echo "$failed failed\n";
	exit( 1 );
}
echo "all passed\n";
