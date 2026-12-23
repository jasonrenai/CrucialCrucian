<?php
/**
 * Native Flow.
 *
 * @package Crucial_Crucian_Ads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks placements, feed and archive frequency, and the advertiser funnel.
 */
class CC_Ads {

	const OPTION = 'cc_ads_settings';

	const SLOT_FEED    = 'slot_buddynext_feed';
	const SLOT_MEMBERS = 'slot_buddynext_members';
	const SLOT_SPACES  = 'slot_buddynext_spaces';
	const SLOT_ARCHIVE = 'slot_archive';
	const SLOT_FOOTER  = 'slot_footer';

	/**
	 * @var CC_Ads|null
	 */
	private static $instance = null;

	/**
	 * @var string
	 */
	private $feed_context = '';

	/**
	 * @var int
	 */
	private $seen = 0;

	/**
	 * @var int
	 */
	private $shown = 0;

	/**
	 * @var int
	 */
	private $batch_size = 12;

	/**
	 * @var bool
	 */
	private $paged_feed = false;

	/**
	 * @var int
	 */
	private $window_shown = 12;

	/**
	 * Cards seen in the current archive.
	 *
	 * @var array<string,int>
	 */
	private $archive_seen = array();

	/**
	 * Ads shown in the current archive.
	 *
	 * @var array<string,int>
	 */
	private $archive_shown = array();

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
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );

		add_filter( 'wbam_ads_for_placement', array( $this, 'limit_content_to_posts' ), 20, 2 );
		add_filter( 'wbam_show_ad_label', '__return_false' );
		add_filter( 'the_content', array( $this, 'frame_article_ad' ), 35 );
		add_filter( 'the_content', array( $this, 'article_end_ad' ), 40 );
		add_action( 'template_redirect', array( $this, 'page_buffer' ), 99 );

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

		add_action( 'wb_listora_grid_after_card', array( $this, 'listing_after_card' ), 10, 1 );
		add_action( 'loop_start', array( $this, 'article_loop_start' ) );
		add_action( 'the_post', array( $this, 'article_before_post' ), 5, 2 );
		add_action( 'loop_end', array( $this, 'article_loop_end' ) );
		add_action( 'template_redirect', array( $this, 'listings_buffer' ), 20 );
		add_filter( 'the_content', array( $this, 'events_page_ads' ), 30 );
		add_action( 'template_redirect', array( $this, 'events_category_buffer' ), 0 );

		add_action( 'wbam_advertiser_registered', array( $this, 'activate_advertiser' ), 20, 2 );
		add_filter( 'the_content', array( $this, 'funnel_panel' ), 8 );
		add_shortcode( 'cc_ad_packages', array( $this, 'packages_shortcode' ) );
		add_filter( 'the_content', array( $this, 'advertise_packages' ), 12 );
	}

	/**
	 * Archive surfaces that can carry ads.
	 *
	 * @return array<string,string>
	 */
	public static function archive_labels() {
		return array(
			'listings' => 'Listings',
			'events'   => 'Events',
			'articles' => 'Articles',
			'status'   => 'Status updates',
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		$archive = array(
			'enabled'      => true,
			'first_after'  => 6,
			'repeat'       => true,
			'max_per_load' => 2,
		);

		return array(
			'first_after'  => 4,
			'repeat'       => true,
			'max_per_load' => 3,
			'archives'     => array(
				'listings' => $archive,
				'events'   => array_merge( $archive, array( 'first_after' => 4 ) ),
				'articles' => array_merge( $archive, array( 'first_after' => 4 ) ),
				'status'   => array_merge( $archive, array( 'first_after' => 4 ) ),
			),
			'categories'   => array(
				'listing' => array(),
				'article' => array(),
				'event'   => array(),
			),
			'house_image_id' => 0,
			'house_ad_text'  => 'Native Flow Demo',
			'house_ad_detail'=> 'St. Croix',
			'house_title'    => 'Native Flow Demo',
		);
	}

	/**
	 * Saved settings, clamped.
	 *
	 * @return array<string,mixed>
	 */
	public function settings() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		return $this->sanitize_settings( array_merge( self::defaults(), $saved ) );
	}

	/**
	 * Create slots and default settings.
	 */
	public function activate() {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults() );
		}
		$this->ensure_slots();
	}

	/**
	 * Store BuddyNext and archive placements in WB Ad Manager.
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
			'archive'           => array(
				'name'  => 'Archive card',
				'shape' => 'native',
			),
			'footer'            => array(
				'name'  => 'Footer leaderboard',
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
	 * Front-end assets.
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
		wp_enqueue_script(
			'crucial-crucian-ads',
			plugins_url( 'assets/ads.js', CC_ADS_FILE ),
			array(),
			CC_ADS_VERSION,
			true
		);

		if ( is_page( 'advertiser-dashboard' ) && ! is_user_logged_in() ) {
			wp_enqueue_script(
				'crucial-crucian-ads-funnel',
				plugins_url( 'assets/funnel.js', CC_ADS_FILE ),
				array(),
				CC_ADS_VERSION,
				true
			);
		}
	}

	/**
	 * Settings → Native Flow.
	 */
	public function admin_menu() {
		add_options_page(
			__( 'Native Flow', 'crucial-crucian-ads' ),
			__( 'Native Flow', 'crucial-crucian-ads' ),
			'manage_options',
			'crucial-crucian-ads',
			array( $this, 'render_settings' )
		);
	}

	/**
	 * Register settings.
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
	 * Clamp settings.
	 *
	 * @param mixed $input Raw option.
	 * @return array<string,mixed>
	 */
	public function sanitize_settings( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$out      = array(
			'first_after'  => max( 1, min( 20, isset( $input['first_after'] ) ? (int) $input['first_after'] : 4 ) ),
			'repeat'       => ! empty( $input['repeat'] ),
			'max_per_load' => max( 1, min( 5, isset( $input['max_per_load'] ) ? (int) $input['max_per_load'] : 3 ) ),
			'archives'     => array(),
			'categories'   => array(
				'listing' => array(),
				'article' => array(),
				'event'   => array(),
			),
		);

		$archives = isset( $input['archives'] ) && is_array( $input['archives'] ) ? $input['archives'] : array();
		foreach ( $defaults['archives'] as $key => $fallback ) {
			$row = isset( $archives[ $key ] ) && is_array( $archives[ $key ] ) ? $archives[ $key ] : $fallback;
			$out['archives'][ $key ] = array(
				'enabled'      => ! empty( $row['enabled'] ),
				'first_after'  => max( 1, min( 20, isset( $row['first_after'] ) ? (int) $row['first_after'] : (int) $fallback['first_after'] ) ),
				'repeat'       => ! empty( $row['repeat'] ),
				'max_per_load' => max( 1, min( 5, isset( $row['max_per_load'] ) ? (int) $row['max_per_load'] : (int) $fallback['max_per_load'] ) ),
			);
		}

		$categories = isset( $input['categories'] ) && is_array( $input['categories'] ) ? $input['categories'] : array();
		foreach ( array( 'listing', 'article', 'event' ) as $group ) {
			$off = isset( $categories[ $group ] ) && is_array( $categories[ $group ] ) ? $categories[ $group ] : array();
			foreach ( $off as $slug => $flag ) {
				$slug = sanitize_title( (string) $slug );
				if ( '' !== $slug && empty( $flag ) ) {
					$out['categories'][ $group ][ $slug ] = 0;
				}
			}
		}

		$image_id = isset( $input['house_image_id'] ) ? absint( $input['house_image_id'] ) : 0;
		if ( $image_id && ! wp_attachment_is_image( $image_id ) ) {
			$image_id = 0;
		}
		$out['house_image_id']  = $image_id;
		$out['house_ad_text']   = isset( $input['house_ad_text'] ) ? sanitize_text_field( (string) $input['house_ad_text'] ) : $defaults['house_ad_text'];
		$out['house_ad_detail'] = isset( $input['house_ad_detail'] ) ? sanitize_text_field( (string) $input['house_ad_detail'] ) : $defaults['house_ad_detail'];
		$out['house_title']     = isset( $input['house_title'] ) ? sanitize_text_field( (string) $input['house_title'] ) : $defaults['house_title'];

		return $out;
	}

	/**
	 * Media picker for the house ad background.
	 *
	 * @param string $hook Current admin page.
	 */
	public function admin_assets( $hook ) {
		if ( 'settings_page_crucial-crucian-ads' !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script(
			'crucial-crucian-ads-settings',
			plugins_url( 'assets/admin-settings.js', CC_ADS_FILE ),
			array( 'jquery' ),
			CC_ADS_VERSION,
			true
		);
		wp_localize_script(
			'crucial-crucian-ads-settings',
			'ccAdsSettings',
			array(
				'defaultImage' => plugins_url( 'assets/house-ad-background.png', CC_ADS_FILE ),
			)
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
			<h1><?php esc_html_e( 'Native Flow', 'crucial-crucian-ads' ); ?></h1>
			<p><?php esc_html_e( 'Feed settings control the BuddyNext activity feed. Archive settings control listings, events, articles, and status updates. A category that is unchecked shows no archive ads.', 'crucial-crucian-ads' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'cc_ads_settings_group' ); ?>
				<h2><?php esc_html_e( 'House ad', 'crucial-crucian-ads' ); ?></h2>
				<p><?php esc_html_e( 'These fields control the Native Flow house ad card: the background image, the text on the image, and the title under the card.', 'crucial-crucian-ads' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Background image', 'crucial-crucian-ads' ); ?></th>
						<td>
							<?php
							$preview = $this->house_background_url( $settings );
							?>
							<img id="cc-ads-house-preview" src="<?php echo esc_url( $preview ); ?>" alt="" style="display:block;width:160px;height:160px;object-fit:cover;border:1px solid #dcdcde;border-radius:8px;margin-bottom:8px;" />
							<input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[house_image_id]" id="cc-ads-house-image-id" value="<?php echo esc_attr( (string) $settings['house_image_id'] ); ?>" />
							<button type="button" class="button" id="cc-ads-house-image-select"><?php esc_html_e( 'Select image', 'crucial-crucian-ads' ); ?></button>
							<button type="button" class="button" id="cc-ads-house-image-clear"><?php esc_html_e( 'Use default image', 'crucial-crucian-ads' ); ?></button>
							<p class="description"><?php esc_html_e( 'Shown behind the ad text on native house ad cards.', 'crucial-crucian-ads' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cc-ads-house-ad-text"><?php esc_html_e( 'Ad text', 'crucial-crucian-ads' ); ?></label></th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION ); ?>[house_ad_text]" id="cc-ads-house-ad-text" type="text" class="regular-text" value="<?php echo esc_attr( $settings['house_ad_text'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Main line drawn on the background image.', 'crucial-crucian-ads' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cc-ads-house-ad-detail"><?php esc_html_e( 'Ad supporting text', 'crucial-crucian-ads' ); ?></label></th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION ); ?>[house_ad_detail]" id="cc-ads-house-ad-detail" type="text" class="regular-text" value="<?php echo esc_attr( $settings['house_ad_detail'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Smaller line under the ad text, such as a place name.', 'crucial-crucian-ads' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cc-ads-house-title"><?php esc_html_e( 'Title text', 'crucial-crucian-ads' ); ?></label></th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION ); ?>[house_title]" id="cc-ads-house-title" type="text" class="regular-text" value="<?php echo esc_attr( $settings['house_title'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Title shown under the house ad card.', 'crucial-crucian-ads' ); ?></p>
						</td>
					</tr>
				</table>
				<h2><?php esc_html_e( 'Activity feed', 'crucial-crucian-ads' ); ?></h2>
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
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Archive frequency', 'crucial-crucian-ads' ); ?></h2>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Archive', 'crucial-crucian-ads' ); ?></th>
							<th><?php esc_html_e( 'Show ads', 'crucial-crucian-ads' ); ?></th>
							<th><?php esc_html_e( 'First ad after', 'crucial-crucian-ads' ); ?></th>
							<th><?php esc_html_e( 'Repeat', 'crucial-crucian-ads' ); ?></th>
							<th><?php esc_html_e( 'Most ads', 'crucial-crucian-ads' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( self::archive_labels() as $key => $label ) : ?>
						<?php $row = $settings['archives'][ $key ]; ?>
						<tr>
							<td><?php echo esc_html( $label ); ?></td>
							<td><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[archives][<?php echo esc_attr( $key ); ?>][enabled]" value="1" <?php checked( $row['enabled'] ); ?> /></td>
							<td><input type="number" min="1" max="20" name="<?php echo esc_attr( self::OPTION ); ?>[archives][<?php echo esc_attr( $key ); ?>][first_after]" value="<?php echo esc_attr( (string) $row['first_after'] ); ?>" /></td>
							<td><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[archives][<?php echo esc_attr( $key ); ?>][repeat]" value="1" <?php checked( $row['repeat'] ); ?> /></td>
							<td><input type="number" min="1" max="5" name="<?php echo esc_attr( self::OPTION ); ?>[archives][<?php echo esc_attr( $key ); ?>][max_per_load]" value="<?php echo esc_attr( (string) $row['max_per_load'] ); ?>" /></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p class="description"><?php esc_html_e( 'Listings default to an ad after every 6 cards, at most 2. Events, articles, and status updates default to every 4 cards, at most 2.', 'crucial-crucian-ads' ); ?></p>

				<?php
				$this->render_category_checks( 'listing', __( 'Listing categories', 'crucial-crucian-ads' ), 'listora_listing_cat', $settings );
				$this->render_category_checks( 'article', __( 'Article categories', 'crucial-crucian-ads' ), 'category', $settings );
				$this->render_category_checks( 'event', __( 'Event categories', 'crucial-crucian-ads' ), 'evnm_event_category', $settings );
				?>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Category on/off checkboxes. Unchecked categories are stored as off.
	 *
	 * @param string               $group    listing, article, or event.
	 * @param string               $title    Heading.
	 * @param string               $taxonomy Taxonomy name.
	 * @param array<string,mixed>  $settings Settings.
	 */
	private function render_category_checks( $group, $title, $taxonomy, $settings ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
			)
		);
		if ( is_wp_error( $terms ) || ! $terms ) {
			return;
		}
		$off = isset( $settings['categories'][ $group ] ) ? $settings['categories'][ $group ] : array();
		echo '<h2>' . esc_html( $title ) . '</h2><fieldset style="display:flex;flex-wrap:wrap;gap:8px 18px;max-width:920px;">';
		foreach ( $terms as $term ) {
			if ( 'event' === $group && 'cruise-ship' === $term->slug ) {
				continue;
			}
			$on = empty( $off[ $term->slug ] );
			printf(
				'<label><input type="hidden" name="%1$s[categories][%2$s][%3$s]" value="0" /><input type="checkbox" name="%1$s[categories][%2$s][%3$s]" value="1" %4$s /> %5$s</label>',
				esc_attr( self::OPTION ),
				esc_attr( $group ),
				esc_attr( $term->slug ),
				checked( $on, true, false ),
				esc_html( $term->name )
			);
		}
		echo '</fieldset>';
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
	 * Sidebar ad on a single post.
	 *
	 * @param string|int $index Sidebar ID.
	 */
	public function single_post_sidebar( $index ) {
		if ( 'sidebar-right' !== $index || ! is_singular( 'post' ) ) {
			return;
		}
		$this->echo_framed( 'widget', 'cc-ads-sidebar-slot cc-ads-rect' );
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
	 * Whether the explore view is the status-updates filter.
	 *
	 * @return bool
	 */
	private function is_status_feed() {
		$filter = isset( $_GET['filter'] ) ? sanitize_key( wp_unslash( $_GET['filter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return 'explore' === $this->feed_context && 'posts' === $filter;
	}

	/**
	 * Insert a feed ad after the configured card.
	 *
	 * @param string $html     Rendered template.
	 * @param string $relative Template path.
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
		if ( $this->is_status_feed() ) {
			$row = $settings['archives']['status'];
			if ( empty( $row['enabled'] ) ) {
				return $html;
			}
			$every  = $row['first_after'];
			$repeat = $row['repeat'];
			$max    = $row['max_per_load'];
			$slot   = self::SLOT_ARCHIVE;
		} else {
			$every  = $settings['first_after'];
			$repeat = $settings['repeat'];
			$max    = $settings['max_per_load'];
			$slot   = self::SLOT_FEED;
		}

		$position = $this->seen;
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
		if ( ! $repeat && $this->shown > 0 ) {
			return $html;
		}
		if ( $this->shown >= $max ) {
			return $html;
		}

		$ad = $this->placement_html( $slot );
		if ( '' === $ad ) {
			return $html;
		}

		++$this->shown;
		return $html . $this->native_card( $ad, 'feed' );
	}

	/**
	 * One banner above the members directory.
	 */
	public function members_banner() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;
		$this->echo_native( self::SLOT_MEMBERS, 'member' );
	}

	/**
	 * One banner above the spaces directory.
	 */
	public function spaces_banner() {
		$this->echo_native( self::SLOT_SPACES, 'space' );
	}

	/**
	 * Sidebar slot in the BuddyNext right rail.
	 */
	public function right_rail() {
		$this->echo_framed( 'widget', 'cc-ads-rail-slot cc-ads-rect' );
	}

	/**
	 * Ad after a listing card on directory archives.
	 *
	 * @param int $listing_id Listing ID.
	 */
	public function listing_after_card( $listing_id ) {
		if ( ! $this->is_listing_archive() ) {
			return;
		}
		if ( ! $this->category_allows( 'listing', $this->current_term_slug( 'listora_listing_cat' ) ) ) {
			return;
		}
		if ( $listing_id && ! $this->listing_categories_allow( (int) $listing_id ) ) {
			return;
		}
		$this->maybe_archive_ad( 'listings', 'div' );
	}

	/**
	 * Start the article count on the loop that actually prints the cards.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function article_loop_start( $query ) {
		if ( ! $this->is_article_archive( $query ) ) {
			return;
		}
		$this->archive_seen['articles']  = 0;
		$this->archive_shown['articles'] = 0;
	}

	/**
	 * Print an article ad after the previous card, before this one renders.
	 *
	 * @param \WP_Post  $post  Post.
	 * @param \WP_Query $query Query.
	 */
	public function article_before_post( $post, $query ) {
		unset( $post );
		if ( ! $this->is_article_archive( $query ) ) {
			return;
		}
		if ( ! empty( $this->archive_seen['articles'] ) ) {
			$this->print_archive_ad_if_due( 'articles' );
		}
		if ( ! isset( $this->archive_seen['articles'] ) ) {
			$this->archive_seen['articles']  = 0;
			$this->archive_shown['articles'] = 0;
		}
		++$this->archive_seen['articles'];
	}

	/**
	 * Print an article ad after the last card when that card lands on a slot.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function article_loop_end( $query ) {
		if ( ! $this->is_article_archive( $query ) ) {
			return;
		}
		$this->print_archive_ad_if_due( 'articles' );
		$this->print_trailing_archive_ad( 'articles' );
	}

	/**
	 * @param \WP_Query $query Query.
	 * @return bool
	 */
	private function is_article_archive( $query ) {
		// Rank Math walks the main query while printing head tags. An ad echoed there lands above the header.
		if ( ! did_action( 'wp_head' ) || doing_action( 'wp_head' ) ) {
			return false;
		}
		if ( ! $query instanceof \WP_Query || ! $query->is_main_query() || is_singular() ) {
			return false;
		}
		if ( ! is_home() && ! is_category() && ! is_tag() && ! is_date() ) {
			return false;
		}
		if ( is_category() && ! $this->category_allows( 'article', $this->current_term_slug( 'category' ) ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Print an archive ad when the cards already counted land on a slot.
	 *
	 * @param string $surface Archive key.
	 */
	private function print_archive_ad_if_due( $surface ) {
		$settings = $this->settings();
		if ( empty( $settings['archives'][ $surface ]['enabled'] ) ) {
			return;
		}
		$seen = isset( $this->archive_seen[ $surface ] ) ? (int) $this->archive_seen[ $surface ] : 0;
		if ( $seen < 1 ) {
			return;
		}
		// archive_ad_html increments the counter. Rewind so this check uses the cards already shown.
		--$this->archive_seen[ $surface ];
		$this->maybe_archive_ad( $surface, 'div' );
	}

	/**
	 * Insert archive ads into the Events page content.
	 *
	 * @param string $content Page content.
	 * @return string
	 */
	public function events_page_ads( $content ) {
		if ( ! is_page( 46575 ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		return $this->inject_event_cards( $content, '' );
	}

	/**
	 * Buffer event category archives, which the theme prints outside the content filter.
	 * Priority 0 starts this buffer before the theme buffer, so the cards are present when it closes.
	 */
	public function events_category_buffer() {
		if ( ! is_tax( 'evnm_event_category' ) ) {
			return;
		}
		$term = get_queried_object();
		if ( ! $term || 'cruise-ship' === $term->slug ) {
			return;
		}
		ob_start( array( $this, 'inject_event_cards_buffer' ) );
	}

	/**
	 * @param string $html Full page HTML.
	 * @return string
	 */
	public function inject_event_cards_buffer( $html ) {
		$term = get_queried_object();
		$slug = ( $term && ! empty( $term->slug ) ) ? $term->slug : '';
		return $this->inject_event_cards( $html, $slug );
	}

	/**
	 * Insert a banner after every N event cards.
	 *
	 * @param string $html Page or content HTML.
	 * @param string $slug Event category slug, or empty on the main events page.
	 * @return string
	 */
	private function inject_event_cards( $html, $slug ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'cc-event-card' ) ) {
			return $html;
		}
		if ( ! $this->category_allows( 'event', $slug ) ) {
			return $html;
		}

		$this->archive_seen['events']  = 0;
		$this->archive_shown['events'] = 0;

		$html = (string) preg_replace_callback(
			'/<article\b[^>]*\bcc-event-card\b[^>]*>.*?<\/article>/s',
			function ( $match ) {
				$ad = $this->archive_ad_html( 'events' );
				return $match[0] . $ad;
			},
			$html
		);

		return $this->append_trailing_ad( $html, 'events', 'cc-event-card' );
	}

	/**
	 * Buffer listing archives so a short page can still carry one ad.
	 */
	public function listings_buffer() {
		if ( ! $this->is_listing_archive() ) {
			return;
		}
		if ( ! $this->category_allows( 'listing', $this->current_term_slug( 'listora_listing_cat' ) ) ) {
			return;
		}
		ob_start( array( $this, 'listings_buffer_html' ) );
	}

	/**
	 * @param string $html Page HTML.
	 * @return string
	 */
	public function listings_buffer_html( $html ) {
		return $this->append_trailing_ad( $html, 'listings', 'listora-card' );
	}

	/**
	 * When an archive has cards but never reached the first slot, place one ad after the last card.
	 *
	 * @param string $html    HTML.
	 * @param string $surface Archive key.
	 * @param string $class   Card class.
	 * @return string
	 */
	private function append_trailing_ad( $html, $surface, $class ) {
		if ( ! is_string( $html ) || false !== strpos( $html, 'cc-ads-archive-slot' ) ) {
			return $html;
		}
		if ( ! preg_match_all( '/<article\b[^>]*\b' . preg_quote( $class, '/' ) . '\b[^>]*>.*?<\/article>/s', $html, $matches, PREG_OFFSET_CAPTURE ) ) {
			return $html;
		}
		$ad = $this->forced_archive_ad( $surface );
		if ( '' === $ad ) {
			return $html;
		}
		$last = end( $matches[0] );
		$at   = $last[1] + strlen( $last[0] );
		return substr( $html, 0, $at ) . $ad . substr( $html, $at );
	}

	/**
	 * One archive ad, used when the page is shorter than the frequency.
	 *
	 * @param string $surface Archive key.
	 * @return string
	 */
	private function forced_archive_ad( $surface ) {
		$settings = $this->settings();
		if ( empty( $settings['archives'][ $surface ]['enabled'] ) ) {
			return '';
		}
		if ( ! empty( $this->archive_shown[ $surface ] ) ) {
			return '';
		}
		$ad = $this->placement_html( self::SLOT_ARCHIVE );
		if ( '' === $ad ) {
			return '';
		}
		$this->archive_shown[ $surface ] = 1;
		$kind = 'articles' === $surface ? 'article' : ( 'events' === $surface ? 'event' : 'listing' );
		return $this->native_card( $ad, $kind );
	}

	/**
	 * Print a trailing article ad when the loop ended before the first slot.
	 *
	 * @param string $surface Archive key.
	 */
	private function print_trailing_archive_ad( $surface ) {
		if ( empty( $this->archive_seen[ $surface ] ) || ! empty( $this->archive_shown[ $surface ] ) ) {
			return;
		}
		$html = $this->forced_archive_ad( $surface );
		if ( '' !== $html ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- placement HTML from WB Ad Manager.
		}
	}

	/**
	 * Count one archive card and maybe print an ad.
	 *
	 * @param string $surface listings, events, or articles.
	 * @param string $tag     Wrapper tag.
	 * @param bool   $echo    Echo or return.
	 * @return string
	 */
	private function maybe_archive_ad( $surface, $tag, $echo = true ) {
		$html = $this->archive_ad_html( $surface, $tag );
		if ( $echo && '' !== $html ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- placement HTML from WB Ad Manager.
		}
		return $html;
	}

	/**
	 * @param string $surface Archive key.
	 * @param string $tag     div or li.
	 * @return string
	 */
	private function archive_ad_html( $surface, $tag = 'div' ) {
		$settings = $this->settings();
		$row      = $settings['archives'][ $surface ];
		if ( empty( $row['enabled'] ) ) {
			return '';
		}

		if ( ! isset( $this->archive_seen[ $surface ] ) ) {
			$this->archive_seen[ $surface ]  = 0;
			$this->archive_shown[ $surface ] = 0;
		}
		++$this->archive_seen[ $surface ];

		$seen = $this->archive_seen[ $surface ];
		if ( 0 !== $seen % (int) $row['first_after'] ) {
			return '';
		}
		if ( empty( $row['repeat'] ) && $this->archive_shown[ $surface ] > 0 ) {
			return '';
		}
		if ( $this->archive_shown[ $surface ] >= (int) $row['max_per_load'] ) {
			return '';
		}

		$ad = $this->placement_html( self::SLOT_ARCHIVE );
		if ( '' === $ad ) {
			return '';
		}

		++$this->archive_shown[ $surface ];
		$kind = 'articles' === $surface ? 'article' : ( 'events' === $surface ? 'event' : 'listing' );
		return $this->native_card( $ad, $kind );
	}

	/**
	 * Listing directory, listing archives, and listing taxonomies.
	 *
	 * @return bool
	 */
	private function is_listing_archive() {
		if ( is_page( 45352 ) || is_post_type_archive( 'listora_listing' ) ) {
			return true;
		}
		return is_tax( array( 'listora_listing_cat', 'listora_listing_location', 'listora_listing_feature', 'listora_listing_tag', 'listora_listing_type' ) );
	}

	/**
	 * A listing is hidden from ads when every one of its categories is turned off.
	 * A listing with no category still follows the archive switch.
	 *
	 * @param int $listing_id Listing ID.
	 * @return bool
	 */
	private function listing_categories_allow( $listing_id ) {
		$terms = get_the_terms( $listing_id, 'listora_listing_cat' );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return true;
		}
		foreach ( $terms as $term ) {
			if ( $this->category_allows( 'listing', $term->slug ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param string $group listing, article, or event.
	 * @param string $slug  Term slug. Empty means the mixed archive.
	 * @return bool
	 */
	private function category_allows( $group, $slug ) {
		if ( '' === $slug ) {
			return true;
		}
		$settings = $this->settings();
		return empty( $settings['categories'][ $group ][ $slug ] );
	}

	/**
	 * @param string $taxonomy Taxonomy.
	 * @return string
	 */
	private function current_term_slug( $taxonomy ) {
		if ( ! is_tax( $taxonomy ) && ! ( 'category' === $taxonomy && is_category() ) ) {
			return '';
		}
		$term = get_queried_object();
		return ( $term && ! empty( $term->slug ) ) ? $term->slug : '';
	}

	/**
	 * Let a new advertiser buy a package and submit an ad. The ad itself still waits for approval.
	 *
	 * @param int   $user_id    User ID.
	 * @param mixed $advertiser Advertiser object.
	 */
	public function activate_advertiser( $user_id, $advertiser ) {
		unset( $user_id );
		if ( is_object( $advertiser ) && isset( $advertiser->status ) && 'pending' === $advertiser->status ) {
			$advertiser->status = 'active';
			if ( method_exists( $advertiser, 'save' ) ) {
				$advertiser->save();
			}
		}
	}

	/**
	 * Show prices and the short signup path on the logged-out advertiser dashboard.
	 *
	 * @param string $content Page content.
	 * @return string
	 */
	public function funnel_panel( $content ) {
		if ( ! is_page( 'advertiser-dashboard' ) || is_user_logged_in() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$packages = $this->packages_html();
		$start    = esc_url( add_query_arg( 'start', '1', get_permalink() ) );

		ob_start();
		?>
		<div class="cc-ads-funnel">
			<h2><?php esc_html_e( 'Advertise in four steps', 'crucial-crucian-ads' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'Create an account with a username and email.', 'crucial-crucian-ads' ); ?></li>
				<li><?php esc_html_e( 'Open the password email and log in.', 'crucial-crucian-ads' ); ?></li>
				<li><?php esc_html_e( 'Buy a package from the wallet.', 'crucial-crucian-ads' ); ?></li>
				<li><?php esc_html_e( 'Upload an image ad. It goes live after approval.', 'crucial-crucian-ads' ); ?></li>
			</ol>
			<?php echo $packages; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- packages_html() returns escaped markup. ?>
			<p><a class="cc-ads-funnel__start" href="<?php echo esc_url( $start ); ?>"><?php esc_html_e( 'Start advertising', 'crucial-crucian-ads' ); ?></a></p>
		</div>
		<?php
		return ob_get_clean() . $content;
	}

	/**
	 * Shortcode for the live package list.
	 *
	 * @return string
	 */
	public function packages_shortcode() {
		return $this->packages_html();
	}

	/**
	 * Keep the Advertise page package list tied to the live packages.
	 *
	 * @param string $content Page content.
	 * @return string
	 */
	public function advertise_packages( $content ) {
		if ( ! is_page( 'advertise' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$html = $this->packages_html();
		if ( '' === $html || false !== strpos( $content, 'cc-ad-packages' ) ) {
			return $content;
		}

		$replaced = preg_replace( '#<h2>\s*Packages\s*</h2>\s*<ul>.*?</ul>#is', '<h2>Packages</h2>' . $html, $content, 1, $count );
		if ( $count && is_string( $replaced ) ) {
			return $replaced;
		}

		return $content;
	}

	/**
	 * Active packages as short stacks. Prices come from WB Ad Manager.
	 *
	 * @return string
	 */
	private function packages_html() {
		$packages = $this->active_packages();
		if ( ! $packages ) {
			return '';
		}

		ob_start();
		echo '<div class="cc-ad-packages">';
		foreach ( $packages as $package ) {
			$detail = $this->package_detail( $package );
			echo '<div class="cc-ad-package">';
			echo '<p class="cc-ad-package__price"><strong>' . esc_html( $package['name'] ) . '</strong> · ' . esc_html( $package['price'] ) . '</p>';
			if ( '' !== $detail ) {
				echo '<p class="cc-ad-package__detail">' . esc_html( $detail ) . '</p>';
			}
			echo '</div>';
		}
		echo '</div>';
		return (string) ob_get_clean();
	}

	/**
	 * Facts for each active package.
	 *
	 * @return array<int,array{name:string,price:string,impressions:string,duration:string}>
	 */
	private function active_packages() {
		if ( ! class_exists( '\WBAM_Pro\Modules\Packages\Package_Manager' ) ) {
			return array();
		}
		$manager = \WBAM_Pro\Modules\Packages\Package_Manager::get_instance();
		if ( ! method_exists( $manager, 'get_active_packages' ) ) {
			return array();
		}

		$packages = array();
		foreach ( (array) $manager->get_active_packages() as $package ) {
			if ( ! is_object( $package ) ) {
				continue;
			}
			$name = isset( $package->name ) ? trim( (string) $package->name ) : '';
			if ( '' === $name ) {
				continue;
			}

			$cpc   = isset( $package->pricing_model ) && 'cpc' === $package->pricing_model;
			$price = $cpc
				? $this->format_money( isset( $package->price_per_unit ) ? $package->price_per_unit : 0 ) . ' per click'
				: $this->format_money( isset( $package->price ) ? $package->price : 0 );

			$impressions = '';
			if ( ! $cpc && isset( $package->impressions_limit ) && (int) $package->impressions_limit > 0 ) {
				$impressions = number_format_i18n( (int) $package->impressions_limit ) . ' impressions';
			}

			$duration = '';
			if ( isset( $package->duration_days ) && (int) $package->duration_days > 0 ) {
				$days     = (int) $package->duration_days;
				$duration = sprintf( _n( '%d day', '%d days', $days, 'crucial-crucian-ads' ), $days );
			}

			$packages[] = array(
				'name'        => $name,
				'price'       => $price,
				'impressions' => $impressions,
				'duration'    => $duration,
			);
		}

		return $packages;
	}

	/**
	 * Second line of a package stack.
	 *
	 * @param array{impressions:string,duration:string} $package Package facts.
	 * @return string
	 */
	private function package_detail( $package ) {
		$bits = array();
		if ( '' !== $package['impressions'] ) {
			$bits[] = $package['impressions'];
		}
		if ( '' !== $package['duration'] ) {
			$bits[] = $package['duration'];
		}
		return implode( ' · ', $bits );
	}

	/**
	 * Format a package amount. Whole dollars stay whole.
	 *
	 * @param mixed $amount Price or per-click rate.
	 * @return string
	 */
	private function format_money( $amount ) {
		$amount = (float) $amount;
		if ( abs( $amount - round( $amount ) ) < 0.001 ) {
			return '$' . number_format_i18n( $amount, 0 );
		}
		return '$' . number_format_i18n( $amount, 2 );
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

	/**
	 * Print a display unit with an Ad tag.
	 *
	 * @param string $placement Placement ID.
	 * @param string $class     Wrapper class.
	 */
	private function echo_framed( $placement, $class ) {
		$html = $this->placement_html( $placement );
		if ( '' === $html ) {
			return;
		}
		echo '<div class="' . esc_attr( $class ) . '"><span class="cc-ad-tag">Ad</span>' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WB Ad Manager returns placement HTML.
	}

	/**
	 * Print a native card for a directory slot.
	 *
	 * @param string $placement Placement ID.
	 * @param string $kind      Card kind.
	 */
	private function echo_native( $placement, $kind ) {
		$html = $this->placement_html( $placement );
		if ( '' === $html ) {
			return;
		}
		echo $this->native_card( $html, $kind ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WB Ad Manager returns placement HTML.
	}

	/**
	 * Sponsored card that follows the surrounding card layout.
	 *
	 * @param string $ad   Placement HTML.
	 * @param string $kind listing, event, article, feed, member, or space.
	 * @return string
	 */
	private function native_card( $ad, $kind ) {
		$bits  = $this->creative_bits( $ad );
		$house = $this->is_house_ad( $ad );
		$title = $house ? $this->house_title() : ( $bits['alt'] ? $bits['alt'] : 'Sponsored' );
		$href  = $bits['href'] ? $bits['href'] : '#';
		$img   = $bits['src'];

		if ( 'article' === $kind ) {
			if ( $house ) {
				$media = '<a class="entry-media rg-post-thumbnail cc-house-ad__link" href="' . esc_url( $href ) . '">' . $this->house_creative_markup() . '</a>';
			} else {
				$media = $img ? '<a class="entry-media rg-post-thumbnail" href="' . esc_url( $href ) . '"><img src="' . esc_url( $img ) . '" alt="' . esc_attr( $title ) . '" /></a>' : '';
			}
			return '<article class="wb-grid-view cc-ads-archive-slot cc-native-card cc-native-card--article"><span class="cc-ad-tag">Ad</span>' . $media . '<div class="rg-post-content"><header class="entry-header"><h2 class="entry-title"><a href="' . esc_url( $href ) . '">' . esc_html( $title ) . '</a></h2></header></div><div class="cc-native-card__track">' . $ad . '</div></article>';
		}

		if ( 'feed' === $kind ) {
			if ( $house ) {
				$media = '<a class="cc-house-ad__link" href="' . esc_url( $href ) . '">' . $this->house_creative_markup() . '</a>';
			} else {
				$media = $img ? '<a href="' . esc_url( $href ) . '"><img src="' . esc_url( $img ) . '" alt="' . esc_attr( $title ) . '" /></a>' : '';
			}
			return '<article class="bn-post-card cc-ads-feed-slot cc-native-card cc-native-card--feed"><span class="cc-ad-tag">Ad</span>' . $media . '<h3 class="cc-native-card__title"><a href="' . esc_url( $href ) . '">' . esc_html( $title ) . '</a></h3><div class="cc-native-card__track">' . $ad . '</div></article>';
		}

		if ( $house ) {
			$media = '<div class="listora-card__media"><a class="listora-card__image-link cc-house-ad__link" href="' . esc_url( $href ) . '">' . $this->house_creative_markup() . '</a></div>';
		} else {
			$media = $img ? '<div class="listora-card__media"><a class="listora-card__image-link" href="' . esc_url( $href ) . '"><img class="listora-card__image" src="' . esc_url( $img ) . '" alt="' . esc_attr( $title ) . '" /></a></div>' : '';
		}
		$extra = ( 'member' === $kind || 'space' === $kind ) ? ' cc-ads-directory-slot' : '';
		if ( 'event' === $kind ) {
			$extra .= ' cc-event-card';
		}
		$meta = '';
		if ( 'listing' === $kind || 'event' === $kind ) {
			$meta = '<p class="listora-card__location">Sponsored</p>';
		}
		return '<article class="listora-card listora-card--standard listora-block cc-ads-archive-slot' . $extra . ' cc-native-card cc-native-card--' . esc_attr( $kind ) . '"><span class="cc-ad-tag">Ad</span>' . $media . '<div class="listora-card__body"><h3 class="listora-card__title"><a href="' . esc_url( $href ) . '">' . esc_html( $title ) . '</a></h3>' . $meta . '</div><div class="cc-native-card__track">' . $ad . '</div></article>';
	}

	/**
	 * @param string $html Placement HTML.
	 * @return array{href:string,src:string,alt:string}
	 */
	private function creative_bits( $html ) {
		$bits = array(
			'href' => '',
			'src'  => '',
			'alt'  => '',
		);
		if ( preg_match( '/href=["\']([^"\']+)["\']/', $html, $match ) ) {
			$bits['href'] = html_entity_decode( $match[1], ENT_QUOTES );
		}
		if ( preg_match( '/<img\b[^>]*\bsrc=["\']([^"\']+)["\']/', $html, $match ) ) {
			$bits['src'] = html_entity_decode( $match[1], ENT_QUOTES );
		}
		if ( preg_match( '/<img\b[^>]*\balt=["\']([^"\']*)["\']/', $html, $match ) ) {
			$bits['alt'] = html_entity_decode( $match[1], ENT_QUOTES );
		}
		return $bits;
	}

	/**
	 * Whether this placement is the Native Flow house card.
	 *
	 * @param string $html Placement HTML.
	 * @return bool
	 */
	private function is_house_ad( $html ) {
		if ( preg_match( '/data-ad-id=["\'](\d+)["\']/', $html, $match ) && (int) $match[1] === $this->house_ad_id() ) {
			return true;
		}
		return false !== strpos( $html, 'card-square.png' );
	}

	/**
	 * House card ad ID, looked up by title.
	 *
	 * @return int
	 */
	private function house_ad_id() {
		static $id = null;
		if ( null !== $id ) {
			return $id;
		}
		$found = get_posts(
			array(
				'post_type'      => 'wbam-ad',
				'post_status'    => 'publish',
				'title'          => 'Native Flow Demo card',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		$id = $found ? (int) $found[0] : 0;
		return $id;
	}

	/**
	 * Background image URL for the house card.
	 *
	 * @param array<string,mixed>|null $settings Settings, or null to load them.
	 * @return string
	 */
	private function house_background_url( $settings = null ) {
		$settings = is_array( $settings ) ? $settings : $this->settings();
		$image_id = isset( $settings['house_image_id'] ) ? (int) $settings['house_image_id'] : 0;
		if ( $image_id ) {
			$url = wp_get_attachment_image_url( $image_id, 'full' );
			if ( $url ) {
				return $url;
			}
		}
		return plugins_url( 'assets/house-ad-background.png', CC_ADS_FILE );
	}

	/**
	 * House card title from settings.
	 *
	 * @return string
	 */
	private function house_title() {
		$settings = $this->settings();
		$title    = isset( $settings['house_title'] ) ? trim( (string) $settings['house_title'] ) : '';
		return '' !== $title ? $title : 'Sponsored';
	}

	/**
	 * House card creative: background image plus editable text.
	 *
	 * @return string
	 */
	private function house_creative_markup() {
		$settings = $this->settings();
		$text     = isset( $settings['house_ad_text'] ) ? (string) $settings['house_ad_text'] : '';
		$detail   = isset( $settings['house_ad_detail'] ) ? (string) $settings['house_ad_detail'] : '';
		$label    = trim( $text . ' ' . $detail );
		$html     = '<span class="cc-house-ad" style="background-image:url(' . esc_url( $this->house_background_url( $settings ) ) . ')" role="img" aria-label="' . esc_attr( $label ? $label : $this->house_title() ) . '">';
		$html    .= '<span class="cc-house-ad__copy">';
		if ( '' !== $text ) {
			$html .= '<span class="cc-house-ad__text">' . esc_html( $text ) . '</span>';
		}
		if ( '' !== $detail ) {
			$html .= '<span class="cc-house-ad__detail">' . esc_html( $detail ) . '</span>';
		}
		$html .= '</span></span>';
		return $html;
	}

	/**
	 * Frame the in-article rectangle.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function frame_article_ad( $content ) {
		if ( ! is_singular( 'post' ) || ! is_string( $content ) || false === strpos( $content, 'wbam-placement-before-content' ) ) {
			return $content;
		}
		if ( false !== strpos( $content, 'cc-ads-content-slot' ) ) {
			return $content;
		}
		return (string) preg_replace(
			'/<div class="wbam-placement wbam-placement-before-content">.*?<\/div><\/div><\/div>/s',
			'<div class="cc-ads-content-slot cc-ads-rect"><span class="cc-ad-tag">Ad</span>$0</div>',
			$content,
			1
		);
	}

	/**
	 * Recommendation card after a single article.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function article_end_ad( $content ) {
		if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$ad = $this->placement_html( self::SLOT_ARCHIVE );
		if ( '' === $ad ) {
			return $content;
		}
		return $content . $this->native_card( $ad, 'article' );
	}

	/**
	 * Buffer the page so the footer leaderboard can sit above the Booking footer.
	 */
	public function page_buffer() {
		if ( is_admin() ) {
			return;
		}
		ob_start( array( $this, 'page_buffer_html' ) );
	}

	/**
	 * @param string $html Page HTML.
	 * @return string
	 */
	public function page_buffer_html( $html ) {
		if ( ! is_string( $html ) ) {
			return $html;
		}
		$html = str_replace( '>Advertisement<', '>Ad<', $html );
		if ( false === strpos( $html, 'cc-ads-header-slot' ) && false !== strpos( $html, 'wbam-placement-header' ) ) {
			$html = (string) preg_replace(
				'/<div class="wbam-placement wbam-placement-header">.*?<\/div><\/div><\/div>/s',
				'<div class="cc-ads-header-slot"><span class="cc-ad-tag">Ad</span>$0</div>',
				$html,
				1
			);
		}
		if ( false !== strpos( $html, 'cc-ads-footer-slot' ) || false === strpos( $html, 'id="cc-site-footer"' ) ) {
			return $html;
		}
		$ad = $this->placement_html( self::SLOT_FOOTER );
		if ( '' === $ad ) {
			return $html;
		}
		$unit = '<div class="cc-ads-footer-slot"><span class="cc-ad-tag">Ad</span>' . $ad . '</div>';
		return str_replace( '<div id="cc-site-footer"', $unit . '<div id="cc-site-footer"', $html );
	}
}
