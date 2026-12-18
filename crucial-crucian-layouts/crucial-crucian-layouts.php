<?php
/**
 * Plugin Name: Crucial Crucian Layouts
 * Plugin URI:  https://crucialcrucian.com/
 * Description: Site-wide listing layout styles. Logo images stay fully visible inside the shared card and gallery frames.
 * Version:     1.0.2
 * Author:      Crucial Crucian
 * License:     GPL-2.0-or-later
 * Text Domain: crucial-crucian-layouts
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Crucial_Crucian_Layouts
 */

defined( 'ABSPATH' ) || exit;

define( 'CC_LAYOUTS_VERSION', '1.0.2' );
define( 'CC_LAYOUTS_FILE', __FILE__ );
define( 'CC_LAYOUTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'CC_LAYOUTS_URL', plugin_dir_url( __FILE__ ) );

/**
 * Front-end layout styles for listing cards, galleries, and quick view.
 *
 * @return void
 */
function cc_layouts_enqueue() {
	if ( is_admin() ) {
		return;
	}

	wp_enqueue_style(
		'cc-layouts',
		CC_LAYOUTS_URL . 'assets/layouts.css',
		array(),
		CC_LAYOUTS_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'cc_layouts_enqueue', 100 );
