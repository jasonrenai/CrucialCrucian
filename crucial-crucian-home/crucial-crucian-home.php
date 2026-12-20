<?php
/**
 * Plugin Name: Crucial Crucian Home
 * Plugin URI:  https://crucialcrucian.com/
 * Description: Homepage banner inset, directory rows, and BuddyPress activity status updates.
 * Version:     1.0.3
 * Author:      Crucial Crucian
 * License:     GPL-2.0-or-later
 * Text Domain: crucial-crucian-home
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Crucial_Crucian_Home
 */

defined( 'ABSPATH' ) || exit;

define( 'CC_HOME_VERSION', '1.0.3' );
define( 'CC_HOME_FILE', __FILE__ );
define( 'CC_HOME_DIR', plugin_dir_path( __FILE__ ) );

require_once CC_HOME_DIR . 'includes/rows.php';
require_once CC_HOME_DIR . 'includes/class-cc-home.php';

/**
 * Boot the homepage overrides.
 *
 * @return void
 */
function cc_home_boot() {
	CC_Home::init();
}
add_action( 'plugins_loaded', 'cc_home_boot' );
