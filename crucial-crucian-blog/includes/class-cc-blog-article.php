<?php
/**
 * Single article labels, terms, and the other-articles scroller.
 *
 * @package Crucial_Crucian_Blog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Article page behavior.
 */
class CC_Blog_Article {

	/**
	 * Hook article behavior.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'the_title', array( __CLASS__, 'rename_posts_page_title' ), 10, 2 );
		add_filter( 'document_title_parts', array( __CLASS__, 'rename_document_title' ) );
		add_filter( 'nav_menu_item_title', array( __CLASS__, 'rename_nav_title' ), 10, 1 );
		add_filter( 'single_post_title', array( __CLASS__, 'rename_archive_title' ), 10, 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 170 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_write_assets' ), 180 );
		add_action( 'wp_footer', array( __CLASS__, 'render' ), 6 );
	}

	/**
	 * Public label for the posts page.
	 *
	 * @param string $title   Post title.
	 * @param int    $post_id Post ID.
	 * @return string
	 */
	public static function rename_posts_page_title( $title, $post_id = 0 ) {
		if ( (int) $post_id === (int) get_option( 'page_for_posts' ) && self::is_blog_label( $title ) ) {
			return __( 'Articles', 'crucial-crucian-blog' );
		}
		return $title;
	}

	/**
	 * Browser title for the articles index.
	 *
	 * @param array<string, string> $parts Title parts.
	 * @return array<string, string>
	 */
	public static function rename_document_title( $parts ) {
		if ( ! is_array( $parts ) || empty( $parts['title'] ) ) {
			return $parts;
		}
		if ( ( is_home() || is_page( (int) get_option( 'page_for_posts' ) ) ) && self::is_blog_label( $parts['title'] ) ) {
			$parts['title'] = __( 'Articles', 'crucial-crucian-blog' );
		}
		return $parts;
	}

	/**
	 * Navigation label when a menu item still says Blog.
	 *
	 * @param string $title Menu item title.
	 * @return string
	 */
	public static function rename_nav_title( $title ) {
		if ( self::is_blog_label( $title ) ) {
			return __( 'Articles', 'crucial-crucian-blog' );
		}
		return $title;
	}

	/**
	 * Archive heading when WordPress still prints Blog.
	 *
	 * @param string $title Archive title.
	 * @return string
	 */
	public static function rename_archive_title( $title ) {
		if ( self::is_blog_label( $title ) ) {
			return __( 'Articles', 'crucial-crucian-blog' );
		}
		return $title;
	}

	/**
	 * Whether a visible label is the old Blog name.
	 *
	 * @param string $label Label text.
	 * @return bool
	 */
	private static function is_blog_label( $label ) {
		return 'blog' === strtolower( trim( wp_strip_all_tags( (string) $label ) ) );
	}

