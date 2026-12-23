<?php
/**
 * Plugin Name: Crucial Crucian Cruise Ships
 * Plugin URI:  https://crucialcrucian.com/
 * Description: Cruise Ships page lists port calls on a calendar, with the ports as filters.
 * Version:     1.0.8
 * Author:      Crucial Crucian
 * License:     GPL-2.0-or-later
 * Text Domain: crucial-crucian-cruise
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Crucial_Crucian_Cruise
 */

defined( 'ABSPATH' ) || exit;

define( 'CC_CRUISE_VERSION', '1.0.8' );
define( 'CC_CRUISE_FILE', __FILE__ );
define( 'CC_CRUISE_DIR', plugin_dir_path( __FILE__ ) );

require_once CC_CRUISE_DIR . 'includes/ports.php';
require_once CC_CRUISE_DIR . 'includes/class-cc-cruise.php';

/**
 * Boot the cruise ships page.
 *
 * @return void
 */
function cc_cruise_boot() {
	CC_Cruise::init();
}
add_action( 'plugins_loaded', 'cc_cruise_boot' );
