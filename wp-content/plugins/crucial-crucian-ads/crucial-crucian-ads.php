<?php
/**
 * Plugin Name: Crucial Crucian Ads
 * Description: Header, post, BuddyNext, and archive ads, with feed and archive frequency, category switches, and a shorter advertiser signup path.
 * Version: 1.1.1
 * Author: Crucial Crucian
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Crucial_Crucian_Ads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CC_ADS_VERSION', '1.1.1' );
define( 'CC_ADS_FILE', __FILE__ );
define( 'CC_ADS_DIR', plugin_dir_path( __FILE__ ) );

require_once CC_ADS_DIR . 'includes/class-cc-ads.php';

CC_Ads::instance();
