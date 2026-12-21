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
 * @return array<string, array{label: string, venue_id: int}>
 */
function cc_cruise_ports() {
	return array(
		'frederiksted' => array(
			'label'    => 'Frederiksted',
			'venue_id' => 6,
		),
		'crown-bay'    => array(
			'label'    => 'Crown Bay',
			'venue_id' => 7,
		),
		'havensight'   => array(
			'label'    => 'Havensight',
			'venue_id' => 8,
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