	/**
	 * Styles and scroller controls for a single article.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( ! is_singular( 'post' ) ) {
			return;
		}
		$css = 'body.single-post .reign-related-posts,body.single-post .reign-posts-nav{display:none !important}'
			. 'body.single-post .cc-article-terms{display:none;flex-wrap:wrap;gap:8px 14px;margin:12px 0 0;padding:0}'
			. 'body.single-post .cc-article-terms.is-placed{display:flex}'
			. 'body.single-post .cc-article-terms a{color:#3d4a54;text-decoration:none;font-size:14px;line-height:1.4}'
			. 'body.single-post .cc-article-terms a:hover{text-decoration:underline}'
			. 'body.single-post .cat-links,body.single-post .rg-post-tags-wrapper{display:none !important}'
			. '.cc-article-row{margin:36px 0 8px;display:none}'
			. '.cc-article-row.is-placed{display:block}'
			. '.cc-article-row__head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:0 0 12px}'
			. '.cc-article-row__title{margin:0;font-size:28px;line-height:1.2;color:#153045}'
			. '.cc-article-row__tools{display:flex;align-items:center;gap:8px}'
			. '.cc-article-row__btn{width:40px;height:40px;border:1px solid #d5d5d5;border-radius:999px;background:#fff;cursor:pointer;font-size:18px;display:inline-flex;align-items:center;justify-content:center}'
			. '.cc-article-row__all{margin-left:6px;font-weight:600;text-decoration:none;color:#153045}'
			. '.cc-article-scroller{display:flex;flex-wrap:nowrap;gap:16px;overflow-x:auto;overflow-y:hidden;scroll-snap-type:x mandatory;width:100%;padding:4px 0 16px;-webkit-overflow-scrolling:touch}'
			. '.cc-article-card{flex:0 0 240px;width:240px;max-width:240px;scroll-snap-align:start;display:flex;flex-direction:column;gap:8px;text-decoration:none;color:inherit}'
			. '.cc-article-card img{display:block;width:100%;height:auto;aspect-ratio:1 / 1;object-fit:cover;border-radius:16px}'
			. '.cc-article-card__title{margin:0;font-size:16px;line-height:1.3;font-weight:700;color:#153045}'
			. '.cc-article-card__date{margin:0;color:#666;font-size:13px;line-height:1.3}'
			. '@media (max-width:700px){.cc-article-row__title{font-size:22px}.cc-article-card{flex-basis:200px;width:200px;max-width:200px}}';
		wp_register_style( 'cc-blog-article', false, array(), CC_BLOG_VERSION );
		wp_enqueue_style( 'cc-blog-article' );
		wp_add_inline_style( 'cc-blog-article', $css );

		wp_register_script( 'cc-blog-article', false, array(), CC_BLOG_VERSION, true );
		wp_enqueue_script( 'cc-blog-article' );
		wp_add_inline_script(
			'cc-blog-article',
			'document.addEventListener("click",function(e){var btn=e.target.closest("[data-cc-article-scroll]");if(!btn)return;var row=btn.closest(".cc-article-row");var scroller=row&&row.querySelector(".cc-article-scroller");if(!scroller)return;var dir=btn.getAttribute("data-cc-article-scroll")==="next"?1:-1;scroller.scrollBy({left:dir*Math.max(220,scroller.clientWidth*0.8),behavior:"smooth"});});'
			. 'function ccPlaceArticleBits(){var terms=document.querySelector(".cc-article-terms");var meta=document.querySelector("body.single-post .entry-meta")||document.querySelector("body.single-post .entry-header");if(terms&&meta){if(terms.previousElementSibling!==meta){meta.after(terms);}terms.classList.add("is-placed");}var row=document.querySelector(".cc-article-row");var comments=document.querySelector("body.single-post .comments-area");var article=document.querySelector("body.single-post article.wb-grid-view");if(row){if(comments&&comments.parentNode){if(row.nextElementSibling!==comments){comments.parentNode.insertBefore(row,comments);}}else if(article&&row.parentNode!==article){article.appendChild(row);}row.classList.add("is-placed");}}'
			. 'document.addEventListener("DOMContentLoaded",ccPlaceArticleBits);window.addEventListener("load",ccPlaceArticleBits);'
		);
	}

	/**
	 * Load the member-blog editor on the write page when BuddyNext skips it.
	 *
	 * @return void
	 */
	public static function enqueue_write_assets() {
		if ( is_admin() || ! self::is_write_request() || ! is_user_logged_in() ) {
			return;
		}
		if ( ! class_exists( 'Buddypress_Member_Blog_Public' ) || ! defined( 'BUDDYPRESS_MEMBER_BLOG_PLUGIN_URL' ) ) {
			return;
		}
		if ( wp_script_is( 'buddypress-member-blog-editor', 'enqueued' ) ) {
			return;
		}

		$version = '3.4.1';
		$base    = BUDDYPRESS_MEMBER_BLOG_PLUGIN_URL;

		wp_enqueue_media();
		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style( 'select2', $base . 'assets/css/select2.min.css', array(), $version );
		wp_enqueue_style( 'buddypress-member-blog-editor', $base . 'public/css/bp-member-blog-editor.css', array(), $version );

		wp_enqueue_script( 'select2', $base . 'assets/js/select2.min.js', array( 'jquery' ), $version, false );

		$deps = array( 'jquery', 'select2', 'bpmb-ui-helpers' );
		$type = Buddypress_Member_Blog_Public::get_editor_type();
		if ( 'editorjs' === $type ) {
			$editorjs = $base . 'assets/js/editorjs/';
			wp_enqueue_script( 'editorjs-core', $editorjs . 'editor.min.js', array(), '2.28.2', true );
			wp_enqueue_script( 'editorjs-paragraph', $editorjs . 'paragraph.min.js', array( 'editorjs-core' ), '2.11.3', true );
			wp_enqueue_script( 'editorjs-header', $editorjs . 'header.min.js', array( 'editorjs-core' ), '2.8.1', true );
			wp_enqueue_script( 'editorjs-list', $editorjs . 'list.min.js', array( 'editorjs-core' ), '1.9.0', true );
			wp_enqueue_script( 'editorjs-quote', $editorjs . 'quote.min.js', array( 'editorjs-core' ), '2.6.0', true );
			wp_enqueue_script( 'editorjs-code', $editorjs . 'code.min.js', array( 'editorjs-core' ), '2.9.0', true );
			wp_enqueue_script( 'editorjs-delimiter', $editorjs . 'delimiter.min.js', array( 'editorjs-core' ), '1.4.0', true );
			wp_enqueue_script( 'editorjs-embed', $editorjs . 'embed.min.js', array( 'editorjs-core' ), '2.7.0', true );
			wp_enqueue_script( 'editorjs-inline-code', $editorjs . 'inline-code.min.js', array( 'editorjs-core' ), '1.5.0', true );
			wp_enqueue_script( 'editorjs-marker', $editorjs . 'marker.min.js', array( 'editorjs-core' ), '1.4.0', true );
			wp_enqueue_script( 'editorjs-image', $editorjs . 'image.min.js', array( 'editorjs-core' ), '2.9.0', true );
			$deps[] = 'editorjs-core';
		}
		if ( 'medium' === $type ) {
			wp_enqueue_script( 'medium-editor', $base . 'assets/js/medium-editor.min.js', array(), '5.23.3', true );
			$deps[] = 'medium-editor';
		}

		wp_enqueue_script( 'buddypress-member-blog-editor', $base . 'public/js/bp-member-blog-editor.js', $deps, $version, true );

		$public = new Buddypress_Member_Blog_Public( 'buddypress-member-blog', $version );
		$method = new ReflectionMethod( $public, 'localize_editor_script' );
		$method->setAccessible( true );
		$method->invoke( $public );
	}

