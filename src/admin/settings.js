/* global fiaiSettings, jQuery */
( function ( $ ) {
	'use strict';

	$( function () {
		var $btn    = $( '#fiai-test-connection' );
		var $result = $( '#fiai-test-result' );

		$btn.on( 'click', function () {
			$btn.prop( 'disabled', true );
			$result.text( fiaiSettings.i18n.testing ).css( 'color', '' );

			$.post(
				fiaiSettings.ajaxUrl,
				{
					action: 'fiai_test_connection',
					nonce:  fiaiSettings.nonce,
				},
				function ( response ) {
					if ( response.success ) {
						$result.text( response.data.message ).css( 'color', 'green' );
					} else {
						var msg = ( response.data && response.data.message )
							? response.data.message
							: fiaiSettings.i18n.error;
						$result.text( msg ).css( 'color', 'red' );
					}
				}
			).fail( function () {
				$result.text( fiaiSettings.i18n.error ).css( 'color', 'red' );
			} ).always( function () {
				$btn.prop( 'disabled', false );
			} );
		} );
	} );
}( jQuery ) );
