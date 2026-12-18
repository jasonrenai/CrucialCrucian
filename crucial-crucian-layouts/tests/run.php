<?php
/**
 * Layout stylesheet checks. No WordPress load.
 */

$css = file_get_contents( dirname( __DIR__ ) . '/assets/layouts.css' );
$failed = 0;

/**
 * @param string $label
 * @param bool   $condition
 */
function cc_layouts_assert( $label, $condition ) {
	global $failed;
	if ( $condition ) {
		echo "ok  $label\n";
		return;
	}
	$failed++;
	echo "FAIL $label\n";
}

cc_layouts_assert( 'logos use contain', false !== strpos( $css, 'object-fit: contain' ) );
cc_layouts_assert( 'logos stay centered', false !== strpos( $css, 'object-position: center center' ) );
cc_layouts_assert( 'card images included', false !== strpos( $css, '.listora-card__image[src*="logo" i]' ) );
cc_layouts_assert( 'gallery images included', false !== strpos( $css, '.listora-detail__gallery-image[src*="logo" i]' ) );
cc_layouts_assert( 'quick view included', false !== strpos( $css, '.listora-qv-gallery__image[src*="logo" i]' ) );
cc_layouts_assert( 'related cards included', false !== strpos( $css, '.cc-listing-card img[src*="logo" i]' ) );
cc_layouts_assert( 'hover zoom does not crop logos', false !== strpos( $css, 'transform: none' ) );
cc_layouts_assert( 'photos are not forced to contain', false === strpos( $css, '.listora-card__image {' ) );
cc_layouts_assert( 'avatars are not restyled', false === strpos( $css, '.avatar' ) );
cc_layouts_assert( 'ads are not restyled', false === strpos( $css, 'wbam-ad' ) );
cc_layouts_assert( 'logo ground is white', false !== strpos( $css, 'background-color: #fff' ) );
cc_layouts_assert( 'logo frame is white', false !== strpos( $css, 'background: #fff' ) );
cc_layouts_assert( 'muted card fill is not the logo ground', false === strpos( $css, '--listora-bg-muted' ) );

if ( $failed ) {
	echo "$failed failed\n";
	exit( 1 );
}

echo "all passed\n";
