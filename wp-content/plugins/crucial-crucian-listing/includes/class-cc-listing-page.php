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
		add_action( 'wp_footer', array( __CLASS__, 'render_claim_card' ), 7 );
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
		if ( ! is_string( $html ) ) {
			return $html;
		}
		$html = self::replace_social_icons( $html );
		$html = self::ensure_share_controls( $html );
		$html = self::group_port_ship_calls( $html );
		if ( false !== strpos( $html, 'listora-detail__tags' ) || false !== strpos( $html, 'listora-detail__features' ) ) {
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
			. '.cc-listing-card{flex:0 0 280px !important;width:280px !important;max-width:280px !important;scroll-snap-align:start !important;background:#fff !important;border:0 !important;border-radius:16px !important;overflow:hidden !important;display:flex !important;flex-direction:column !important;text-decoration:none !important;color:inherit !important}'
			. '.cc-listing-card img{width:100% !important;height:150px !important;object-fit:cover !important;display:block !important}'
			. '.cc-listing-card__body{padding:12px 14px 16px !important;display:flex !important;flex-direction:column !important;gap:6px !important}'
			. '.cc-listing-card__kicker{margin:0 !important;font-size:12px !important;letter-spacing:.04em !important;text-transform:uppercase !important;color:#666 !important}'
			. '.cc-listing-card__title{margin:0 !important;font-size:16px !important;line-height:1.3 !important}'
			. '.cc-listing-card__meta{margin:0 !important;color:#555 !important;font-size:14px !important}'
			. '@media (max-width:700px){.cc-listing-rows .cc-home-row__title{font-size:22px !important}.cc-listing-card{flex-basis:240px !important;width:240px !important;max-width:240px !important}}'
			. '.listora-detail__social-link{display:flex !important;align-items:center !important;gap:12px !important}'
			. '.listora-detail__social-link .cc-social-icon{flex:0 0 auto;color:#153045}'
			. '.cc-listing-claim-card{display:flex;flex-direction:column;gap:8px;margin:0 0 16px}'
			. '.cc-listing-claim-card p{margin:0;color:#404855;font-weight:400}'
			. '.port-ship-calls__month{margin:22px 0 0}'
			. '.port-ship-calls__month h3{margin:0 0 10px;font-size:20px;line-height:1.25}'
			. '.port-ship-calls__day{margin:0 0 14px}'
			. '.port-ship-calls__day h4{margin:0 0 4px;font-size:15px;line-height:1.3;font-weight:600}'
			. '.port-ship-calls__day ul{margin:0;padding-left:1.15em}'
			. '.port-ship-calls__day li{margin:0 0 4px}'
			. '.cc-listing-share-status{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}'
			. '.single-listora_listing .listora-detail__mobile-bar .cc-listing-share{flex:1}';
		wp_register_style( 'cc-listing-page', false, array(), CC_LISTING_VERSION );
		wp_enqueue_style( 'cc-listing-page' );
		wp_add_inline_style( 'cc-listing-page', $css );

		wp_register_script( 'cc-listing-page', false, array(), CC_LISTING_VERSION, true );
		wp_enqueue_script( 'cc-listing-page' );
		wp_add_inline_script(
			'cc-listing-page',
			'document.addEventListener("click",function(e){var btn=e.target.closest("[data-cc-listing-scroll]");if(!btn)return;var row=btn.closest(".cc-home-row");var scroller=row&&row.querySelector(".cc-home-scroller");if(!scroller)return;var dir=btn.getAttribute("data-cc-listing-scroll")==="next"?1:-1;scroller.scrollBy({left:dir*Math.max(240,scroller.clientWidth*0.8),behavior:"smooth"});});'
			. 'function ccAlignListingScrollers(){document.querySelectorAll(".cc-listing-rows .cc-home-row").forEach(function(row){var head=row.querySelector(".cc-home-row__head");var scroller=row.querySelector(".cc-home-scroller");if(!head||!scroller)return;var main=row.closest(".listora-detail__main");var box=main||document.documentElement;var left=Math.max(0,Math.round(head.getBoundingClientRect().left-(main?main.getBoundingClientRect().left:0)));var width=Math.round(box.getBoundingClientRect?box.getBoundingClientRect().width:document.documentElement.clientWidth);scroller.style.setProperty("width",width+"px","important");scroller.style.setProperty("max-width",width+"px","important");scroller.style.setProperty("margin-left",(-left)+"px","important");scroller.style.setProperty("padding-left",left+"px","important");scroller.style.setProperty("scroll-padding-left",left+"px","important");});}'
			. 'function ccPlaceListingRows(){var rows=document.querySelector(".cc-listing-rows");if(!rows)return;var main=document.querySelector(".listora-detail__main");if(main){var map=main.querySelector(".listora-detail__map-card");if(map){main.insertBefore(rows,map);}else{main.appendChild(rows);}}ccAlignListingScrollers();}'
			. 'document.addEventListener("DOMContentLoaded",ccPlaceListingRows);window.addEventListener("resize",ccAlignListingScrollers);window.addEventListener("load",ccPlaceListingRows);'
			. 'function ccShareListing(btn){var url=window.location.href;var title=document.title;var done=function(){var status=document.querySelector(".cc-listing-share-status");if(status){status.textContent="Link copied";}};if(navigator.share){navigator.share({title:title,url:url}).catch(function(){});return;}if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(url).then(done).catch(function(){window.prompt("Copy this listing link",url);});return;}window.prompt("Copy this listing link",url);}'
			. 'document.addEventListener("click",function(e){var btn=e.target.closest("[data-cc-listing-share]");if(!btn)return;e.preventDefault();ccShareListing(btn);});'
			. 'function ccPlaceListingClaim(){var card=document.querySelector(".cc-listing-claim-card");var sidebar=document.querySelector(".listora-detail__sidebar");if(card&&sidebar){sidebar.insertBefore(card,sidebar.firstChild);}}'
			. 'document.addEventListener("click",function(e){var btn=e.target.closest(".cc-listing-claim");if(!btn)return;var native=document.querySelector("[data-wp-on--click=\\"actions.showClaimModal\\"]");if(native&&native!==btn){native.click();}});'
			. 'document.addEventListener("DOMContentLoaded",ccPlaceListingClaim);window.addEventListener("load",ccPlaceListingClaim);'
		);
	}

	/**
	 * Keep a share control on desktop actions and the phone bar.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	private static function ensure_share_controls( $html ) {
		$icon = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><polyline points="16 6 12 2 8 6"/><line x1="12" x2="12" y1="2" y2="15"/></svg>';
		if ( false === strpos( $html, 'data-listora-track="share"' ) && false !== strpos( $html, 'listora-detail__actions' ) ) {
			$button = '<button type="button" class="listora-btn listora-btn--ghost cc-listing-share" data-cc-listing-share="1" aria-label="' . esc_attr__( 'Share this listing', 'crucial-crucian-listing' ) . '">' . $icon . '<span>' . esc_html__( 'Share', 'crucial-crucian-listing' ) . '</span></button>';
			$html   = preg_replace( '/(<div class="listora-detail__actions">)/', '$1' . $button, $html, 1 );
		} else {
			$html = preg_replace(
				'/(<button\b[^>]*data-listora-track="share"[^>]*>)/',
				'$1',
				$html,
				1
			);
			$html = str_replace( 'data-listora-track="share"', 'data-listora-track="share" data-cc-listing-share="1"', $html );
		}
		if ( false !== strpos( $html, 'listora-detail__mobile-bar' ) && false === strpos( $html, 'cc-listing-share-mobile' ) ) {
			$mobile = '<button type="button" class="listora-btn listora-btn--secondary cc-listing-share cc-listing-share-mobile" data-cc-listing-share="1" aria-label="' . esc_attr__( 'Share this listing', 'crucial-crucian-listing' ) . '">' . $icon . '<span>' . esc_html__( 'Share', 'crucial-crucian-listing' ) . '</span></button>';
			$html   = preg_replace( '/(<div class="listora-detail__mobile-bar">)/', '$1' . $mobile, $html, 1 );
		}
		if ( false === strpos( $html, 'cc-listing-share-status' ) ) {
			$html .= '<span class="cc-listing-share-status" aria-live="polite"></span>';
		}
		return $html;
	}

	/**
	 * Show claim or verified ownership on the listing.
	 *
	 * @return void
	 */
	public static function render_claim_card() {
		if ( ! is_singular( 'listora_listing' ) ) {
			return;
		}
		$post_id    = (int) get_queried_object_id();
		$is_claimed = (bool) get_post_meta( $post_id, '_listora_is_claimed', true );
		$is_verified = function_exists( 'wb_listora_is_verified' ) ? (bool) wb_listora_is_verified( $post_id ) : $is_claimed;
		echo '<div class="cc-listing-claim-card">';
		if ( $is_claimed || $is_verified ) {
			echo '<strong>' . esc_html__( 'Claimed & Verified Business', 'crucial-crucian-listing' ) . '</strong>';
			echo '<p>' . esc_html__( 'The owner of this listing has been verified.', 'crucial-crucian-listing' ) . '</p>';
		} else {
			echo '<strong>' . esc_html__( 'Is this your business?', 'crucial-crucian-listing' ) . '</strong>';
			echo '<button type="button" class="listora-btn listora-btn--secondary cc-listing-claim">' . esc_html__( 'Claim this listing', 'crucial-crucian-listing' ) . '</button>';
		}
		echo '</div>';
	}

	/**
	 * Group port ship calls by month and date, and drop clock times.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	public static function group_port_ship_calls( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'class="port-ship-calls"' ) ) {
			return $html;
		}
		if ( false !== strpos( $html, '<div class="port-ship-calls__day">' ) ) {
			return $html;
		}
		$grouped = preg_replace_callback(
			'/<section class="port-ship-calls">(.*?)<\/section>/s',
			array( __CLASS__, 'grouped_port_ship_calls_section' ),
			$html,
			1
		);
		return is_string( $grouped ) ? $grouped : $html;
	}

	/**
	 * Rebuild one ship-call section as month and date groups.
	 *
	 * @param array<int, string> $match Section match.
	 * @return string
	 */
	public static function grouped_port_ship_calls_section( $match ) {
		$inner = isset( $match[1] ) ? (string) $match[1] : '';
		if ( ! preg_match_all( '/<li>\s*<a href="([^"]+)">([^<]+)<\/a>\s*<\/li>/', $inner, $rows, PREG_SET_ORDER ) ) {
			return $match[0];
		}

		$months = array();
		foreach ( $rows as $row ) {
			$label = html_entity_decode( wp_strip_all_tags( $row[2] ), ENT_QUOTES, 'UTF-8' );
			if ( ! preg_match( '/^(\d{1,2} [A-Za-z]{3} \d{4}),\s+.+?\s+·\s+(.+)$/u', $label, $parts ) ) {
				return $match[0];
			}
			$date  = $parts[1];
			$stamp = DateTimeImmutable::createFromFormat( '!d M Y', $date );
			if ( ! $stamp ) {
				return $match[0];
			}
			$month = $stamp->format( 'F Y' );
			if ( ! isset( $months[ $month ] ) ) {
				$months[ $month ] = array();
			}
			if ( ! isset( $months[ $month ][ $date ] ) ) {
				$months[ $month ][ $date ] = array();
			}
			$months[ $month ][ $date ][] = array(
				'url'  => $row[1],
				'name' => trim( $parts[2] ),
			);
		}

		$intro = preg_replace( '/\s*Times are Atlantic\./', '', $inner );
		$head  = '';
		if ( is_string( $intro ) && preg_match( '/^(.*?)(<ul>)/s', $intro, $head_match ) ) {
			$head = $head_match[1];
		} else {
			$head = '<h2>' . esc_html__( 'Ship calls', 'crucial-crucian-listing' ) . '</h2>';
		}

		$html = '<section class="port-ship-calls">' . $head . '<div class="port-ship-calls__groups">';
		foreach ( $months as $month => $days ) {
			$html .= '<section class="port-ship-calls__month"><h3>' . esc_html( $month ) . '</h3>';
			foreach ( $days as $date => $calls ) {
				$html .= '<div class="port-ship-calls__day"><h4>' . esc_html( $date ) . '</h4><ul>';
				foreach ( $calls as $call ) {
					$html .= '<li><a href="' . esc_url( $call['url'] ) . '">' . esc_html( $call['name'] ) . '</a></li>';
				}
				$html .= '</ul></div>';
			}
			$html .= '</section>';
		}
		$html .= '</div></section>';
		return $html;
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
		$html = '<div class="listora-detail__tags cc-listing-tags"><h3>' . esc_html__( 'Tags', 'crucial-crucian-listing' ) . '</h3><div class="listora-detail__tags-list">';
		foreach ( $terms as $term ) {
			$url = self::term_url( $term, $kind );
			if ( $url ) {
				$html .= '<a class="listora-feature-badge listora-feature-badge--link" href="' . esc_url( $url ) . '" rel="tag">' . esc_html( $term->name ) . '</a>';
			} else {
				$html .= '<span class="listora-feature-badge">' . esc_html( $term->name ) . '</span>';
			}
		}
		$html .= '</div></div>';
		return $html;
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
		if ( ! $events && ! $products ) {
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
				$image = self::event_image( $event );
				if ( '' === $image ) {
					continue;
				}
				$cards[] = array(
					'title'  => isset( $event['title'] ) ? (string) $event['title'] : '',
					'url'    => $url,
					'kicker' => __( 'Event', 'crucial-crucian-listing' ),
					'meta'   => isset( $event['when_label'] ) ? (string) $event['when_label'] : '',
					'image'  => $image,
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
		$image = '';
		if ( ! empty( $event['image'] ) && is_string( $event['image'] ) ) {
			$image = $event['image'];
		} elseif ( ! empty( $event['image'] ) && is_array( $event['image'] ) && ! empty( $event['image']['url'] ) ) {
			$image = (string) $event['image']['url'];
		}
		$image = trim( $image );
		if ( '' === $image || false !== stripos( $image, 'placeholder' ) ) {
			return '';
		}
		return $image;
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
	 * Swap the generic external-link mark for the matching social icon.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	private static function replace_social_icons( $html ) {
		return (string) preg_replace_callback(
			'/<a\b([^>]*\blistora-detail__social-link\b[^>]*)>(.*?)<\/a>/is',
			static function ( $match ) {
				$label = '';
				if ( preg_match( '/aria-label="([^"]+)"/', $match[1], $label_match ) ) {
					$label = html_entity_decode( $label_match[1], ENT_QUOTES );
				}
				$icon = CC_Listing_Page::social_icon( $label );
				if ( '' === $icon ) {
					return $match[0];
				}
				$inner = preg_replace( '/<svg\b.*?<\/svg>/is', $icon, $match[2], 1 );
				return '<a' . $match[1] . '>' . $inner . '</a>';
			},
			$html
		);
	}

	/**
	 * Brand icon for a social platform label.
	 *
	 * @param string $label Platform label.
	 * @return string
	 */
	private static function social_icon( $label ) {
		$key = strtolower( trim( $label ) );
		$icons = array(
			'facebook'    => '<svg class="cc-social-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14 9h3V6h-3c-2.2 0-4 1.8-4 4v2H8v3h2v7h3v-7h2.6l.4-3H13v-2c0-.6.4-1 1-1z"/></svg>',
			'twitter / x' => '<svg class="cc-social-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14.7 10.3 22 2h-2.2l-6.3 7.2L8.2 2H2l7.7 11L2 22h2.2l6.9-7.9L15.8 22H22l-7.3-11.7zm-2.4 2.8-.8-1.1L5 3.5h2.7l5.1 7.2.8 1.1 6.6 9.3h-2.7l-5.2-7z"/></svg>',
			'twitter'     => '<svg class="cc-social-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14.7 10.3 22 2h-2.2l-6.3 7.2L8.2 2H2l7.7 11L2 22h2.2l6.9-7.9L15.8 22H22l-7.3-11.7zm-2.4 2.8-.8-1.1L5 3.5h2.7l5.1 7.2.8 1.1 6.6 9.3h-2.7l-5.2-7z"/></svg>',
			'instagram'   => '<svg class="cc-social-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4zm0 2a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H7zm5 2.5A4.5 4.5 0 1 1 7.5 12 4.5 4.5 0 0 1 12 7.5zm0 2A2.5 2.5 0 1 0 14.5 12 2.5 2.5 0 0 0 12 9.5zM17.2 6.3a1 1 0 1 1-1 1 1 1 0 0 1 1-1z"/></svg>',
			'youtube'     => '<svg class="cc-social-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M23 12.2s0-3.2-.4-4.6c-.2-.9-.9-1.6-1.8-1.8C18.4 5.4 12 5.4 12 5.4s-6.4 0-8.8.4c-.9.2-1.6.9-1.8 1.8C1 9 1 12.2 1 12.2s0 3.2.4 4.6c.2.9.9 1.6 1.8 1.8 2.4.4 8.8.4 8.8.4s6.4 0 8.8-.4c.9-.2 1.6-.9 1.8-1.8.4-1.4.4-4.6.4-4.6zM9.8 15.5v-6.6l6.2 3.3-6.2 3.3z"/></svg>',
			'linkedin'    => '<svg class="cc-social-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M6.5 9H3.7v11.2h2.8V9zM5.1 3.8A1.6 1.6 0 1 0 5.1 7a1.6 1.6 0 0 0 0-3.2zM20.3 13.3c0-3.1-1.7-4.6-3.9-4.6-1.8 0-2.6 1-3 1.7V9H10.6c0 .8 0 11.2 0 11.2h2.8v-6.3c0-.3 0-.7.1-1 .3-.7.9-1.4 2-1.4 1.4 0 2 1.1 2 2.6v6.1h2.8v-6.9z"/></svg>',
		);
		return isset( $icons[ $key ] ) ? $icons[ $key ] : '';
	}
}
