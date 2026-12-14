/* Harbor directory: client-side search and the "random site" button. No data leaves the page. */
( function () {
	var root = document.querySelector( '[data-hb-directory]' );
	if ( root ) {
		var input = root.querySelector( '[data-hb-search]' );
		var count = root.querySelector( '[data-hb-count]' );
		var empty = root.querySelector( '[data-hb-empty]' );
		var cards = Array.prototype.slice.call( root.querySelectorAll( '.hb-site' ) );

		input.addEventListener( 'input', function () {
			var q = input.value.trim().toLowerCase();
			var shown = 0;
			cards.forEach( function ( card ) {
				var match = ! q || card.getAttribute( 'data-hb-text' ).indexOf( q ) !== -1;
				card.style.display = match ? '' : 'none';
				if ( match ) {
					shown++;
				}
			} );
			count.textContent = shown + ( shown === 1 ? ' site' : ' sites' );
			empty.style.display = shown ? 'none' : 'block';
		} );
	}

	document.querySelectorAll( '.hb-random a' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function ( e ) {
			var links = document.querySelectorAll( '.hb-site' );
			if ( ! links.length ) {
				return;
			}
			e.preventDefault();
			window.location.href = links[ Math.floor( Math.random() * links.length ) ].href;
		} );
	} );
} )();
