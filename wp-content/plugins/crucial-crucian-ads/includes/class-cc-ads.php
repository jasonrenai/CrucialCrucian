<?php
/**
 * Crucial Crucian Ads.
 *
 * @package Crucial_Crucian_Ads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks placements, feed frequency, and the settings screen.
 */
class CC_Ads {

	const OPTION = 'cc_ads_settings';

	const SLOT_FEED    = 'slot_buddynext_feed';
	const SLOT_MEMBERS = 'slot_buddynext_members';
	const SLOT_SPACES  = 'slot_buddynext_spaces';

	/**
	 * @var CC_Ads|null
	 */
	private static $instance = null;

	/**
	 * Which BuddyNext feed is rendering: home, explore, space, or empty.
	 *
	 * @var string
	 */
	private $feed_context = '';

	/**
	 * Cards seen in the current feed render.
	 *
	 * @var int
	 */
	private $seen = 0;

	/**
	 * Ads already inserted in the current feed batch.
	 *
	 * @var int
	 */
	private $shown = 0;

	/**
	 * Cards per Load more batch. The first page is one batch even when a few extra cards are painted with it.
	 *
	 * @var int
	 */
	private $batch_size = 12;

	/**
	 * Whether this request grew the feed with Load more.
	 *
	 * @var bool
	 */
	private $paged_feed = false;

	/**
	 * Cards BuddyNext asked to render on this Load more page.
	 *
	 * @var int
	 */
	private $window_shown = 12;

	/**
	 * @return CC_Ads
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		register_activation_hook( CC_ADS_FILE, array( $this, 'activate' ) );

		add_action( 'plugins_loaded', array( $this, 'ensure_slots' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );

		add_filter( 'wbam_ads_for_placement', array( $this, 'limit_content_to_posts' ), 20, 2 );

		add_action( 'dynamic_sidebar_before', array( $this, 'single_post_sidebar' ), 5 );

		add_action( 'buddynext_feed_home_before', array( $this, 'feed_home_before' ) );
		add_action( 'buddynext_feed_home_after', array( $this, 'feed_after' ) );
		add_action( 'buddynext_feed_explore_before', array( $this, 'feed_explore_before' ) );
		add_action( 'buddynext_feed_explore_after', array( $this, 'feed_after' ) );
		add_action( 'buddynext_part_space_feed_panel_before', array( $this, 'feed_space_before' ) );
		add_action( 'buddynext_part_space_feed_panel_after', array( $this, 'feed_after' ) );
		add_filter( 'buddynext_template_html', array( $this, 'inject_feed_ad' ), 20, 2 );

		add_action( 'buddynext_part_member_directory_hero_before', array( $this, 'members_banner' ) );
		add_action( 'buddynext_part_member_directory_grid_before', array( $this, 'members_banner' ) );
		add_action( 'buddynext_spaces_directory_before', array( $this, 'spaces_banner' ) );
		add_action( 'buddynext_right_sidebar', array( $this, 'right_rail' ) );
	}

	/**
	 * Default frequency settings.
	 *
	 * @return array{first_after:int,repeat:bool,max_per_load:int}
	 */
	public static function defaults() {
		return array(
			'first_after'  => 4,
			'repeat'       => true,
			'max_per_load' => 3,
		);
	}

	/**
	 * Saved settings, clamped to the allowed ranges.
	 *
	 * @return array{first_after:int,repeat:bool,max_per_load:int}
	 */
	public function settings() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$out   = self::defaults();

		if ( isset( $saved['first_after'] ) ) {
			$out['first_after'] = max( 1, min( 20, (int) $saved['first_after'] ) );
		}
		if ( array_key_exists( 'repeat', $saved ) ) {
			$out['repeat'] = (bool) $saved['repeat'];
		}
		if ( isset( $saved['max_per_load'] ) ) {
			$out['max_per_load'] = max( 1, min( 5, (int) $saved['max_per_load'] ) );
		}

