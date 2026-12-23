<?php
/**
 * Plugin Name: Crucial Crucian Home
 * Plugin URI:  https://crucialcrucian.com/
 * Description: Editable homepage blocks, annual events, and BuddyPress activity status updates.
 * Version:     1.1.31
 * Author:      Crucial Crucian
 * License:     GPL-2.0-or-later
 * Text Domain: crucial-crucian-home
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Crucial_Crucian_Home
 */

defined( 'ABSPATH' ) || exit;

define( 'CC_HOME_VERSION', '1.1.31' );
define( 'CC_HOME_FILE', __FILE__ );
define( 'CC_HOME_DIR', plugin_dir_path( __FILE__ ) );

require_once CC_HOME_DIR . 'includes/rows.php';
require_once CC_HOME_DIR . 'includes/event-scroller.php';
require_once CC_HOME_DIR . 'includes/class-cc-home.php';
require_once CC_HOME_DIR . 'includes/class-cc-home-blocks.php';
require_once CC_HOME_DIR . 'includes/class-cc-listing-activity.php';
require_once CC_HOME_DIR . 'includes/homepage-blocks.php';

/**
 * Boot the homepage overrides.
 *
 * @return void
 */
function cc_home_boot() {
	CC_Home::init();
	CC_Home_Blocks::init();
	CC_Listing_Activity::init();
}
add_action( 'plugins_loaded', 'cc_home_boot' );
