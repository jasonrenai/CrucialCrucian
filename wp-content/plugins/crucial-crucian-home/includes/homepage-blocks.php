<?php
/**
 * Block markup for the editable Home page.
 *
 * @package Crucial_Crucian_Home
 */

defined( 'ABSPATH' ) || exit;

/**
 * One parsed block.
 *
 * @param string               $name   Block name.
 * @param array<string, mixed> $attrs  Attributes.
 * @param array<int, array>    $inner  Inner blocks.
 * @return array<string, mixed>
 */
function cc_home_parsed_block( $name, $attrs = array(), $inner = array() ) {
	$content = array();
	foreach ( $inner as $child ) {
		$content[] = null;
	}
	return array(
		'blockName'    => $name,
		'attrs'        => $attrs,
		'innerBlocks'  => $inner,
		'innerHTML'    => '',
		'innerContent' => $content,
	);
}

/**
 * Spectra text block.
 *
 * @param string $text Text.
 * @param string $tag  HTML tag.
 * @return array<string, mixed>
 */
function cc_home_text_block( $text, $tag = 'p' ) {
	return cc_home_parsed_block(
		'spectra/content',
		array(
			'text'    => $text,
			'tagName' => $tag,
		)
	);
}

/**
 * Spectra button inside a buttons wrapper.
 *
 * @param string $label Label.
 * @param string $url   URL.
 * @return array<string, mixed>
 */
function cc_home_button_block( $label, $url ) {
	return cc_home_parsed_block(
		'spectra/buttons',
		array(),
		array(
			cc_home_parsed_block(
				'spectra/button',
				array(
					'text'     => $label,
					'linkURL'  => $url,
					'showText' => true,
				)
			),
		)
	);
}

/**
 * Spectra container.
 *
 * @param array<string, mixed> $attrs Attributes.
 * @param array<int, array>    $inner Inner blocks.
 * @return array<string, mixed>
 */
function cc_home_container_block( $attrs, $inner ) {
	$attrs['variationSelected'] = true;
	if ( empty( $attrs['layout'] ) ) {
		$attrs['layout'] = array(
			'type'        => 'flex',
			'orientation' => 'vertical',
			'flexWrap'    => 'nowrap',
		);
	}
	return cc_home_parsed_block( 'spectra/container', $attrs, $inner );
}

/**
 * Listing row using Spectra Blocks Pro Loop Builder.
 *
 * @param string $title    Row heading.
 * @param string $slug     Listing category slug.
 * @param int    $term_id  Listing category term ID.
 * @param int    $query_id Unique query id.
 * @return array<string, mixed>
 */
function cc_home_listing_row_block( $title, $slug, $term_id, $query_id ) {
	$home = untrailingslashit( home_url() );
	$prev = sprintf(
		/* translators: %s: listing row title. */
		__( 'Previous %s', 'crucial-crucian-home' ),
		$title
	);
	$next = sprintf(
		/* translators: %s: listing row title. */
		__( 'Next %s', 'crucial-crucian-home' ),
		$title
	);
	return cc_home_container_block(
		array(
			'anchor'  => 'cc-home-row-' . $slug,
			'htmlTag' => 'section',
		),
		array(
			cc_home_container_block(
				array(
					'layout' => array(
						'type'           => 'flex',
						'orientation'    => 'horizontal',
						'flexWrap'       => 'wrap',
						'justifyContent' => 'space-between',
					),
				),
				array(
					cc_home_text_block( $title, 'h2' ),
					array(
						'blockName'    => 'core/html',
						'attrs'        => array(),
						'innerBlocks'  => array(),
						'innerHTML'    => '<div class="cc-home-row__tools"><button type="button" class="cc-home-row__btn" data-cc-home-scroll="prev" aria-label="' . esc_attr( $prev ) . '">&#8592;</button><button type="button" class="cc-home-row__btn" data-cc-home-scroll="next" aria-label="' . esc_attr( $next ) . '">&#8594;</button><a class="cc-home-row__all" href="' . esc_url( $home . '/listing-category/' . $slug . '/' ) . '">' . esc_html__( 'View all', 'crucial-crucian-home' ) . '</a></div>',
						'innerContent' => array( '<div class="cc-home-row__tools"><button type="button" class="cc-home-row__btn" data-cc-home-scroll="prev" aria-label="' . esc_attr( $prev ) . '">&#8592;</button><button type="button" class="cc-home-row__btn" data-cc-home-scroll="next" aria-label="' . esc_attr( $next ) . '">&#8594;</button><a class="cc-home-row__all" href="' . esc_url( $home . '/listing-category/' . $slug . '/' ) . '">' . esc_html__( 'View all', 'crucial-crucian-home' ) . '</a></div>' ),
					),
				)
			),
			cc_home_parsed_block(
				'spectra-pro/loop-builder',
				array(
					'variationSelected' => true,
					'queryId'           => (int) $query_id,
					'query'             => array(
						'perPage'  => 12,
						'postType' => 'listora_listing',
						'order'    => 'desc',
						'orderBy'  => 'date',
						'taxQuery' => array(
							'listora_listing_cat' => array( (int) $term_id ),
						),
					),
				),
				array(
					cc_home_parsed_block(
						'spectra-pro/loop-builder-child-template',
						array(
							'variationSelected' => true,
							'layout'            => array(
								'type'        => 'grid',
								'columnCount' => 3,
							),
						),
						array(
							cc_home_parsed_block( 'cc/listing-card' ),
						)
					),
					cc_home_parsed_block(
						'spectra-pro/loop-builder-child-no-results',
						array(),
						array(
							array(
								'blockName'    => 'core/paragraph',
								'attrs'        => array(),
								'innerBlocks'  => array(),
								'innerHTML'    => '<p>Nothing here yet.</p>',
								'innerContent' => array( '<p>Nothing here yet.</p>' ),
							),
						)
					),
				)
			),
		)
	);
}

