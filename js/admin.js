/**
 * WooCommerce → HomeVisioner: asks before a form marked
 * `data-homevisioner-confirm` (Disconnect) is sent, with the attribute's text.
 *
 * @package HomeVisioner
 */
( function () {
	'use strict';

	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;
		if ( ! form || ! form.getAttribute ) {
			return;
		}
		var question = form.getAttribute( 'data-homevisioner-confirm' );
		if ( question && ! window.confirm( question ) ) {
			event.preventDefault();
		}
	} );
}() );
