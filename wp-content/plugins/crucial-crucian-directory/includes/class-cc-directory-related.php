<?php
/**
 * Related listings as homepage-style horizontal scrollers.
 *
 * @package Crucial_Crucian_Directory
 */

defined( 'ABSPATH' ) || exit;

/**
 * Related listings renderer.
 */
class CC_Directory_Related {

	/**
	 * Buffer listing pages so the default related grid can be replaced.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 150 );
		add_action( 'wb_listora_after_related_listings', array( __CLASS__, 'render_after_related' ), 10, 1 );
		add_action( 'wp_footer', array( __CLASS__, 'render_footer_fallback' ), 5 );
	}

	/**
	 * Print the scroller after Listora's related block.
	 *
	 * @param int $post_id Listing ID.
	 * @return void
	 */
	public static function render_after_related( $post_id ) {
		self::print_section( (int) $post_id );
	}

	/**
	 * Print the scroller if Listora did not fire the related hook.
	 *
	 * @return void
	 */
	public static function render_footer_fallback() {
		if ( ! is_singular( 'listora_listing' ) ) {
			return;
		}
		self::print_section( (int) get_queried_object_id() );
	}

	/**
	 * Echo the scroller once per listing page.
	 *
	 * @param int $post_id Listing ID.
	 * @return void
	 */
	private static function print_section( $post_id ) {
		static $printed = false;
		if ( $printed || ! $post_id ) {
			return;
		}
		$printed = true;
		echo self::render_section( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Enqueue scroller styles and controls on listing pages.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( ! is_singular( 'listora_listing' ) ) {
			return;
		}
		$css = '.cc-related-rows{margin:32px 0 8px !important;display:block !important;overflow:visible !important}'
			. '.cc-related-rows .cc-home-row{margin:0 !important;padding:0 !important;box-sizing:border-box !important;display:block !important;overflow:visible !important}'
			. '.cc-related-rows .cc-home-row__head{display:flex !important;align-items:center !important;justify-content:space-between !important;gap:16px !important;margin:0 0 12px !important;padding-left:0 !important;padding-right:0 !important;box-sizing:border-box !important;width:auto !important;max-width:none !important}'
			. '.cc-related-rows .cc-home-row__title{margin:0 !important;font-size:28px !important;line-height:1.2 !important}'
			. '.cc-related-rows .cc-home-row__tools{display:flex !important;align-items:center !important;gap:8px !important;flex:0 0 auto !important}'
			. '.cc-related-rows .cc-home-row__btn{width:40px !important;height:40px !important;border:1px solid #d5d5d5 !important;border-radius:999px !important;background:#fff !important;cursor:pointer !important;font-size:18px !important;line-height:1 !important;display:inline-flex !important;align-items:center !important;justify-content:center !important}'
			. '.cc-related-rows .cc-home-row__all{margin-left:6px !important;font-weight:600 !important;text-decoration:none !important}'
			. '.cc-related-rows .cc-home-scroller{display:flex !important;flex-direction:row !important;flex-wrap:nowrap !important;gap:16px !important;overflow-x:auto !important;overflow-y:hidden !important;scroll-snap-type:x mandatory !important;width:100vw !important;max-width:100vw !important;margin-left:calc(50% - 50vw) !important;margin-right:0 !important;padding:4px 0 16px calc(50vw - 50%) !important;box-sizing:border-box !important;-webkit-overflow-scrolling:touch !important}'
			. '.cc-related-rows .cc-home-card{flex:0 0 280px !important;width:280px !important;max-width:280px !important;scroll-snap-align:start !important;min-width:280px !important;display:block !important}'
			. '@media (max-width:700px){.cc-related-rows .cc-home-row__title{font-size:22px !important}.cc-related-rows .cc-home-card{flex-basis:240px !important;width:240px !important;max-width:240px !important;min-width:240px !important}}'
			. '.cc-related-rows .cc-home-card .listora-card{height:100% !important;width:100% !important}'
			. '.cc-related-rows .cc-home-row__empty{margin:0 !important;padding:12px 0 !important;color:#555 !important}'
			. '.single-listora_listing .listora-detail__related{display:none !important}';
		wp_register_style( 'cc-directory-related', false );
		wp_enqueue_style( 'cc-directory-related' );
		wp_add_inline_style( 'cc-directory-related', $css );

		wp_register_script( 'cc-directory-related', false, array(), CC_DIRECTORY_VERSION, true );
		wp_enqueue_script( 'cc-directory-related' );
		wp_add_inline_script(
			'cc-directory-related',
			'document.addEventListener("click",function(e){var btn=e.target.closest("[data-cc-scroll]");if(!btn)return;var row=btn.closest(".cc-home-row");var scroller=row&&row.querySelector(".cc-home-scroller");if(!scroller)return;var dir=btn.getAttribute("data-cc-scroll")==="next"?1:-1;scroller.scrollBy({left:dir*Math.max(280,scroller.clientWidth*0.8),behavior:"smooth"});});'
			. 'function ccAlignRelatedScrollers(){document.querySelectorAll(".cc-related-rows .cc-home-row").forEach(function(row){var head=row.querySelector(".cc-home-row__head");var scroller=row.querySelector(".cc-home-scroller");if(!head||!scroller)return;var main=row.closest(".listora-detail__main");var box=main||document.documentElement;var left=Math.max(0,Math.round(head.getBoundingClientRect().left-(main?main.getBoundingClientRect().left:0)));var width=Math.round(main?main.getBoundingClientRect().width:document.documentElement.clientWidth);scroller.style.setProperty("width",width+"px","important");scroller.style.setProperty("max-width",width+"px","important");scroller.style.setProperty("margin-left",(-left)+"px","important");scroller.style.setProperty("margin-right","0px","important");scroller.style.setProperty("padding-left",left+"px","important");scroller.style.setProperty("padding-right","0px","important");scroller.style.setProperty("scroll-padding-left",left+"px","important");});}'
			. 'function ccPlaceRelatedRows(){var rows=document.querySelector(".cc-related-rows");var main=document.querySelector(".listora-detail__main");if(rows&&main){var map=main.querySelector(".listora-detail__map-card");var listingRows=main.querySelector(".cc-listing-rows");if(listingRows){main.insertBefore(rows,listingRows);}else if(map){main.insertBefore(rows,map);}else{main.appendChild(rows);}}ccAlignRelatedScrollers();}'
			. 'document.addEventListener("DOMContentLoaded",ccPlaceRelatedRows);window.addEventListener("resize",ccAlignRelatedScrollers);window.addEventListener("load",ccAlignRelatedScrollers);'
		);
	}

	/**
	 * Build the related or shopping-center scroller markup.
	 *
	 * @param int $post_id Listing ID.
	 * @return string
	 */
	public static function render_section( $post_id ) {
		$is_center = CC_Directory_Locations::is_shopping_center( $post_id );
		$title     = $is_center ? __( 'Businesses at this location', 'crucial-crucian-directory' ) : __( 'Related Listings', 'crucial-crucian-directory' );
		$ids       = $is_center ? self::center_listing_ids( $post_id ) : self::related_listing_ids( $post_id );
		$view_all  = self::view_all_url( $post_id, $is_center );

		ob_start();
		echo '<div class="cc-related-rows cc-home-rows">';
		echo '<section class="cc-home-row">';
		echo '<div class="cc-home-row__head">';
		echo '<h2 class="cc-home-row__title">' . esc_html( $title ) . '</h2>';
		echo '<div class="cc-home-row__tools">';
		echo '<button type="button" class="cc-home-row__btn" data-cc-scroll="prev" aria-label="' . esc_attr( sprintf( 'Previous %s', $title ) ) . '">&#8592;</button>';
		echo '<button type="button" class="cc-home-row__btn" data-cc-scroll="next" aria-label="' . esc_attr( sprintf( 'Next %s', $title ) ) . '">&#8594;</button>';
		if ( $view_all ) {
			echo '<a class="cc-home-row__all" href="' . esc_url( $view_all ) . '">' . esc_html__( 'View All', 'crucial-crucian-directory' ) . '</a>';
		}
		echo '</div></div>';
		echo '<div class="cc-home-scroller">';
		$has = false;
		foreach ( CC_Directory_Pictures::filter_ids( $ids, $is_center ? 24 : 12 ) as $listing_id ) {
			$card = self::render_card( $listing_id );
			if ( '' === trim( $card ) ) {
				continue;
			}
			$has = true;
			echo '<div class="cc-home-card">' . $card . '</div>';
		}
		if ( ! $has ) {
			echo '<p class="cc-home-row__empty">' . esc_html__( 'Nothing here yet.', 'crucial-crucian-directory' ) . '</p>';
		}
		echo '</div></section></div>';
		return ob_get_clean();
	}

	/**
	 * Related listings in the same category.
	 *
	 * @param int $post_id Listing ID.
	 * @return array<int, int>
	 */
	private static function related_listing_ids( $post_id ) {
		$args = array(
			'post_type'      => 'listora_listing',
			'post_status'    => 'publish',
			'posts_per_page' => 48,
			'post__not_in'   => array( $post_id ),
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		$cats = wp_get_post_terms( $post_id, 'listora_listing_cat', array( 'fields' => 'ids' ) );
		if ( $cats && ! is_wp_error( $cats ) ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'listora_listing_cat',
					'field'    => 'term_id',
					'terms'    => $cats,
				),
			);
		}
		$query = new WP_Query( $args );
		return array_map( 'intval', $query->posts );
	}