	/**
	 * Whether this request is the public write-an-article page.
	 *
	 * @return bool
	 */
	private static function is_write_request() {
		if ( is_page( 'add-new-post' ) ) {
			return true;
		}
		$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
		return 'add-new-post' === trim( (string) $path, '/' );
	}

	/**
	 * Print category, tags, and the other-articles scroller.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! is_singular( 'post' ) ) {
			return;
		}
		static $printed = false;
		if ( $printed ) {
			return;
		}
		$printed = true;
		$post_id = (int) get_queried_object_id();
		echo self::terms_markup( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::scroller_markup( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Category and tag links for the article.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private static function terms_markup( $post_id ) {
		$links = array();
		foreach ( array( 'category', 'post_tag' ) as $taxonomy ) {
			$terms = get_the_terms( $post_id, $taxonomy );
			if ( ! $terms || is_wp_error( $terms ) ) {
				continue;
			}
			foreach ( $terms as $term ) {
				$url = get_term_link( $term );
				if ( is_wp_error( $url ) ) {
					continue;
				}
				$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . '</a>';
			}
		}
		if ( ! $links ) {
			return '';
		}
		return '<p class="cc-article-terms">' . implode( '', $links ) . '</p>';
	}

	/**
	 * Horizontal scroller of other articles.
	 *
	 * @param int $post_id Current post ID.
	 * @return string
	 */
	private static function scroller_markup( $post_id ) {
		$cards = self::other_articles( $post_id );
		if ( ! $cards ) {
			return '';
		}
		$archive = get_permalink( (int) get_option( 'page_for_posts' ) );
		if ( ! $archive ) {
			$archive = home_url( '/blog/' );
		}
		ob_start();
		echo '<section class="cc-article-row">';
		echo '<div class="cc-article-row__head"><h2 class="cc-article-row__title">' . esc_html__( 'More articles', 'crucial-crucian-blog' ) . '</h2><div class="cc-article-row__tools">';
		echo '<button type="button" class="cc-article-row__btn" data-cc-article-scroll="prev" aria-label="' . esc_attr__( 'Previous articles', 'crucial-crucian-blog' ) . '">&#8592;</button>';
		echo '<button type="button" class="cc-article-row__btn" data-cc-article-scroll="next" aria-label="' . esc_attr__( 'Next articles', 'crucial-crucian-blog' ) . '">&#8594;</button>';
		echo '<a class="cc-article-row__all" href="' . esc_url( $archive ) . '">' . esc_html__( 'View All', 'crucial-crucian-blog' ) . '</a>';
		echo '</div></div><div class="cc-article-scroller">';
		foreach ( $cards as $card ) {
			echo '<a class="cc-article-card" href="' . esc_url( $card['url'] ) . '">';
			if ( $card['image'] ) {
				echo '<img src="' . esc_url( $card['image'] ) . '" alt="">';
			}
			echo '<span class="cc-article-card__title">' . esc_html( $card['title'] ) . '</span>';
			echo '<span class="cc-article-card__date">' . esc_html( $card['date'] ) . '</span>';
			echo '</a>';
		}
		echo '</div></section>';
		return ob_get_clean();
	}

