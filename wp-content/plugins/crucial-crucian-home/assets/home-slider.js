( function () {
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-cc-home-scroll]' );
		if ( ! button ) {
			return;
		}
		var row = button.closest( '[id^="cc-home-row-"]' );
		var scroller = row && row.querySelector( '.wp-block-spectra-pro-loop-builder-child-template' );
		if ( ! scroller ) {
			return;
		}
		var card = scroller.querySelector( '.spectra-block-post' );
		var step = card ? card.getBoundingClientRect().width + 17 : Math.max( 240, scroller.clientWidth * 0.8 );
		var direction = button.getAttribute( 'data-cc-home-scroll' ) === 'next' ? 1 : -1;
		scroller.scrollBy( { left: direction * step, behavior: 'smooth' } );
	} );
} )();
