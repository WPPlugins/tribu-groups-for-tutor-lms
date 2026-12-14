/* Tribu – quick filter for course lists, member tables and reports. */
( function () {
	'use strict';
	function norm( s ) {
		return ( s || '' ).toString().toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' );
	}
	document.addEventListener( 'input', function ( e ) {
		var input = e.target;
		if ( ! input.classList || ! input.classList.contains( 'tribu-filter' ) ) {
			return;
		}
		var target = document.getElementById( input.getAttribute( 'data-target' ) );
		if ( ! target ) {
			return;
		}
		var q = norm( input.value.trim() );
		var items = 'TABLE' === target.tagName ? target.querySelectorAll( 'tbody tr' ) : target.children;
		Array.prototype.forEach.call( items, function ( el ) {
			el.style.display = ! q || norm( el.textContent ).indexOf( q ) !== -1 ? '' : 'none';
		} );
	} );
} )();
