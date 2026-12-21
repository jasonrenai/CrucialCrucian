<?php
/**
 * Blog single and archive layout.
 *
 * @package Crucial_Crucian_Blog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Layout adjustments for posts.
 */
class CC_Blog_Layout {

	/**
	 * Hook layout behavior.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 160 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'wb_listora_map_query_args', array( __CLASS__, 'map_query_args' ), 10, 1 );
		add_action( 'wp_footer', array( __CLASS__, 'render_archive_map' ), 5 );
	}

	/**
	 * Whether this request is the blog index or a post taxonomy archive.
	 *
	 * @return bool
	 */
	public static function is_post_archive() {
		if ( is_admin() || is_singular() ) {
			return false;
		}
		return is_home() || is_category() || is_tag() || is_date();
	}

	/**
	 * Mark post archives so the map can sit beside the grid.
	 *
	 * @param array<int, string> $classes Body classes.
	 * @return array<int, string>
	 */
	public static function body_class( $classes ) {
		if ( self::is_post_archive() ) {
			$classes[] = 'cc-post-archive';
		}
		return $classes;
	}

	/**
	 * Limit the archive map to the matching listing category.
	 *
	 * @param array<string, mixed> $args Map search arguments.
	 * @return array<string, mixed>
	 */
	public static function map_query_args( $args ) {
		if ( ! is_category() || ! is_array( $args ) ) {
			return $args;
		}
		$term = get_queried_object();
		if ( ! $term || empty( $term->slug ) || ! taxonomy_exists( 'listora_listing_cat' ) ) {
			return $args;
		}
		$listing_slugs = get_terms(
			array(
				'taxonomy'   => 'listora_listing_cat',
				'fields'     => 'slugs',
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $listing_slugs ) ) {
			return $args;
		}
		$slug = cc_blog_listing_category_slug( $term->slug, $listing_slugs );
		if ( '' !== $slug ) {
			$args['category'] = $slug;
		}
		return $args;
	}

	/**
	 * Styles for the single post column and the archive map split.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( ! is_singular( 'post' ) && ! self::is_post_archive() ) {
			return;
		}
		$css = 'body.single-post .site-content>.container{max-width:1200px !important;width:100% !important;margin-left:auto !important;margin-right:auto !important;padding-left:15px !important;padding-right:15px !important;box-sizing:border-box !important}'
			. 'body.single-post .site-content-grid{display:block !important}'
			. 'body.single-post .widget-area{display:none !important}'
			. 'body.single-post .content-wrapper{width:100% !important;max-width:1170px !important;margin:0 !important;float:none !important}'
			. 'body.single-post article.wb-grid-view{width:100% !important;max-width:760px !important;margin:0 !important;float:none !important}'
			. 'body.single-post .entry-header,body.single-post .rg-post-content,body.single-post .entry-content{max-width:100% !important;width:100% !important}'
			. 'body.single-post .entry-title{margin:0 0 12px !important;line-height:1.2 !important}'
			. 'body.single-post .entry-content{font-size:18px !important;line-height:1.65 !important}'
			. 'body.single-post .entry-content h2,body.single-post .entry-content h3{margin:1.5em 0 .45em !important;line-height:1.25 !important}'
			. 'body.single-post .entry-content p{margin:0 0 1.1em !important}'
			. 'body.single-post .rg-post-thumbnail,body.single-post .wp-post-image,body.single-post .entry-content img{display:block !important;width:100% !important;max-width:100% !important;height:auto !important}'
			. 'body.single-post .entry-content .wbam-placement,body.single-post .entry-content .wbam-placement img{max-width:100% !important;width:100% !important;height:auto !important}'
			. 'body.single-post .cc-article-row,body.single-post .comments-area{max-width:760px !important;width:100% !important}'
			. 'body.cc-post-archive .content-wrapper{display:grid !important;grid-template-columns:minmax(0,1.15fr) minmax(320px,.85fr) !important;column-gap:24px !important;row-gap:16px !important;align-items:start !important}'
			. 'body.cc-post-archive .page-header,body.cc-post-archive .wb-grid-view-wrap,body.cc-post-archive .navigation,body.cc-post-archive .pagination,body.cc-post-archive nav.navigation{grid-column:1 !important;min-width:0 !important;width:100% !important;max-width:none !important;margin:0 !important}'
			. 'body.cc-post-archive .wb-grid-view-wrap{display:grid !important;grid-template-columns:repeat(3,minmax(0,1fr)) !important;gap:16px !important}'
			. 'body.cc-post-archive .wb-grid-view{width:100% !important;max-width:none !important;margin:0 !important;float:none !important}'
			. 'body.cc-post-archive .wb-grid-view .rg-post-thumbnail,body.cc-post-archive .wb-grid-view .rg-post-thumbnail img{display:block !important;width:100% !important;height:auto !important;max-height:none !important;aspect-ratio:1 / 1 !important;object-fit:cover !important}'
			. 'body.cc-post-archive .cc-post-archive-map{grid-column:2 !important;grid-row:1 / span 12 !important;position:sticky !important;top:12px !important;align-self:start !important;height:calc(100vh - 24px) !important;min-width:0 !important;z-index:2 !important}'
			. 'body.cc-post-archive .cc-post-archive-map .listora-map-wrapper,body.cc-post-archive .cc-post-archive-map .listora-map{height:100% !important;min-height:0 !important;margin:0 !important}'
			. '@media (max-width:900px){body.cc-post-archive .content-wrapper{display:block !important}body.cc-post-archive .cc-post-archive-map{position:relative !important;top:auto !important;height:320px !important;margin:0 0 16px !important}body.cc-post-archive .wb-grid-view-wrap{grid-template-columns:repeat(3,minmax(0,1fr)) !important}}'
			. '@media (max-width:700px){body.cc-post-archive .wb-grid-view-wrap{grid-template-columns:1fr !important}}';
		wp_register_style( 'cc-blog-layout', false, array(), CC_BLOG_VERSION );
		wp_enqueue_style( 'cc-blog-layout' );
		wp_add_inline_style( 'cc-blog-layout', $css );
	}

	/**
	 * Print the directory map and move it beside the post grid before it initializes.
	 *
	 * @return void
	 */
	public static function render_archive_map() {
		if ( ! self::is_post_archive() || ! function_exists( 'do_blocks' ) ) {
			return;
		}
		$html = do_blocks( '<!-- wp:listora/listing-map {"height":"calc(100vh - 24px)"} /-->' );
		if ( ! is_string( $html ) || '' === trim( wp_strip_all_tags( $html ) ) && false === strpos( $html, 'listora-map' ) ) {
			return;
		}
		echo '<div class="cc-post-archive-map">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<script>document.querySelector(".cc-post-archive-map")&&document.querySelector(".content-wrapper")&&document.querySelector(".content-wrapper").appendChild(document.querySelector(".cc-post-archive-map"));</script>';
	}
}
