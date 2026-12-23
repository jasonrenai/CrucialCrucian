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
		add_action( 'loop_start', array( __CLASS__, 'render_tag_filters' ) );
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
	 * Styles for the single post column and the article card grid.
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
			. 'body.cc-post-archive .content-wrapper{display:block !important;width:100% !important;max-width:none !important}'
			. 'body.cc-post-archive .wb-grid-view-wrap{display:grid !important;grid-template-columns:repeat(4,minmax(0,1fr)) !important;gap:16px !important}'
			. 'body.cc-post-archive .wb-grid-view{width:100% !important;max-width:none !important;margin:0 !important;float:none !important}'
			. 'body.cc-post-archive .wb-grid-view .rg-post-thumbnail,body.cc-post-archive .wb-grid-view .rg-post-thumbnail img{display:block !important;width:100% !important;height:auto !important;max-height:none !important;aspect-ratio:1 / 1 !important;object-fit:cover !important}'
			. '@media (max-width:1100px){body.cc-post-archive .wb-grid-view-wrap{grid-template-columns:repeat(3,minmax(0,1fr)) !important}}'
			. '@media (max-width:700px){body.cc-post-archive .wb-grid-view-wrap{grid-template-columns:repeat(2,minmax(0,1fr)) !important}}';
		wp_register_style( 'cc-blog-layout', false, array(), CC_BLOG_VERSION );
		wp_enqueue_style( 'cc-blog-layout' );
		wp_add_inline_style( 'cc-blog-layout', $css );
	}

	/**
	 * Print tag filters as the first item in the article grid.
	 *
	 * @param \WP_Query $query Query.
	 * @return void
	 */
	public static function render_tag_filters( $query ) {
		if ( ! self::is_post_archive() || ! $query instanceof \WP_Query || ! $query->is_main_query() ) {
			return;
		}
		if ( ! did_action( 'wp_head' ) || doing_action( 'wp_head' ) ) {
			return;
		}

		static $printed = false;
		if ( $printed ) {
			return;
		}
		$printed = true;

		$html = self::tag_filters_html();
		if ( '' !== $html ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped tag links.
		}
	}

	/**
	 * Tag chips for the articles archive.
	 *
	 * @return string
	 */
	private static function tag_filters_html() {
		$tags = get_tags(
			array(
				'hide_empty' => true,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);
		if ( empty( $tags ) || is_wp_error( $tags ) ) {
			return '';
		}

		$posts_page = (int) get_option( 'page_for_posts' );
		$base       = $posts_page ? get_permalink( $posts_page ) : home_url( '/' );
		$html       = '<nav class="cc-article-tags" aria-label="' . esc_attr__( 'Article tags', 'crucial-crucian-blog' ) . '"><div class="cc-category-tags">';

		foreach ( $tags as $tag ) {
			$is_active = is_tag( $tag->slug );
			$url       = $is_active ? $base : get_tag_link( $tag );
			$class     = 'cc-category-tags__chip' . ( $is_active ? ' is-active' : '' );
			$html     .= '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . ( $is_active ? ' aria-current="true"' : '' ) . '>' . esc_html( $tag->name ) . '</a>';
		}

		$html .= '</div></nav>';

		return $html;
	}
}
