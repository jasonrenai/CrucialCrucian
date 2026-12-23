<?php
/**
 * Cruise port filters.
 *
 * @package Crucial_Crucian_Cruise
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ports a visitor can filter by. Venue ids match Eventonomy.
 *
 * @return array<string, array{label: string, venue_id: int, listing_id: int, place: string}>
 */
function cc_cruise_ports() {
	return array(
		'frederiksted' => array(
			'label'      => 'Frederiksted',
			'venue_id'   => 6,
			'listing_id' => 45478,
			'place'      => 'Frederiksted, St. Croix',
		),
		'crown-bay'    => array(
			'label'      => 'Crown Bay',
			'venue_id'   => 7,
			'listing_id' => 46599,
			'place'      => 'Crown Bay, St. Thomas',
		),
		'havensight'   => array(
			'label'      => 'Havensight',
			'venue_id'   => 8,
			'listing_id' => 46600,
			'place'      => 'Havensight, St. Thomas',
		),
	);
}

/**
 * Selected port slug, or empty for every port.
 *
 * @param string $raw Query value.
 * @return string
 */
function cc_cruise_selected_port( $raw ) {
	$slug = strtolower( trim( (string) $raw ) );
	return isset( cc_cruise_ports()[ $slug ] ) ? $slug : '';
}

/**
 * Venue id for a port slug, or 0 for every port.
 *
 * @param string $slug Port slug.
 * @return int
 */
function cc_cruise_port_venue_id( $slug ) {
	$ports = cc_cruise_ports();
	return isset( $ports[ $slug ] ) ? (int) $ports[ $slug ]['venue_id'] : 0;
}

/**
 * Port record for an Eventonomy venue id.
 *
 * @param int $venue_id Venue id.
 * @return array{label: string, venue_id: int, listing_id: int, place: string}|null
 */
function cc_cruise_port_for_venue( $venue_id ) {
	foreach ( cc_cruise_ports() as $port ) {
		if ( (int) $port['venue_id'] === (int) $venue_id ) {
			return $port;
		}
	}
	return null;
}

/**
 * Event settings with registration turned off.
 *
 * @param string|null $settings Stored settings JSON.
 * @return string
 */
function cc_cruise_settings_without_rsvp( $settings ) {
	$data = json_decode( (string) $settings, true );
	if ( ! is_array( $data ) ) {
		$data = array();
	}
	if ( isset( $data['registration_mode'] ) && 'none' === $data['registration_mode'] ) {
		return (string) $settings;
	}
	$data['registration_mode'] = 'none';
	$encoded                   = json_encode( $data );
	return is_string( $encoded ) ? $encoded : '{"registration_mode":"none"}';
}
