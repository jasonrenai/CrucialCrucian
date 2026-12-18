<?php
/**
 * Single listing page adjustments.
 *
 * @package Crucial_Crucian_Listing
 */

defined( 'ABSPATH' ) || exit;

/**
 * Listing page renderer.
 */
class CC_Listing_Page {

	/**
	 * Hook listing page behavior.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 160 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'template_redirect', array( __CLASS__, 'buffer_listing' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render_related' ), 8 );
	}

	/**
	 * Start an output buffer on listing pages so tags can be inserted.
	 *
	 * @return void
	 */
	public static function buffer_listing() {
		if ( ! is_singular( 'listora_listing' ) ) {
			return;
		}
		ob_start( array( __CLASS__, 'filter_html' ) );
	}

	/**
	 * Insert a Tags row when Listora did not print one.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	public static function filter_html( $html ) {
		if ( ! is_string( $html ) || false !== strpos( $html, 'listora-detail__tags' ) ) {
			return $html;
		}
		$markup = self::tags_markup( (int) get_queried_object_id() );
		if ( '' === $markup ) {
			return $html;
		}
		$features = strpos( $html, 'listora-detail__features' );
		if ( false !== $features ) {
			$close = strpos( $html, '</div>', $features );
			$close = false === $close ? false : strpos( $html, '</div>', $close + 6 );
			if ( false !== $close ) {
				return substr( $html, 0, $close + 6 ) . $markup . substr( $html, $close + 6 );
			}
		}
		$main = strpos( $html, 'listora-contact-form' );
		if ( false !== $main ) {
			return substr( $html, 0, $main ) . $markup . substr( $html, $main );
		}
		return $html;
	}

	/**
	 * Mark the listing when related events will replace the ship-call list.
	 *
	 * @param array<int, string> $classes Body classes.
	 * @return array<int, string>
	 */
	public static function body_class( $classes ) {
		if ( is_singular( 'listora_listing' ) && self::events_for( (int) get_queried_object_id() ) ) {
			$classes[] = 'cc-listing-has-events';
		}
		return $classes;
	}

