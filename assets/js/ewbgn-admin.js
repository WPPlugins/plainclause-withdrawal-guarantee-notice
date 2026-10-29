/* Media picker for the harmonised notice image (WooCommerce > Settings > EU Withdrawal & Guarantee). */
( function ( $ ) {
	var frame;
	$( document ).on( 'click', '#ewbgn_notice_select', function ( event ) {
		event.preventDefault();
		if ( ! frame ) {
			frame = wp.media( {
				title: window.ewbgnAdmin.title,
				button: { text: window.ewbgnAdmin.button },
				library: { type: 'image' },
				multiple: false
			} );
			frame.on( 'select', function () {
				var image = frame.state().get( 'selection' ).first().toJSON();
				var src = image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url;
				$( '#ewbgn_notice_image_id' ).val( image.id );
				$( '#ewbgn_notice_preview' ).attr( 'src', src ).show();
				$( '#ewbgn_notice_remove' ).show();
			} );
		}
		frame.open();
	} );
	$( document ).on( 'click', '#ewbgn_notice_remove', function ( event ) {
		event.preventDefault();
		$( '#ewbgn_notice_image_id' ).val( '0' );
		$( '#ewbgn_notice_preview' ).attr( 'src', '' ).hide();
		$( this ).hide();
	} );
} )( jQuery );
