<?php
/**
 * Homepage blocks an editor can move: search, annual events, and activity.
 *
 * @package Crucial_Crucian_Home
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the small homepage blocks Spectra does not provide.
 */
class CC_Home_Blocks {

	/**
	 * Hook block registration and editor assets.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register dynamic blocks.
	 *
	 * @return void
	 */
	public static function register() {
		wp_register_script(
			'cc-home-blocks',
			plugins_url( 'assets/blocks.js', CC_HOME_FILE ),
			array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-components' ),
			CC_HOME_VERSION,
			true
		);

		register_block_type(
			'cc/home-search',
			array(
				'api_version'     => 3,
				'title'           => 'Homepage search',
				'category'        => 'widgets',
				'icon'            => 'search',
				'description'     => 'Search listings and choose an island.',
				'attributes'      => array(
					'buttonLabel' => array(
						'type'    => 'string',
						'default' => 'Search',
					),
					'placeholder' => array(
						'type'    => 'string',
						'default' => 'Beach, bakery, ferry',
					),
				),
				'editor_script'   => 'cc-home-blocks',
				'render_callback' => array( __CLASS__, 'render_search' ),
				'supports'        => array(
					'html'  => false,
					'align' => false,
				),
			)
		);

		register_block_type(
			'cc/annual-events',
			array(
				'api_version'     => 3,
				'title'           => 'Annual events',
				'category'        => 'widgets',
				'icon'            => 'calendar-alt',
				'description'     => 'Upcoming pictured events in a large homepage scroller.',
				'editor_script'   => 'cc-home-blocks',
				'render_callback' => array( __CLASS__, 'render_annual' ),
				'supports'        => array(
					'html' => false,
				),
			)
		);

		register_block_type(
			'cc/listing-card',
			array(
				'api_version'     => 3,
				'title'           => 'Listing card',
				'category'        => 'widgets',
				'icon'            => 'index-card',
				'description'     => 'The same listing card used on directory pages.',
				'uses_context'    => array( 'postId', 'postType' ),
				'editor_script'   => 'cc-home-blocks',
				'render_callback' => array( __CLASS__, 'render_listing_card' ),
				'supports'        => array(
					'html' => false,
				),
			)
		);

		register_block_type(
			'cc/activity',
			array(
				'api_version'     => 3,
				'title'           => 'Activity',
				'category'        => 'widgets',
				'icon'            => 'admin-comments',
				'description'     => 'Recent public activity posts.',
				'editor_script'   => 'cc-home-blocks',
				'render_callback' => array( __CLASS__, 'render_activity' ),
				'supports'        => array(
					'html' => false,
				),
			)
		);
	}

	/**
	 * Hero search form. The header search stays in the site header.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render_search( $attributes ) {
		$button      = isset( $attributes['buttonLabel'] ) ? (string) $attributes['buttonLabel'] : 'Search';
		$placeholder = isset( $attributes['placeholder'] ) ? (string) $attributes['placeholder'] : 'Beach, bakery, ferry';
		$islands     = array( 'St. Croix', 'St. Thomas', 'St. John' );

		ob_start();
		?>
		<form class="cc-home-search" role="search" action="<?php echo esc_url( home_url( '/listings/' ) ); ?>" method="get">
			<label>
				<span><?php esc_html_e( 'Search', 'crucial-crucian-home' ); ?></span>
				<input type="search" name="listora_keyword" placeholder="<?php echo esc_attr( $placeholder ); ?>" autocomplete="off" />
			</label>
			<label>
				<span><?php esc_html_e( 'Island', 'crucial-crucian-home' ); ?></span>
				<select name="listora_location">
					<option value=""><?php esc_html_e( 'All islands', 'crucial-crucian-home' ); ?></option>
					<?php foreach ( $islands as $island ) : ?>
						<option value="<?php echo esc_attr( $island ); ?>"><?php echo esc_html( $island ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<button type="submit"><?php echo esc_html( $button ); ?></button>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Homepage event scroller. Replaces the annual-event banner.
	 *
	 * @return string
	 */
	public static function render_annual() {
		if ( function_exists( 'cc_home_event_scroller' ) ) {
			return (string) cc_home_event_scroller();
		}
		if ( ! function_exists( 'cc_annual_event_banner' ) ) {
			return '';
		}
		return (string) cc_annual_event_banner();
	}

	/**
	 * Activity cards.
	 *
	 * @return string
	 */
	public static function render_activity() {
		return CC_Home::activity_html();
	}

	/**
	 * Directory listing card for the current loop item.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param string               $content    Block content.
	 * @param \WP_Block            $block      Block instance.
	 * @return string
	 */
	public static function render_listing_card( $attributes, $content, $block ) {
		$post_id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : 0;
		if ( ! $post_id ) {
			$post_id = (int) get_the_ID();
		}
		if ( ! $post_id || 'listora_listing' !== get_post_type( $post_id ) ) {
			return '';
		}
		if ( function_exists( 'cc_render_listing_card' ) ) {
			$card = cc_render_listing_card( $post_id );
		} else {
			$card = '';
		}
		if ( '' === trim( (string) $card ) ) {
			return '';
		}
		return '<div class="cc-home-card">' . $card . '</div>';
	}
}
