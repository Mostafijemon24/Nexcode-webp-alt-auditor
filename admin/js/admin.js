/**
 * Nexcode WebP & Alt Auditor admin interactions.
 *
 * All state-changing requests send the nonce from nxwaData and expect the
 * standard WP AJAX success/error envelope.
 */
( function ( $ ) {
	'use strict';

	var D = window.nxwaData || {};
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
		$( '#nxwa-status-line' ).text( msg || '' );
	}

	function updateCounts( counts ) {
		if ( ! counts ) {
			return;
		}
		$( '.nxwa-queue-counts [data-count]' ).each( function () {
			var key = $( this ).data( 'count' );
			var val = counts[ key ] || 0;
			$( this ).find( 'strong' ).text( val );
		} );
	}

	/* ---- Converter screen ---- */

	$( '#nxwa-scan' ).on( 'click', function () {
		var $btn = $( this ).prop( 'disabled', true );
		setStatus( S.working || 'Working…' );

		function sweep( offset ) {
			post( 'nxwa_scan_existing', { offset: offset } )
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

	$( '#nxwa-run-batch' ).on( 'click', function () {
		var $btn = $( this ).prop( 'disabled', true );
		setStatus( S.working );
		post( 'nxwa_run_batch' )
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

	$( '#nxwa-retry' ).on( 'click', function () {
		post( 'nxwa_retry_failed' ).done( function ( res ) {
			if ( res && res.success ) {
				setStatus( 'Requeued ' + res.data.requeued + ' failed item(s).' );
				updateCounts( res.data.counts );
			}
		} );
	} );

	$( '#nxwa-cancel' ).on( 'click', function () {
		post( 'nxwa_cancel_queue' ).done( function ( res ) {
			if ( res && res.success ) {
				setStatus( 'Cancelled ' + res.data.cancelled + ' pending job(s).' );
				updateCounts( res.data.counts );
			}
		} );
	} );

	function refreshCounts() {
		post( 'nxwa_queue_status' ).done( function ( res ) {
			if ( res && res.success ) {
				updateCounts( res.data.counts );
			}
		} );
	}

	/* ---- Inventory: convert / cleanup ---- */

	$( document ).on( 'click', '.nxwa-convert-one', function () {
		var $row = $( this ).closest( 'tr' );
		var id = $row.data( 'id' );
		var $btn = $( this ).prop( 'disabled', true ).text( S.working );
		post( 'nxwa_convert_one', { attachment_id: id } )
			.done( function ( res ) {
				if ( res && res.success ) {
					$row.find( '.nxwa-conv-cell' ).html( '<span class="nxwa-badge nxwa-badge-ok">Converted</span>' );
				} else {
					window.alert( ( res && res.data && res.data.message ) || S.error );
				}
			} )
			.always( function () {
				$btn.prop( 'disabled', false ).text( 'Convert' );
			} );
	} );

	$( document ).on( 'click', '.nxwa-cleanup', function () {
		if ( ! window.confirm( S.confirmCleanup ) ) {
			return;
		}
		var $row = $( this ).closest( 'tr' );
		var id = $row.data( 'id' );
		post( 'nxwa_cleanup', { attachment_id: id } ).done( function ( res ) {
			if ( res && res.success ) {
				$row.find( '.nxwa-conv-cell' ).html( '<span class="nxwa-badge nxwa-badge-neutral">Not processed</span>' );
			} else {
				window.alert( ( res && res.data && res.data.message ) || S.error );
			}
		} );
	} );

	/* ---- Auditor: alt editing ---- */

	$( document ).on( 'click', '.nxwa-save-alt', function () {
		var $row = $( this ).closest( 'tr' );
		var id = $row.data( 'id' );
		var alt = $row.find( '.nxwa-alt-input' ).val();
		var $btn = $( this ).prop( 'disabled', true ).text( S.working );
		post( 'nxwa_update_alt', { attachment_id: id, alt: alt } )
			.done( function ( res ) {
				$btn.text( res && res.success ? ( S.done || 'Done' ) : S.error );
			} )
			.always( function () {
				setTimeout( function () {
					$btn.prop( 'disabled', false ).text( 'Save' );
				}, 1200 );
			} );
	} );

	$( document ).on( 'click', '.nxwa-review', function () {
		var $row = $( this ).closest( 'tr' );
		var id = $row.data( 'id' );
		var state = $( this ).data( 'state' );
		post( 'nxwa_set_review', { attachment_id: id, state: state } ).done( function ( res ) {
			if ( res && res.success ) {
				$row.css( 'opacity', 'excluded' === state ? 0.55 : 1 );
			}
		} );
	} );

	/* Check-all */
	$( document ).on( 'change', '#nxwa-check-all', function () {
		$( '.nxwa-row-check' ).prop( 'checked', $( this ).prop( 'checked' ) );
	} );

	/* Bulk apply */
	$( '#nxwa-bulk-apply' ).on( 'click', function () {
		var ids = $( '.nxwa-row-check:checked' ).map( function () {
			return $( this ).val();
		} ).get();
		if ( ! ids.length ) {
			window.alert( 'Select at least one image.' );
			return;
		}
		if ( ! window.confirm( S.confirmBulk ) ) {
			return;
		}
		var alt = $( '#nxwa-bulk-alt' ).val();
		post( 'nxwa_bulk_alt', { ids: ids, alt: alt } ).done( function ( res ) {
			if ( res && res.success ) {
				window.location.reload();
			} else {
				window.alert( ( res && res.data && res.data.message ) || S.error );
			}
		} );
	} );

	/* Export CSV */
	$( '#nxwa-export' ).on( 'click', function () {
		post( 'nxwa_export_audit' ).done( function ( res ) {
			if ( res && res.success && res.data.csv ) {
				var blob = new Blob( [ res.data.csv ], { type: 'text/csv' } );
				var url = window.URL.createObjectURL( blob );
				var a = document.createElement( 'a' );
				a.href = url;
				a.download = 'nxwa-alt-audit.csv';
				document.body.appendChild( a );
				a.click();
				document.body.removeChild( a );
				window.URL.revokeObjectURL( url );
			}
		} );
	} );

	/* ---- Activity: clear log ---- */
	$( '#nxwa-clear-log' ).on( 'click', function () {
		if ( ! window.confirm( 'Clear all activity log entries?' ) ) {
			return;
		}
		post( 'nxwa_clear_log' ).done( function () {
			window.location.reload();
		} );
	} );

	/* ---- Settings: rollback delivery ---- */
	$( '#nxwa-rollback-delivery' ).on( 'click', function () {
		post( 'nxwa_disable_delivery' ).done( function ( res ) {
			if ( res && res.success ) {
				$( '#nxwa-delivery' ).val( 'off' );
				window.alert( res.data.message );
			}
		} );
	} );
} )( window.jQuery );
