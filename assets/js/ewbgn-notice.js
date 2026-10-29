/* Opens the harmonised legal guarantee notice in a dialog on the first click. */
( function () {
	var dialog = document.getElementById( 'ewbgn-dialog' );
	if ( ! dialog || typeof dialog.showModal !== 'function' ) {
		return; // Links keep working: they open the image.
	}
	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest ? event.target.closest( '.ewbgn-notice-open' ) : null;
		if ( link ) {
			event.preventDefault();
			dialog.showModal();
			return;
		}
		if ( event.target === dialog || ( event.target.classList && event.target.classList.contains( 'ewbgn-dialog-close' ) ) ) {
			dialog.close();
		}
	} );
} )();
