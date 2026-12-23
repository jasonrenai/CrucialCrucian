<?php
/**
 * Plugin Name: Crucial Crucian Directory
 * Plugin URI:  https://crucialcrucian.com/
 * Description: Compact site footer, homepage-style related listing scrollers, Virgin Islands locations, and shopping-center listings.
 * Version:     1.1.18
 * Author:      Crucial Crucian
 * License:     GPL-2.0-or-later
 * Text Domain: crucial-crucian-directory
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Crucial_Crucian_Directory
 */

defined( 'ABSPATH' ) || exit;

define( 'CC_DIRECTORY_VERSION', '1.1.18' );
define( 'CC_DIRECTORY_FILE', __FILE__ );
define( 'CC_DIRECTORY_DIR', plugin_dir_path( __FILE__ ) );
define( 'CC_DIRECTORY_URL', plugin_dir_url( __FILE__ ) );

require_once CC_DIRECTORY_DIR . 'includes/data-locations.php';
require_once CC_DIRECTORY_DIR . 'includes/class-cc-directory-locations.php';
require_once CC_DIRECTORY_DIR . 'includes/class-cc-directory-related.php';
require_once CC_DIRECTORY_DIR . 'includes/class-cc-directory-pictures.php';
require_once CC_DIRECTORY_DIR . 'includes/class-cc-directory-footer.php';
require_once CC_DIRECTORY_DIR . 'includes/class-cc-legal-pages.php';

/**
 * Boot plugin services.
 *
 * @return void
 */
function cc_directory_boot() {
	CC_Directory_Locations::init();
	CC_Directory_Related::init();
	CC_Directory_Pictures::init();
	CC_Directory_Footer::init();
	CC_Legal_Pages::init();
}
add_action( 'plugins_loaded', 'cc_directory_boot' );

/**
 * Seed locations, shopping-center listings, and listing assignments.
 *
 * @return void
 */
function cc_directory_activate() {
	CC_Directory_Locations::seed();
	CC_Legal_Pages::seed();
}
register_activation_hook( __FILE__, 'cc_directory_activate' );
