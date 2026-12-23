<?php
/**
 * Privacy, terms, and refunds page content.
 *
 * @package Crucial_Crucian_Directory
 */

defined( 'ABSPATH' ) || exit;

/**
 * Restores the public legal pages from the plugin copy.
 */
class CC_Legal_Pages {

	const VERSION = '2026-12-23';
	const OPTION  = 'cc_legal_pages_version';

	/**
	 * Seed pages when the stored copy is behind this version.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_seed' ), 30 );
	}

	/**
	 * Write the current legal copy onto the existing pages.
	 *
	 * @return void
	 */
	public static function maybe_seed() {
		if ( get_option( self::OPTION ) === self::VERSION ) {
			return;
		}
		self::seed();
	}

	/**
	 * Update the three published legal pages.
	 *
	 * @return array<string, int> Slug to page ID.
	 */
	public static function seed() {
		$updated = array();
		foreach ( self::pages() as $slug => $page ) {
			$existing = get_page_by_path( $slug );
			if ( ! $existing || 'publish' !== $existing->post_status ) {
				continue;
			}
			$result = wp_update_post(
				array(
					'ID'           => (int) $existing->ID,
					'post_content' => $page['content'],
					'post_title'   => $page['title'],
				),
				true
			);
			if ( ! is_wp_error( $result ) ) {
				$updated[ $slug ] = (int) $existing->ID;
			}
		}
		if ( 3 === count( $updated ) ) {
			update_option( self::OPTION, self::VERSION, false );
		}
		return $updated;
	}

	/**
	 * Page titles and HTML bodies.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function pages() {
		$contact = home_url( '/contact/' );
		$privacy = home_url( '/privacy-policy/' );
		$terms   = home_url( '/terms-of-service/' );
		$refunds = home_url( '/refund_returns/' );

		return array(
			'privacy-policy'   => array(
				'title'   => 'Privacy Policy',
				'content' => self::privacy_html( $contact, $terms ),
			),
			'terms-of-service' => array(
				'title'   => 'Terms of Service',
				'content' => self::terms_html( $contact, $privacy, $refunds ),
			),
			'refund_returns'   => array(
				'title'   => 'Refund and Returns Policy',
				'content' => self::refunds_html( $contact, $terms ),
			),
		);
	}

	/**
	 * Privacy policy HTML.
	 *
	 * @param string $contact Contact URL.
	 * @param string $terms   Terms URL.
	 * @return string
	 */
	private static function privacy_html( $contact, $terms ) {
		$contact = esc_url( $contact );
		$terms   = esc_url( $terms );

		return <<<HTML
<p>Last updated December 23, 2026</p>
<p>This privacy policy explains how Crucial Crucian collects, uses, and shares information when you visit or use this site. Crucial Crucian is a Virgin Islands listings, events, marketplace, and social site. By using the site, including social features, you accept this policy and our <a href="{$terms}">Terms of Service</a>, including the moderation rules.</p>
<h2>Information we collect</h2>
<p>We collect information you give us and information created when you use the site.</p>
<ul>
<li>Account details, such as a username, email address, and password.</li>
<li>Profile details you choose to add.</li>
<li>Listings, events, marketplace posts, photos, and other content you submit.</li>
<li>Social activity, such as posts, comments, follows, and messages sent through the site.</li>
<li>Messages you send through contact or support forms.</li>
<li>Advertising details, such as the ads you buy, the pages or placements you choose, and related billing records handled by our payment providers.</li>
<li>Technical information, such as IP address, browser type, device type, pages viewed, and referring pages.</li>
</ul>
<h2>How we use information</h2>
<p>We use information to run the site, not to sell personal information. We use it to:</p>
<ul>
<li>Create and manage accounts.</li>
<li>Publish and manage listings, events, marketplace posts, and social activity.</li>
<li>Show advertising on the platform, including house ads and ads bought by advertisers.</li>
<li>Measure ad delivery and basic site use.</li>
<li>Moderate content, prevent spam and abuse, and enforce our rules.</li>
<li>Respond to support requests.</li>
<li>Keep the site secure and working.</li>
<li>Meet legal obligations.</li>
</ul>
<p>We do not sell personal information. We use information to advertise on the platform. That means we may use site activity, listing context, and similar information to decide which ads to show on Crucial Crucian and to report ad performance to advertisers in aggregate or as needed to fulfill an ad order.</p>
<h2>Cookies and ads</h2>
<p>We use cookies and similar technologies to keep you signed in, remember preferences, keep the site secure, understand how the site is used, and deliver advertising on the platform. You can control cookies through your browser. Blocking some cookies may limit sign-in, checkout, or other features.</p>
<h2>How we share information</h2>
<p>We share information only as needed to operate the site:</p>
<ul>
<li>With service providers that host the site, send email, process payments, provide security, or help us deliver ads.</li>
<li>When you publish content. Listings, events, marketplace posts, profile details you make public, and social posts can be seen by other people.</li>
<li>When we believe disclosure is needed to protect the site, our users, or the public, or to comply with law.</li>
<li>If the site is transferred as part of a reorganization, the information may move with it under this policy.</li>
</ul>
<p>Public listing and seller information is shown so visitors can find businesses, places, events, and goods. We are not responsible for what sellers sell on the platform, or for how a seller uses information you give that seller directly.</p>
<h2>Your choices</h2>
<p>You can review or update account details while signed in. You can ask us to access, correct, or delete personal information we hold about you, subject to legal and operational limits. You can stop using social features, close an account, or unsubscribe from optional email. Browser settings can limit cookies.</p>
<h2>How long we keep information</h2>
<p>We keep information for as long as an account is active and as long as needed to operate the site, resolve disputes, enforce our terms, and meet legal duties. Public posts may remain visible until they are removed. Backup copies may last for a limited time after deletion.</p>
<h2>Children</h2>
<p>The site is intended for adults. We do not knowingly collect personal information from children under 13. If you believe a child has provided personal information, contact us and we will take reasonable steps to delete it.</p>
<h2>Changes</h2>
<p>We may update this policy. The date at the top shows the latest version. Continued use of the site after an update means you accept the revised policy.</p>
<h2>Contact</h2>
<p>Questions about this policy can be sent through our <a href="{$contact}">Contact</a> page.</p>
HTML;
	}