	/**
	 * Other listings assigned to this shopping center.
	 *
	 * @param int $post_id Shopping-center listing ID.
	 * @return array<int, int>
	 */
	private static function center_listing_ids( $post_id ) {
		$term_ids = CC_Directory_Locations::shopping_center_query_term_ids( $post_id );
		if ( ! $term_ids ) {
			return array();
		}
		$query = new WP_Query(
			array(
				'post_type'      => 'listora_listing',
				'post_status'    => 'publish',
				'posts_per_page' => 48,
				'post__not_in'   => array( $post_id ),
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array(
					array(
						'taxonomy'         => 'listora_listing_location',
						'field'            => 'term_id',
						'terms'            => $term_ids,
						'include_children' => true,
					),
				),
				'meta_query'     => array(
					'relation' => 'OR',
					array(
						'key'     => CC_Directory_Locations::META_CENTER,
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => CC_Directory_Locations::META_CENTER,
						'value'   => '1',
						'compare' => '!=',
					),
				),
			)
		);
		return array_map( 'intval', $query->posts );
	}

	/**
	 * View-all URL for the scroller.
	 *
	 * @param int  $post_id   Listing ID.
	 * @param bool $is_center Whether this is a shopping-center listing.
	 * @return string
	 */
	private static function view_all_url( $post_id, $is_center ) {
		if ( $is_center ) {
			$term_id = CC_Directory_Locations::shopping_center_term_id( $post_id );
			if ( $term_id ) {
				$link = get_term_link( $term_id, 'listora_listing_location' );
				if ( ! is_wp_error( $link ) ) {
					return $link;
				}
			}
		}
		$cats = wp_get_post_terms( $post_id, 'listora_listing_cat' );
		if ( $cats && ! is_wp_error( $cats ) ) {
			$link = get_term_link( $cats[0] );
			if ( ! is_wp_error( $link ) ) {
				return $link;
			}
		}
		return home_url( '/listings/' );
	}

	/**
	 * Render a Listora listing card.
	 *
	 * @param int $post_id Listing ID.
	 * @return string
	 */
	private static function render_card( $post_id ) {
		if ( function_exists( 'cc_render_listing_card' ) ) {
			return cc_render_listing_card( $post_id );
		}
		$dir  = defined( 'WB_LISTORA_PLUGIN_DIR' ) ? WB_LISTORA_PLUGIN_DIR : WP_PLUGIN_DIR . '/wb-listora/';
		$file = trailingslashit( $dir ) . 'blocks/listing-card/render.php';
		if ( ! is_readable( $file ) ) {
			return '';
		}
		$attributes = array(
			'listingId'    => (int) $post_id,
			'layout'       => 'standard',
			'showRating'   => true,
			'showFavorite' => true,
			'showType'     => true,
		);
		ob_start();
		include $file;
		return ob_get_clean();
	}
}