	/**
	 * Styles and scroller controls for listing pages.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( ! is_singular( 'listora_listing' ) ) {
			return;
		}
		$css = '.single-listora_listing .listora-detail__main .listora-contact-form{display:none !important}'
			. 'body.cc-listing-has-events .port-ship-calls{display:none !important}'
			. '.cc-listing-tags{margin:16px 0 0}'
			. '.cc-listing-rows{margin:8px 0 24px !important;display:block !important;overflow:visible !important}'
			. '.cc-listing-rows .cc-home-row{margin:28px 0 0 !important;padding:0 !important;display:block !important}'
			. '.cc-listing-rows .cc-home-row__head{display:flex !important;align-items:center !important;justify-content:space-between !important;gap:16px !important;margin:0 0 12px !important}'
			. '.cc-listing-rows .cc-home-row__title{margin:0 !important;font-size:28px !important;line-height:1.2 !important}'
			. '.cc-listing-rows .cc-home-row__tools{display:flex !important;align-items:center !important;gap:8px !important}'
			. '.cc-listing-rows .cc-home-row__btn{width:40px !important;height:40px !important;border:1px solid #d5d5d5 !important;border-radius:999px !important;background:#fff !important;cursor:pointer !important;font-size:18px !important;display:inline-flex !important;align-items:center !important;justify-content:center !important}'
			. '.cc-listing-rows .cc-home-row__all{margin-left:6px !important;font-weight:600 !important;text-decoration:none !important}'
			. '.cc-listing-rows .cc-home-scroller{display:flex !important;flex-wrap:nowrap !important;gap:16px !important;overflow-x:auto !important;overflow-y:hidden !important;scroll-snap-type:x mandatory !important;width:100vw !important;max-width:100vw !important;padding:4px 0 16px !important;-webkit-overflow-scrolling:touch !important}'
			. '.cc-listing-card{flex:0 0 280px !important;width:280px !important;max-width:280px !important;scroll-snap-align:start !important;background:#fff !important;border:1px solid #e6e6e6 !important;border-radius:16px !important;overflow:hidden !important;display:flex !important;flex-direction:column !important;text-decoration:none !important;color:inherit !important}'
			. '.cc-listing-card img{width:100% !important;height:150px !important;object-fit:cover !important;display:block !important}'
			. '.cc-listing-card__body{padding:12px 14px 16px !important;display:flex !important;flex-direction:column !important;gap:6px !important}'
			. '.cc-listing-card__kicker{margin:0 !important;font-size:12px !important;letter-spacing:.04em !important;text-transform:uppercase !important;color:#666 !important}'
			. '.cc-listing-card__title{margin:0 !important;font-size:16px !important;line-height:1.3 !important}'
			. '.cc-listing-card__meta{margin:0 !important;color:#555 !important;font-size:14px !important}'
			. '@media (max-width:700px){.cc-listing-rows .cc-home-row__title{font-size:22px !important}.cc-listing-card{flex-basis:240px !important;width:240px !important;max-width:240px !important}}';
		wp_register_style( 'cc-listing-page', false, array(), CC_LISTING_VERSION );
		wp_enqueue_style( 'cc-listing-page' );
		wp_add_inline_style( 'cc-listing-page', $css );

		wp_register_script( 'cc-listing-page', false, array(), CC_LISTING_VERSION, true );
		wp_enqueue_script( 'cc-listing-page' );
		wp_add_inline_script(
			'cc-listing-page',
			'document.addEventListener("click",function(e){var btn=e.target.closest("[data-cc-listing-scroll]");if(!btn)return;var row=btn.closest(".cc-home-row");var scroller=row&&row.querySelector(".cc-home-scroller");if(!scroller)return;var dir=btn.getAttribute("data-cc-listing-scroll")==="next"?1:-1;scroller.scrollBy({left:dir*Math.max(240,scroller.clientWidth*0.8),behavior:"smooth"});});'
			. 'function ccAlignListingScrollers(){var view=document.documentElement.clientWidth;document.querySelectorAll(".cc-listing-rows .cc-home-row").forEach(function(row){var head=row.querySelector(".cc-home-row__head");var scroller=row.querySelector(".cc-home-scroller");if(!head||!scroller)return;var left=Math.max(0,Math.round(head.getBoundingClientRect().left));scroller.style.setProperty("width",view+"px","important");scroller.style.setProperty("max-width",view+"px","important");scroller.style.setProperty("margin-left",(-left)+"px","important");scroller.style.setProperty("padding-left",left+"px","important");scroller.style.setProperty("scroll-padding-left",left+"px","important");});}'
			. 'function ccPlaceListingRows(){var rows=document.querySelector(".cc-listing-rows");if(!rows)return;var related=document.querySelector(".cc-related-rows");if(related&&related.parentNode){related.parentNode.insertBefore(rows,related.nextSibling);}else{var main=document.querySelector(".listora-detail__main")||document.querySelector(".listora-page--single");if(main){main.appendChild(rows);}}ccAlignListingScrollers();}'
			. 'document.addEventListener("DOMContentLoaded",ccPlaceListingRows);window.addEventListener("resize",ccAlignListingScrollers);window.addEventListener("load",ccPlaceListingRows);'
		);
	}

	/**
	 * Print related events, products, and activity once.
	 *
	 * @return void
	 */
	public static function render_related() {
		if ( ! is_singular( 'listora_listing' ) ) {
			return;
		}
		static $printed = false;
		if ( $printed ) {
			return;
		}
		$printed = true;
		$html    = self::related_markup( (int) get_queried_object_id() );
		if ( '' !== $html ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Listing context used by matchers.
	 *
	 * @param int $post_id Listing ID.
	 * @return array<string, mixed>
	 */
	private static function listing_context( $post_id ) {
		$permalink = get_permalink( $post_id );
		$path      = $permalink ? wp_parse_url( $permalink, PHP_URL_PATH ) : '';
		return array(
			'id'        => (int) $post_id,
			'title'     => get_the_title( $post_id ),
			'permalink' => $permalink ? $permalink : '',
			'path'      => is_string( $path ) ? $path : '',
			'tags'      => self::term_names( $post_id, 'listora_listing_tag' ),
			'features'  => self::term_names( $post_id, 'listora_listing_feature' ),
		);
	}

	/**
	 * Term names for a taxonomy.
	 *
	 * @param int    $post_id  Listing ID.
	 * @param string $taxonomy Taxonomy.
	 * @return array<int, string>
	 */
	private static function term_names( $post_id, $taxonomy ) {
		$terms = wp_get_post_terms( $post_id, $taxonomy );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return array();
		}
		$names = array();
		foreach ( $terms as $term ) {
			$names[] = $term->name;
		}
		return $names;
	}

	/**
	 * Tags markup from listing tags, or features when tags are empty.
	 *
	 * @param int $post_id Listing ID.
	 * @return string
	 */
	private static function tags_markup( $post_id ) {
		$terms = wp_get_post_terms( $post_id, 'listora_listing_tag' );
		$kind  = 'tag';
		if ( ! $terms || is_wp_error( $terms ) ) {
			$terms = wp_get_post_terms( $post_id, 'listora_listing_feature' );
			$kind  = 'feature';
		}
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		ob_start();
		echo '<div class="listora-detail__tags cc-listing-tags"><h3>' . esc_html__( 'Tags', 'crucial-crucian-listing' ) . '</h3><div class="listora-detail__tags-list">';
		foreach ( $terms as $term ) {
			$url = self::term_url( $term, $kind );
			if ( $url ) {
				echo '<a class="listora-feature-badge listora-feature-badge--link" href="' . esc_url( $url ) . '" rel="tag">' . esc_html( $term->name ) . '</a>';
			} else {
				echo '<span class="listora-feature-badge">' . esc_html( $term->name ) . '</span>';
			}
		}
		echo '</div></div>';
		return ob_get_clean();
	}

	/**
	 * Archive URL for a tag or feature.
	 *
	 * @param WP_Term $term Term.
	 * @param string  $kind tag or feature.
	 * @return string
	 */
	private static function term_url( $term, $kind ) {
		if ( 'tag' === $kind ) {
			return add_query_arg( 'listora_tags', $term->slug, home_url( '/listings/' ) );
		}
		$link = get_term_link( $term );
		return is_wp_error( $link ) ? '' : $link;
	}

	/**
	 * Related section markup. Empty sections are omitted.
	 *
	 * @param int $post_id Listing ID.
	 * @return string
	 */
	private static function related_markup( $post_id ) {
		$events   = self::events_for( $post_id );
		$products = self::products_for( $post_id );
		$activity = self::activity_for( $post_id );
		if ( ! $events && ! $products && ! $activity ) {
			return '';
		}
		$title = get_the_title( $post_id );
		ob_start();
		echo '<div class="cc-listing-rows cc-home-rows">';
		if ( $events ) {
			self::render_row(
				__( 'Related Events', 'crucial-crucian-listing' ),
				add_query_arg( 'search', $title, home_url( '/events/' ) ),
				$events
			);
		}
		if ( $products ) {
			self::render_row( __( 'Related Products', 'crucial-crucian-listing' ), home_url( '/shop/' ), $products );
		}
		if ( $activity ) {
			self::render_row( __( 'Related Activity', 'crucial-crucian-listing' ), home_url( '/activity/explore/' ), $activity );
		}
		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * One horizontal row of cards.
	 *
	 * @param string                           $title    Row title.
	 * @param string                           $view_all View-all URL.
	 * @param array<int, array<string,string>> $cards    Cards.
	 * @return void
	 */
	private static function render_row( $title, $view_all, $cards ) {
		echo '<section class="cc-home-row">';
		echo '<div class="cc-home-row__head"><h2 class="cc-home-row__title">' . esc_html( $title ) . '</h2><div class="cc-home-row__tools">';
		echo '<button type="button" class="cc-home-row__btn" data-cc-listing-scroll="prev" aria-label="' . esc_attr( sprintf( 'Previous %s', $title ) ) . '">&#8592;</button>';
		echo '<button type="button" class="cc-home-row__btn" data-cc-listing-scroll="next" aria-label="' . esc_attr( sprintf( 'Next %s', $title ) ) . '">&#8594;</button>';
		if ( $view_all ) {
			echo '<a class="cc-home-row__all" href="' . esc_url( $view_all ) . '">' . esc_html__( 'View All', 'crucial-crucian-listing' ) . '</a>';
		}
		echo '</div></div><div class="cc-home-scroller">';
		foreach ( $cards as $card ) {
			echo '<a class="cc-listing-card" href="' . esc_url( $card['url'] ) . '">';
			if ( ! empty( $card['image'] ) ) {
				echo '<img src="' . esc_url( $card['image'] ) . '" alt="">';
			}
			echo '<span class="cc-listing-card__body">';
			if ( ! empty( $card['kicker'] ) ) {
				echo '<span class="cc-listing-card__kicker">' . esc_html( $card['kicker'] ) . '</span>';
			}
			echo '<span class="cc-listing-card__title">' . esc_html( $card['title'] ) . '</span>';
			if ( ! empty( $card['meta'] ) ) {
				echo '<span class="cc-listing-card__meta">' . esc_html( $card['meta'] ) . '</span>';
			}
			echo '</span></a>';
		}
		echo '</div></section>';
	}

	/**
	 * Related events for a listing.
	 *
	 * @param int $post_id Listing ID.
	 * @return array<int, array<string, string>>
	 */
	private static function events_for( $post_id ) {
		static $cache = array();
		if ( isset( $cache[ $post_id ] ) ) {
			return $cache[ $post_id ];
		}
		$listing = self::listing_context( $post_id );
		$cards   = array();
		if ( ! class_exists( 'WP_REST_Request' ) || strlen( cc_listing_normalize( $listing['title'] ) ) < 4 ) {
			$cache[ $post_id ] = $cards;
			return $cards;
		}
		for ( $page = 1; $page <= 3 && count( $cards ) < 12; $page++ ) {
			$request = new WP_REST_Request( 'GET', '/eventonomy/v1/events' );
			$request->set_param( 'search', $listing['title'] );
			$request->set_param( 'per_page', 40 );
			$request->set_param( 'page', $page );
			$response = rest_do_request( $request );
			if ( $response->is_error() ) {
				break;
			}
			$data  = $response->get_data();
			$items = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
			foreach ( $items as $event ) {
				if ( ! is_array( $event ) || ! cc_listing_event_matches( $event, $listing ) ) {
					continue;
				}
				if ( isset( $event['status'] ) && 'published' !== $event['status'] ) {
					continue;
				}
				$url = isset( $event['url'] ) ? (string) $event['url'] : '';
				if ( '' === $url ) {
					continue;
				}
				$cards[] = array(
					'title'  => isset( $event['title'] ) ? (string) $event['title'] : '',
					'url'    => $url,
					'kicker' => __( 'Event', 'crucial-crucian-listing' ),
					'meta'   => isset( $event['when_label'] ) ? (string) $event['when_label'] : '',
					'image'  => self::event_image( $event ),
				);
				if ( count( $cards ) >= 12 ) {
					break;
				}
			}
			if ( empty( $data['has_more'] ) ) {
				break;
			}
		}
		$cache[ $post_id ] = $cards;
		return $cards;
	}

	/**
	 * Event image URL when the API provides one.
	 *
	 * @param array<string, mixed> $event Event.
	 * @return string
	 */
	private static function event_image( $event ) {
		if ( empty( $event['image'] ) ) {
			return '';
		}
		if ( is_string( $event['image'] ) ) {
			return $event['image'];
		}
		if ( is_array( $event['image'] ) && ! empty( $event['image']['url'] ) ) {
			return (string) $event['image']['url'];
		}
		return '';
	}

	/**
	 * Related products for a listing.
	 *
	 * @param int $post_id Listing ID.
	 * @return array<int, array<string, string>>
	 */
	private static function products_for( $post_id ) {
		if ( ! post_type_exists( 'product' ) ) {
			return array();
		}
		$listing = self::listing_context( $post_id );
		$query   = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 40,
				'no_found_rows'  => true,
			)
		);
		$cards = array();
		foreach ( $query->posts as $product_post ) {
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_post->ID ) : null;
			$sku     = $product ? (string) $product->get_sku() : (string) get_post_meta( $product_post->ID, '_sku', true );
			$tags    = wp_get_post_terms( $product_post->ID, 'product_tag', array( 'fields' => 'names' ) );
			$fields  = array(
				'sku'         => $sku,
				'name'        => get_the_title( $product_post ),
				'description' => $product_post->post_excerpt . ' ' . $product_post->post_content,
				'tags'        => ( $tags && ! is_wp_error( $tags ) ) ? $tags : array(),
			);
			if ( ! cc_listing_product_matches( $fields, $listing ) ) {
				continue;
			}
			$price = $product ? wp_strip_all_tags( $product->get_price_html() ) : '';
			$cards[] = array(
				'title'  => get_the_title( $product_post ),
				'url'    => get_permalink( $product_post ),
				'kicker' => __( 'Product', 'crucial-crucian-listing' ),
				'meta'   => $price,
				'image'  => (string) get_the_post_thumbnail_url( $product_post, 'medium' ),
			);
			if ( count( $cards ) >= 12 ) {
				break;
			}
		}
		return $cards;
	}

	/**
	 * Related public activity for a listing.
	 *
	 * @param int $post_id Listing ID.
	 * @return array<int, array<string, string>>
	 */
	private static function activity_for( $post_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bn_posts';
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
		if ( $found !== $table ) {
			return array();
		}
		$listing = self::listing_context( $post_id );
		$path    = $listing['path'];
		$like    = '%' . $wpdb->esc_like( $path ) . '%';
		$id_like = '%"listing_id":' . (int) $post_id . '%';
		$rows    = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, user_id, type, content, link_url, link_meta, privacy, status, created_at FROM {$table} WHERE status = %s AND privacy = %s AND ( link_url LIKE %s OR link_meta LIKE %s ) ORDER BY created_at DESC LIMIT 12", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				'published',
				'public',
				$like,
				$id_like
			),
			ARRAY_A
		);
		if ( ! $rows ) {
			return array();
		}
		$cards = array();
		foreach ( $rows as $row ) {
			if ( ! cc_listing_activity_matches( $row, $listing ) ) {
				continue;
			}
			$user = get_userdata( (int) $row['user_id'] );
			$name = $user ? $user->display_name : __( 'Member', 'crucial-crucian-listing' );
			$text = trim( wp_strip_all_tags( (string) $row['content'] ) );
			if ( '' === $text ) {
				$text = __( 'Activity', 'crucial-crucian-listing' );
			}
			$cards[] = array(
				'title'  => $text,
				'url'    => self::activity_url( (int) $row['id'], $user ),
				'kicker' => $name,
				'meta'   => self::activity_date( (string) $row['created_at'] ),
				'image'  => '',
			);
		}
		return $cards;
	}

	/**
	 * Best available URL for an activity post.
	 *
	 * @param int          $post_id Activity ID.
	 * @param WP_User|false $user   Author.
	 * @return string
	 */
	private static function activity_url( $post_id, $user ) {
		$url = apply_filters( 'buddynext_post_permalink', '', $post_id );
		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}
		if ( $user && ! empty( $user->user_nicename ) ) {
			return home_url( '/members/' . $user->user_nicename . '/' );
		}
		return home_url( '/activity/explore/' );
	}

	/**
	 * Format an activity timestamp in the site timezone.
	 *
	 * @param string $created_at Stored datetime.
	 * @return string
	 */
	private static function activity_date( $created_at ) {
		$timestamp = strtotime( $created_at . ' UTC' );
		if ( ! $timestamp ) {
			return '';
		}
		return wp_date( 'F j, Y', $timestamp );
	}
}