	/**
	 * Terms of service HTML.
	 *
	 * @param string $contact Contact URL.
	 * @param string $privacy Privacy URL.
	 * @param string $refunds Refunds URL.
	 * @return string
	 */
	private static function terms_html( $contact, $privacy, $refunds ) {
		$contact = esc_url( $contact );
		$privacy = esc_url( $privacy );
		$refunds = esc_url( $refunds );

		return <<<HTML
<p>Last updated December 23, 2026</p>
<p>These terms govern use of Crucial Crucian, a Virgin Islands listings, events, marketplace, and social site. By creating an account, posting content, buying an ad, or otherwise using the site, you accept these terms, our <a href="{$privacy}">Privacy Policy</a>, and our <a href="{$refunds}">Refund and Returns Policy</a>. If you do not agree, do not use the site.</p>
<h2>Accounts</h2>
<p>You must provide accurate account information and keep your login secure. You are responsible for activity under your account. We may refuse, suspend, or close an account that breaks these terms or our moderation rules.</p>
<h2>Listings, events, and marketplace sellers</h2>
<p>Members and businesses may submit listings, events, and marketplace items. You are responsible for the content you post and for any goods or services you offer. Crucial Crucian is a platform. We are not the seller of marketplace goods or of goods and services offered by listed businesses, unless a page clearly says Crucial Crucian is the seller.</p>
<p>We are not responsible for what sellers sell on the platform, including the quality, safety, legality, delivery, or description of those items. Deals between buyers and sellers are between those parties. We may remove a listing or account, but we do not guarantee any listing, seller, or transaction.</p>
<h2>Advertising</h2>
<p>Advertisers may buy placements on the platform. Ad content must be lawful and must not mislead visitors. We may reject or remove an ad. Payment for ads follows the offer shown at purchase and our refunds policy. We use information to advertise on the platform, as described in the privacy policy. We are not selling personal information.</p>
<h2>Social features and moderation</h2>
<p>The site includes social features such as activity posts, comments, follows, and member profiles. By using social features, you accept our moderation rules. We may review, edit, refuse, or remove content, and we may limit or close accounts, when we believe the rules or these terms have been broken.</p>
<p>You may not use the site to:</p>
<ul>
<li>Post spam, scams, or repeated promotional junk.</li>
<li>Harass, threaten, or abuse anyone.</li>
<li>Post illegal content, or content that exploits or endangers minors.</li>
<li>Impersonate another person or business.</li>
<li>Share someone else's private information without permission.</li>
<li>Infringe copyright or other rights.</li>
<li>Interfere with the site, scrape it abusively, or attempt unauthorized access.</li>
<li>Post malware or deceptive links.</li>
</ul>
<p>We may remove content or accounts with or without notice. Report problems through the <a href="{$contact}">Contact</a> page.</p>
<h2>Your content</h2>
<p>You keep ownership of content you post. You give Crucial Crucian a non-exclusive license to host, display, and distribute that content on the site and in related promotion of the site. You confirm you have the rights needed to post it.</p>
<h2>Acceptable use of the platform</h2>
<p>Use the site only for lawful purposes. Do not copy the site's design or data in bulk, or use the site in a way that harms other users or the service.</p>
<h2>Disclaimer</h2>
<p>The site is provided as available. Listings, events, ads, and member posts come from users and third parties. We do not warrant that content is accurate, complete, or current. To the fullest extent allowed by law, Crucial Crucian is not liable for indirect, incidental, or consequential damages, or for dealings between users, buyers, and sellers.</p>
<h2>Changes</h2>
<p>We may update these terms. The date at the top shows the latest version. Continued use of the site after an update means you accept the revised terms.</p>
<h2>Contact</h2>
<p>Questions about these terms can be sent through our <a href="{$contact}">Contact</a> page.</p>
HTML;
	}

