<?php
/**
 * Plugin Name: Crucial Crucian Listing
 * Description: Single listing tags, one contact form, social icons, and related events and products.
 * Version: 1.0.11
 * Author: Crucial Crucian
 * Requires at least: 6.5
 * Requires PHP: 8.1
 *
 * @package Crucial_Crucian_Listing
 */

defined( 'ABSPATH' ) || exit;

define( 'CC_LISTING_VERSION', '1.0.11' );
define( 'CC_LISTING_FILE', __FILE__ );
define( 'CC_LISTING_DIR', plugin_dir_path( __FILE__ ) );

require_once CC_LISTING_DIR . 'includes/cc-listing-match.php';
require_once CC_LISTING_DIR . 'includes/class-cc-listing-page.php';

CC_Listing_Page::init();