/**
 * Visitor registration form matching the existing account fields.
 *
 * @return array<string, mixed>
 */
function cc_home_register_field( $block, $field_type, $label, $required = false ) {
	return cc_home_parsed_block(
		$block,
		array(),
		array(
			cc_home_parsed_block(
				'spectra-pro/form-input-label',
				array(
					'labelText'  => $label,
					'isRequired' => (bool) $required,
				)
			),
			cc_home_parsed_block(
				'spectra-pro/form-field-wrapper',
				array(),
				array(
					cc_home_parsed_block( 'spectra-pro/form-icon' ),
					cc_home_parsed_block(
						'spectra-pro/form-input-field',
						array(
							'fieldType' => $field_type,
						)
					),
				)
			),
		)
	);
}

/**
 * Visitor registration form matching the existing account fields.
 *
 * @return array<string, mixed>
 */
function cc_home_register_block() {
	return cc_home_parsed_block(
		'spectra-pro/register',
		array(
			'block_id'          => 'cc-home-register',
			'variationSelected' => true,
			'showLabels'        => true,
			'showIcons'         => false,
			'overallAlignment'  => 'left',
			'layout'            => array(
				'type'           => 'flex',
				'orientation'    => 'vertical',
				'flexWrap'       => 'nowrap',
				'justifyContent' => 'stretch',
			),
			'style'             => array(
				'spacing' => array(
					'padding' => array(
						'top'    => '0',
						'right'  => '0',
						'bottom' => '0',
						'left'   => '0',
					),
				),
			),
		),
		array(
			cc_home_register_field( 'spectra-pro/register-first-name', 'first_name', 'First name' ),
			cc_home_register_field( 'spectra-pro/register-user-name', 'username', 'Username', true ),
			cc_home_register_field( 'spectra-pro/register-email', 'email', 'Email', true ),
			cc_home_register_field( 'spectra-pro/register-password', 'password', 'Password', true ),
			cc_home_register_field( 'spectra-pro/register-confirm-password', 'confirm_password', 'Confirm password', true ),
			cc_home_parsed_block(
				'spectra-pro/form-button',
				array(
					'text' => 'Create a visitor account',
				)
			),
		)
	);
}

/**
 * Serialized homepage blocks.
 *
 * @return string
 */