	/**
	 * Refunds and returns HTML.
	 *
	 * @param string $contact Contact URL.
	 * @param string $terms   Terms URL.
	 * @return string
	 */
	private static function refunds_html( $contact, $terms ) {
		$contact = esc_url( $contact );
		$terms   = esc_url( $terms );

		return <<<HTML
<p>Last updated December 23, 2026</p>
<p>This policy explains refunds and returns on Crucial Crucian. It should be read with our <a href="{$terms}">Terms of Service</a>.</p>
<h2>Marketplace purchases</h2>
<p>Marketplace purchases are between the buyer and the seller. Crucial Crucian is not the seller of marketplace goods unless a listing clearly says otherwise. We are not responsible for what sellers sell on the platform.</p>
<p>Sellers set their own return, exchange, and refund terms unless a listing says otherwise. Read the listing and ask the seller before you buy. If a seller published return terms, those terms apply to that purchase. If a listing does not state return terms, contact the seller directly about a return or refund.</p>
<p>Crucial Crucian may help you reach a seller, but we do not take possession of marketplace goods and we do not decide a seller's return outcome, except where the law requires otherwise.</p>
<h2>Listed businesses and services</h2>
<p>Bookings, tickets, meals, tours, lodging, and other services offered by listed businesses are between you and that business. Their own policies apply. Crucial Crucian is a directory and community platform, not the provider of those services.</p>
<h2>Advertising and other digital purchases from Crucial Crucian</h2>
<p>If you buy advertising or another digital service directly from Crucial Crucian, the offer shown at checkout applies. Digital ad placements that have already started running are generally not refundable, unless we could not deliver the placement or the law requires a refund. Unused prepaid amounts may be reviewed case by case. Contact support with the order details.</p>
<h2>How to ask for help</h2>
<p>For a marketplace or seller issue, contact the seller first. If you need help reaching support about the platform, an ad purchase, or an account issue, use our <a href="{$contact}">Contact</a> page. Include the listing or order details, the seller name if you have it, and what you are asking for.</p>
<h2>Changes</h2>
<p>We may update this policy. The date at the top shows the latest version.</p>
HTML;
	}
}