		return $out;
	}

	/**
	 * Create the BuddyNext slots if they are missing.
	 */
	public function activate() {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults() );
		}
		$this->ensure_slots();
	}

	/**
	 * Store the three BuddyNext placements in WB Ad Manager.
	 */
	public function ensure_slots() {
		if ( ! class_exists( '\WBAM\Core\Settings_Helper' ) ) {
			return;
		}

		$slots = \WBAM\Core\Settings_Helper::get( 'ad_slots', array() );
		$slots = is_array( $slots ) ? $slots : array();

		$wanted = array(
			'buddynext_feed'    => array(
				'name'  => 'BuddyNext activity feed',
				'shape' => 'banner',
			),
			'buddynext_members' => array(
				'name'  => 'BuddyNext members directory',
				'shape' => 'banner',
			),
			'buddynext_spaces'  => array(
				'name'  => 'BuddyNext spaces directory',
				'shape' => 'banner',
			),
		);

		$changed = false;
		foreach ( $wanted as $slug => $slot ) {
			if ( empty( $slots[ $slug ] ) || ! is_array( $slots[ $slug ] ) ) {
				$slots[ $slug ] = $slot;
				$changed        = true;
			}
		}

		if ( $changed ) {
			\WBAM\Core\Settings_Helper::update( 'ad_slots', $slots );
		}
	}

	/**
	 * Front-end styles for the billboard and the BuddyNext slots.
	 */
	public function enqueue() {
		if ( is_admin() ) {
			return;
		}
		wp_enqueue_style(
			'crucial-crucian-ads',
			plugins_url( 'assets/ads.css', CC_ADS_FILE ),
			array(),
			CC_ADS_VERSION
		);
	}

	/**
	 * Settings → Crucial Crucian Ads.
	 */
	public function admin_menu() {
		add_options_page(
			__( 'Crucial Crucian Ads', 'crucial-crucian-ads' ),
			__( 'Crucial Crucian Ads', 'crucial-crucian-ads' ),
			'manage_options',
			'crucial-crucian-ads',
			array( $this, 'render_settings' )
		);
	}

	/**
	 * Register the frequency option.
	 */
	public function register_settings() {
		register_setting(
			'cc_ads_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Clamp frequency settings.
	 *
	 * @param mixed $input Raw option.
	 * @return array{first_after:int,repeat:bool,max_per_load:int}
	 */
	public function sanitize_settings( $input ) {
		$input = is_array( $input ) ? $input : array();
		return array(
			'first_after'  => max( 1, min( 20, isset( $input['first_after'] ) ? (int) $input['first_after'] : 4 ) ),
			'repeat'       => ! empty( $input['repeat'] ),
			'max_per_load' => max( 1, min( 5, isset( $input['max_per_load'] ) ? (int) $input['max_per_load'] : 3 ) ),
		);
	}

	/**
	 * Settings form.
	 */
	public function render_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = $this->settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Crucial Crucian Ads', 'crucial-crucian-ads' ); ?></h1>
			<p><?php esc_html_e( 'These settings control ads inside the BuddyNext activity feed. Members and spaces show one banner above the directory.', 'crucial-crucian-ads' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'cc_ads_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="cc-ads-first-after"><?php esc_html_e( 'First ad after', 'crucial-crucian-ads' ); ?></label></th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION ); ?>[first_after]" id="cc-ads-first-after" type="number" min="1" max="20" value="<?php echo esc_attr( (string) $settings['first_after'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Show the first feed ad after this many posts. Default 4. Range 1–20.', 'crucial-crucian-ads' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Repeat', 'crucial-crucian-ads' ); ?></th>
						<td>
							<label>
								<input name="<?php echo esc_attr( self::OPTION ); ?>[repeat]" type="checkbox" value="1" <?php checked( $settings['repeat'] ); ?> />
								<?php esc_html_e( 'Show another ad every N posts. Turn this off to show only the first ad.', 'crucial-crucian-ads' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cc-ads-max"><?php esc_html_e( 'Most ads in one load', 'crucial-crucian-ads' ); ?></label></th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION ); ?>[max_per_load]" id="cc-ads-max" type="number" min="1" max="5" value="<?php echo esc_attr( (string) $settings['max_per_load'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Cap the ads in one feed load, including Load more. Default 3. Range 1–5.', 'crucial-crucian-ads' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Before-content ads belong on single posts, not pages.
	 *
	 * @param int[]  $ids       Ad IDs.
	 * @param string $placement Placement ID.
	 * @return int[]
	 */
	public function limit_content_to_posts( $ids, $placement ) {
		if ( 'content' === $placement && ! is_singular( 'post' ) ) {
			return array();
		}
		return $ids;
	}

	/**
	 * Sidebar ad on a single post, above the existing widgets.
	 *
	 * @param string|int $index Sidebar ID.
	 */
	public function single_post_sidebar( $index ) {
		if ( 'sidebar-right' !== $index || ! is_singular( 'post' ) ) {
			return;
		}
		$this->echo_slot( 'widget', 'cc-ads-sidebar-slot' );
	}

	public function feed_home_before() {
		$this->start_feed( 'home', 15 );
	}

	public function feed_explore_before() {
		$this->start_feed( 'explore', 12 );
	}

	public function feed_space_before() {
		$this->start_feed( 'space', 10 );
	}

	public function feed_after() {
		$this->feed_context = '';
	}

	/**
	 * @param string $context   Feed context.
	 * @param int    $page_size Cards BuddyNext adds on Load more.
	 */
	private function start_feed( $context, $page_size ) {
		$this->feed_context = $context;
		$this->seen         = 0;
		$this->shown        = 0;
		$this->batch_size   = max( 1, (int) $page_size );
		$this->window_shown = $this->batch_size;
		$this->paged_feed   = false;

		if ( class_exists( '\BuddyNext\Feed\FeedWindow' ) ) {
			$window             = \BuddyNext\Feed\FeedWindow::read( $this->batch_size );
			$this->batch_size   = max( 1, (int) ( $window['page_size'] ?? $this->batch_size ) );
			$this->window_shown = max( $this->batch_size, (int) ( $window['shown'] ?? $this->batch_size ) );
			$this->paged_feed   = $this->window_shown > $this->batch_size;
		}
	}

	/**
	 * Insert a feed ad after the configured card.
	 *
	 * @param string $html     Rendered template.
	 * @param string $relative Template path relative to the BuddyNext templates directory.
	 * @return string
	 */
	public function inject_feed_ad( $html, $relative ) {
		if ( '' === $this->feed_context ) {
			return $html;
		}

		$is_explore = ( 'partials/explore-card.php' === $relative );
		$is_post    = ( 'partials/post-card.php' === $relative );

		if ( $is_explore && 'explore' !== $this->feed_context ) {
			return $html;
		}
		if ( $is_post && ! in_array( $this->feed_context, array( 'home', 'space' ), true ) ) {
			return $html;
		}
		if ( ! $is_explore && ! $is_post ) {
			return $html;
		}

		++$this->seen;

		$settings = $this->settings();
		$every    = $settings['first_after'];
		$position = $this->seen;
		// Load more re-renders the whole feed. Count each batch of new cards on its own.
		// Cards painted past the requested window stay in the last batch.
		if ( $this->paged_feed ) {
			$in_window = min( $this->seen, $this->window_shown );
			$batch     = (int) floor( ( $in_window - 1 ) / $this->batch_size );
			$start     = ( $batch * $this->batch_size ) + 1;
			$position  = $this->seen - $start + 1;
			if ( 1 === $position ) {
				$this->shown = 0;
			}
		}
		if ( 0 !== $position % $every ) {
			return $html;
		}
		if ( ! $settings['repeat'] && $this->shown > 0 ) {
			return $html;
		}
		if ( $this->shown >= $settings['max_per_load'] ) {
			return $html;
		}

		$ad = $this->placement_html( self::SLOT_FEED );
		if ( '' === $ad ) {
			return $html;
		}

		++$this->shown;
		return $html . '<div class="cc-ads-feed-slot">' . $ad . '</div>';
	}

	/**
	 * One banner above the members directory. Hero and grid hooks can both fire.
	 */
	public function members_banner() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;
		$this->echo_slot( self::SLOT_MEMBERS, 'cc-ads-directory-slot' );
	}

	/**
	 * One banner above the spaces directory.
	 */
	public function spaces_banner() {
		$this->echo_slot( self::SLOT_SPACES, 'cc-ads-directory-slot' );
	}

	/**
	 * Sidebar slot in the BuddyNext right rail.
	 */
	public function right_rail() {
		$this->echo_slot( 'widget', 'cc-ads-rail-slot' );
	}

	/**
	 * Print a placement only when it has an ad.
	 *
	 * @param string $placement Placement ID.
	 * @param string $class     Wrapper class.
	 */
	private function echo_slot( $placement, $class ) {
		$html = $this->placement_html( $placement );
		if ( '' === $html ) {
			return;
		}
		echo '<div class="' . esc_attr( $class ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WB Ad Manager returns escaped placement HTML.
	}

	/**
	 * @param string $placement Placement ID.
	 * @return string
	 */
	private function placement_html( $placement ) {
		if ( ! class_exists( '\WBAM\Modules\Placements\Placement_Engine' ) ) {
			return '';
		}
		$html = \WBAM\Modules\Placements\Placement_Engine::get_instance()->render_placement( $placement );
		return is_string( $html ) ? $html : '';
	}
}