	/**
	 * Other published articles, same category first.
	 *
	 * @param int $post_id Current post ID.
	 * @return array<int, array<string, string>>
	 */
	private static function other_articles( $post_id ) {
		$cards = array();
		$seen  = array( (int) $post_id );
		$cats  = wp_get_post_categories( $post_id );
		if ( $cats ) {
			$cards = self::query_cards(
				array(
					'category__in' => $cats,
					'post__not_in' => $seen,
				),
				$seen
			);
		}
		if ( count( $cards ) < 12 ) {
			$cards = array_merge(
				$cards,
				self::query_cards(
					array(
						'post__not_in' => $seen,
					),
					$seen,
					12 - count( $cards )
				)
			);
		}
		return $cards;
	}

	/**
	 * Article cards from a query.
	 *
	 * @param array<string, mixed> $args Query extras.
	 * @param array<int, int>      $seen Collected IDs, updated in place.
	 * @param int                  $limit Max cards.
	 * @return array<int, array<string, string>>
	 */
	private static function query_cards( $args, &$seen, $limit = 12 ) {
		$query = new WP_Query(
			array_merge(
				array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'posts_per_page'      => $limit,
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
					'meta_query'          => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						array(
							'key'     => '_thumbnail_id',
							'compare' => 'EXISTS',
						),
					),
				),
				$args
			)
		);
		$cards = array();
		foreach ( $query->posts as $post ) {
			$image = get_the_post_thumbnail_url( $post, 'medium_large' );
			if ( ! $image ) {
				continue;
			}
			$seen[]  = (int) $post->ID;
			$cards[] = array(
				'title' => get_the_title( $post ),
				'url'   => get_permalink( $post ),
				'date'  => get_the_date( 'F j, Y', $post ),
				'image' => $image,
			);
			if ( count( $cards ) >= $limit ) {
				break;
			}
		}
		return $cards;
	}
}
