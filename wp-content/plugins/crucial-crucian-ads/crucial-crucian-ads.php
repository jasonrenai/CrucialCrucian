<?php
/**
 * Plugin Name: Native Flow
 * Description: Native and display ads for Crucial Crucian, with feed and archive frequency, category switches, and account forms.
 * Version: 1.2.13
 * Author: Crucial Crucian
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Crucial_Crucian_Ads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CC_ADS_VERSION', '1.2.13' );
define( 'CC_ADS_FILE', __FILE__ );
define( 'CC_ADS_DIR', plugin_dir_path( __FILE__ ) );

require_once CC_ADS_DIR . 'includes/class-cc-ads.php';
require_once CC_ADS_DIR . 'includes/class-cc-forms.php';

CC_Ads::instance();
CC_Forms::init();
