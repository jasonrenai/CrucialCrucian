( function () {
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-cc-home-scroll]' );
		if ( ! button ) {
			return;
		}
		var row = button.closest( '[id^="cc-home-row-"], #cc-home-events, .cc-home-event-scroller' );
		var scroller = row && ( row.querySelector( '.cc-home-event-scroller__track' ) || row.querySelector( '.wp-block-spectra-pro-loop-builder-child-template' ) );
		if ( ! scroller ) {
			return;
		}
		var card = scroller.querySelector( '.cc-home-event-card, .spectra-block-post' );
		var gap = card && card.classList.contains( 'cc-home-event-card' ) ? 16 : 17;
		var step = card ? card.getBoundingClientRect().width + gap : Math.max( 240, scroller.clientWidth * 0.8 );
		var direction = button.getAttribute( 'data-cc-home-scroll' ) === 'next' ? 1 : -1;
		scroller.scrollBy( { left: direction * step, behavior: 'smooth' } );
	} );
} )();
