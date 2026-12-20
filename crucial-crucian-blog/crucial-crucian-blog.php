<?php
/**
 * Plugin Name: Crucial Crucian Blog
 * Description: Article layout, other-article scroller, and post archives as a card grid beside the directory map.
 * Version: 1.0.5
 * Author: Crucial Crucian
 * Requires at least: 6.5
 * Requires PHP: 8.1
 *
 * @package Crucial_Crucian_Blog
 */

defined( 'ABSPATH' ) || exit;

define( 'CC_BLOG_VERSION', '1.0.5' );
define( 'CC_BLOG_FILE', __FILE__ );
define( 'CC_BLOG_DIR', plugin_dir_path( __FILE__ ) );

require_once CC_BLOG_DIR . 'includes/cc-blog-match.php';
require_once CC_BLOG_DIR . 'includes/class-cc-blog-layout.php';
require_once CC_BLOG_DIR . 'includes/class-cc-blog-article.php';

CC_Blog_Layout::init();
CC_Blog_Article::init();