function cc_home_block_markup() {
	$home = untrailingslashit( home_url() );

	$rows = array(
		array( 'Attractions', 'attractions', 809, 96401 ),
		array( 'Beaches', 'beaches', 812, 96402 ),
		array( 'Dining', 'dining', 732, 96403 ),
		array( 'Entertainment', 'entertainment', 694, 96404 ),
		array( 'Excursions', 'excursions', 895, 96405 ),
		array( 'Lodging', 'lodging', 816, 96406 ),
		array( 'Services', 'services', 558, 96407 ),
		array( 'Shopping', 'shopping', 1089, 96408 ),
	);

	$blocks = array(
		cc_home_container_block(
			array(
				'anchor'  => 'cc-home-feature',
				'htmlTag' => 'section',
				'layout'  => array(
					'type'        => 'flex',
					'orientation' => 'horizontal',
					'flexWrap'    => 'nowrap',
				),
			),
			array(
				cc_home_container_block(
					array(
						'anchor'  => 'cc-home-events',
						'htmlTag' => 'section',
					),
					array(
						cc_home_parsed_block( 'cc/annual-events' ),
					)
				),
				cc_home_container_block(
					array(
						'anchor'  => 'cc-home-activity',
						'htmlTag' => 'section',
					),
					array(
						cc_home_container_block(
							array(
								'layout' => array(
									'type'           => 'flex',
									'orientation'    => 'horizontal',
									'flexWrap'       => 'wrap',
									'justifyContent' => 'space-between',
								),
							),
							array(
								cc_home_text_block( 'Activity', 'h2' ),
								cc_home_button_block( 'View all', $home . '/activity/' ),
							)
						),
						cc_home_parsed_block( 'cc/activity' ),
					)
				),
			)
		),
	);

	foreach ( $rows as $row ) {
		$blocks[] = cc_home_listing_row_block( $row[0], $row[1], $row[2], $row[3] );
	}

	$blocks[] = cc_home_container_block(
		array(
			'anchor'  => 'cc-home-about',
			'htmlTag' => 'section',
		),
		array(
			cc_home_text_block( 'About', 'p' ),
			cc_home_text_block( 'A guide to places and the businesses behind them.', 'h2' ),
			cc_home_text_block( 'Crucial Crucian covers the islands beyond one town. Visitors save places they want to return to. Businesses list a new place or claim one already in the guide. A frontend listing or claim goes live after the phone number is verified.', 'p' ),
		)
	);

	$blocks[] = cc_home_container_block(
		array(
			'anchor'  => 'cc-home-signup',
			'align'   => 'full',
			'width'   => '100%',
			'htmlTag' => 'section',
			'layout'  => array(
				'type'             => 'flex',
				'orientation'      => 'vertical',
				'flexWrap'         => 'nowrap',
				'justifyContent'   => 'stretch',
				'verticalAlignment'=> 'stretch',
			),
		),
		array(
			cc_home_container_block(
				array(
					'width'  => '100%',
					'layout' => array(
						'type'              => 'flex',
						'orientation'       => 'horizontal',
						'flexWrap'          => 'wrap',
						'justifyContent'    => 'stretch',
						'verticalAlignment' => 'stretch',
					),
					'style'  => array(
						'spacing' => array(
							'padding' => array(
								'top'    => '0',
								'right'  => '0',
								'bottom' => '0',
								'left'   => '0',
							),
						),
					),
				),
				array(
					cc_home_container_block(
						array(
							'anchor' => 'cc-home-signup-intro',
							'layout' => array(
								'type'              => 'flex',
								'orientation'       => 'vertical',
								'flexWrap'          => 'nowrap',
								'justifyContent'    => 'center',
								'verticalAlignment' => 'center',
							),
						),
						array(
							cc_home_text_block( 'Sign up', 'p' ),
							cc_home_text_block( 'Keep a place, or put yours on the map.', 'h2' ),
						)
					),
					cc_home_container_block(
						array(
							'anchor' => 'cc-home-signup-visitor',
							'layout' => array(
								'type'             => 'flex',
								'orientation'      => 'vertical',
								'flexWrap'         => 'nowrap',
								'justifyContent'   => 'stretch',
								'verticalAlignment'=> 'stretch',
							),
							'style'  => array(
								'layout' => array(
									'selfStretch' => 'fill',
									'flexSize'    => null,
								),
							),
						),
						array(
							cc_home_text_block( 'Visitors', 'p' ),
							cc_home_text_block( 'Save places you want to return to.', 'h3' ),
							cc_home_text_block( 'Keep a short list of beaches, kitchens, and rooms across the islands.', 'p' ),
							cc_home_register_block(),
						)
					),
					cc_home_container_block(
						array(
							'anchor' => 'cc-home-signup-business',
							'layout' => array(
								'type'             => 'flex',
								'orientation'      => 'vertical',
								'flexWrap'         => 'nowrap',
								'justifyContent'   => 'stretch',
								'verticalAlignment'=> 'stretch',
							),
							'style'  => array(
								'layout' => array(
									'selfStretch' => 'fill',
									'flexSize'    => null,
								),
							),
						),
						array(
							cc_home_text_block( 'Businesses', 'p' ),
							cc_home_text_block( 'List a new place or claim one already here.', 'h3' ),
							cc_home_text_block( 'Add a business, or open a listing and claim it, after the phone number is verified.', 'p' ),
							cc_home_button_block( 'List a business', $home . '/add-listing-2/' ),
							cc_home_button_block( 'Claim a listing', $home . '/listings/' ),
						)
					),
				)
			),
		)
	);

	return serialize_blocks( $blocks );
}
