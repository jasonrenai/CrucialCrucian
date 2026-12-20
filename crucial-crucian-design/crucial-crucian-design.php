<?php
/**
 * Plugin Name: Crucial Crucian Design
 * Plugin URI:  https://crucialcrucian.com/
 * Description: Quiet chrome, picture-forward cards, and content-first layouts for the public site.
 * Version:     1.0.11
 * Author:      Crucial Crucian
 * License:     GPL-2.0-or-later
 * Text Domain: crucial-crucian-design
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Crucial_Crucian_Design
 */

defined( 'ABSPATH' ) || exit;

define( 'CC_DESIGN_VERSION', '1.0.11' );
define( 'CC_DESIGN_FILE', __FILE__ );
define( 'CC_DESIGN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Front-end styles and layout scripts.
 *
 * @return void
 */
function cc_design_enqueue() {
	if ( is_admin() ) {
		return;
	}

	wp_enqueue_style(
		'cc-design',
		CC_DESIGN_URL . 'assets/design-articles-2.css',
		array(),
		CC_DESIGN_VERSION
	);

	wp_enqueue_script(
		'cc-design',
		CC_DESIGN_URL . 'assets/design.js',
		array(),
		CC_DESIGN_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'cc_design_enqueue', 200 );
