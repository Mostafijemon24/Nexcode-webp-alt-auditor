/**
 * Clean WebP & Alt Auditor admin interactions.
 *
 * All state-changing requests send the nonce from cwaaData and expect the
 * standard WP AJAX success/error envelope.
 */
( function ( $ ) {
	'use strict';

	var D = window.cwaaData || {};
	var S = D.strings || {};

	/**
	 * Perform an AJAX POST to admin-ajax.php.
	 *
	 * @param {string} action Action slug (without wp_ajax_).
	 * @param {Object} data   Extra payload.
	 * @return {Promise}
	 */
	function post( action, data ) {
		return $.post(
			D.ajaxUrl,
			$.extend( { action: action, nonce: D.nonce }, data || {} )
		);
	}

	function setStatus( msg ) {
		$( '#cwaa-status-line' ).text( msg || '' );
	}

	function updateCounts( counts ) {
		if ( ! counts ) {
			return;
		}
		$( '.cwaa-queue-counts [data-count]' ).each( function () {
			var key = $( this ).data( 'count' );
			var val = counts[ key ] || 0;
			$( this ).find( 'strong' ).text( val );
		} );
	}

	/* ---- Converter screen ---- */

	$( '#cwaa-scan' ).on( 'click', function () {
		var $btn = $( this ).prop( 'disabled', true );
		setStatus( S.working || 'Working…' );

		function sweep( offset ) {
			post( 'cwaa_scan_existing', { offset: offset } )
				.done( function ( res ) {
					if ( ! res || ! res.success ) {
						setStatus( ( res && res.data && res.data.message ) || S.error );
						$btn.prop( 'disabled', false );
						return;
					}
					var d = res.data;
					setStatus( 'Scanned ' + d.nextOffset + ', queued ' + d.enqueued + '…' );
					if ( ! d.done ) {
						sweep( d.nextOffset );
					} else {
						setStatus( 'Scan complete. Processing will run in batches.' );
						$btn.prop( 'disabled', false );
						refreshCounts();
					}
				} )
				.fail( function () {
					setStatus( S.error );
					$btn.prop( 'disabled', false );
				} );
		}
		sweep( 0 );
	} );

	$( '#cwaa-run-batch' ).on( 'click', function () {
		var $btn = $( this ).prop( 'disabled', true );
		setStatus( S.working );
		post( 'cwaa_run_batch' )
			.done( function ( res ) {
				if ( res && res.success ) {
					setStatus( 'Processed ' + res.data.processed + ' (converted ' + res.data.converted + ', failed ' + res.data.failed + ').' );
					updateCounts( res.data.counts );
				} else {
					setStatus( S.error );
				}
			} )
			.always( function () {
				$btn.prop( 'disabled', false );
			} );
	} );

	$( '#cwaa-retry' ).on( 'click', function () {
		post( 'cwaa_retry_failed' ).done( function ( res ) {
			if ( res && res.success ) {
				setStatus( 'Requeued ' + res.data.requeued + ' failed item(s).' );
				updateCounts( res.data.counts );
			}
		} );
	} );

	$( '#cwaa-cancel' ).on( 'click', function () {
		post( 'cwaa_cancel_queue' ).done( function ( res ) {
			if ( res && res.success ) {
				setStatus( 'Cancelled ' + res.data.cancelled + ' pending job(s).' );
				updateCounts( res.data.counts );
			}
		} );
	} );

	function refreshCounts() {
		post( 'cwaa_queue_status' ).done( function ( res ) {
			if ( res && res.success ) {
				updateCounts( res.data.counts );
			}
		} );
	}

	/* ---- Inventory: convert / cleanup ---- */

	$( document ).on( 'click', '.cwaa-convert-one', function () {
		var $row = $( this ).closest( 'tr' );
		var id = $row.data( 'id' );
		var $btn = $( this ).prop( 'disabled', true ).text( S.working );
		post( 'cwaa_convert_one', { attachment_id: id } )
			.done( function ( res ) {
				if ( res && res.success ) {
					$row.find( '.cwaa-conv-cell' ).html( '<span class="cwaa-badge cwaa-badge-ok">Converted</span>' );
				} else {
					window.alert( ( res && res.data && res.data.message ) || S.error );
				}
			} )
			.always( function () {
				$btn.prop( 'disabled', false ).text( 'Convert' );
			} );
	} );

	$( document ).on( 'click', '.cwaa-cleanup', function () {
		if ( ! window.confirm( S.confirmCleanup ) ) {
			return;
		}
		var $row = $( this ).closest( 'tr' );
		var id = $row.data( 'id' );
		post( 'cwaa_cleanup', { attachment_id: id } ).done( function ( res ) {
			if ( res && res.success ) {
				$row.find( '.cwaa-conv-cell' ).html( '<span class="cwaa-badge cwaa-badge-neutral">Not processed</span>' );
			} else {
				window.alert( ( res && res.data && res.data.message ) || S.error );
			}
		} );
	} );

	/* ---- Auditor: alt editing ---- */

	$( document ).on( 'click', '.cwaa-save-alt', function () {
		var $row = $( this ).closest( 'tr' );
		var id = $row.data( 'id' );
		var alt = $row.find( '.cwaa-alt-input' ).val();
		var $btn = $( this ).prop( 'disabled', true ).text( S.working );
		post( 'cwaa_update_alt', { attachment_id: id, alt: alt } )
			.done( function ( res ) {
				$btn.text( res && res.success ? ( S.done || 'Done' ) : S.error );
			} )
			.always( function () {
				setTimeout( function () {
					$btn.prop( 'disabled', false ).text( 'Save' );
				}, 1200 );
			} );
	} );

	$( document ).on( 'click', '.cwaa-review', function () {
		var $row = $( this ).closest( 'tr' );
		var id = $row.data( 'id' );
		var state = $( this ).data( 'state' );
		post( 'cwaa_set_review', { attachment_id: id, state: state } ).done( function ( res ) {
			if ( res && res.success ) {
				$row.css( 'opacity', 'excluded' === state ? 0.55 : 1 );
			}
		} );
	} );

	/* Check-all */
	$( document ).on( 'change', '#cwaa-check-all', function () {
		$( '.cwaa-row-check' ).prop( 'checked', $( this ).prop( 'checked' ) );
	} );

	/* Bulk apply */
	$( '#cwaa-bulk-apply' ).on( 'click', function () {
		var ids = $( '.cwaa-row-check:checked' ).map( function () {
			return $( this ).val();
		} ).get();
		if ( ! ids.length ) {
			window.alert( 'Select at least one image.' );
			return;
		}
		if ( ! window.confirm( S.confirmBulk ) ) {
			return;
		}
		var alt = $( '#cwaa-bulk-alt' ).val();
		post( 'cwaa_bulk_alt', { ids: ids, alt: alt } ).done( function ( res ) {
			if ( res && res.success ) {
				window.location.reload();
			} else {
				window.alert( ( res && res.data && res.data.message ) || S.error );
			}
		} );
	} );

	/* Export CSV */
	$( '#cwaa-export' ).on( 'click', function () {
		post( 'cwaa_export_audit' ).done( function ( res ) {
			if ( res && res.success && res.data.csv ) {
				var blob = new Blob( [ res.data.csv ], { type: 'text/csv' } );
				var url = window.URL.createObjectURL( blob );
				var a = document.createElement( 'a' );
				a.href = url;
				a.download = 'cwaa-alt-audit.csv';
				document.body.appendChild( a );
				a.click();
				document.body.removeChild( a );
				window.URL.revokeObjectURL( url );
			}
		} );
	} );

	/* ---- Activity: clear log ---- */
	$( '#cwaa-clear-log' ).on( 'click', function () {
		if ( ! window.confirm( 'Clear all activity log entries?' ) ) {
			return;
		}
		post( 'cwaa_clear_log' ).done( function () {
			window.location.reload();
		} );
	} );

	/* ---- Settings: rollback delivery ---- */
	$( '#cwaa-rollback-delivery' ).on( 'click', function () {
		post( 'cwaa_disable_delivery' ).done( function ( res ) {
			if ( res && res.success ) {
				$( '#cwaa-delivery' ).val( 'off' );
				window.alert( res.data.message );
			}
		} );
	} );
} )( window.jQuery );
