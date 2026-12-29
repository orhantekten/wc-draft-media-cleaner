/**
 * WC Draft Media Cleaner — Vanilla ES6+ Admin Controller (v2.0.2)
 * Author: Orhan Tekten (https://orhantekten.com/)
 * Repository: https://github.com/orhantekten/wc-draft-media-cleaner
 */
( function () {
	'use strict';

	const cfg = window.wcdmcConfig || {};
	const i18n = cfg.i18n || {};

	const selectAll = document.getElementById( 'wcdmc-select-all' );
	const selectedCountEl = document.getElementById( 'wcdmc-selected-count' );
	const rescanBtn = document.getElementById( 'wcdmc-rescan' );
	const batchSelect = document.getElementById( 'wcdmc-batch-size' );
	const openConfirmBtn = document.getElementById( 'wcdmc-open-confirm' );
	const clearLogsBtn = document.getElementById( 'wcdmc-clear-logs' );
	const noticeEl = document.getElementById( 'wcdmc-notice' );

	// Modal elements.
	const modal = document.getElementById( 'wcdmc-modal' );
	const modalSummary = document.getElementById( 'wcdmc-modal-summary' );
	const backupCheckbox = document.getElementById( 'wcdmc-backup-checkbox' );
	const keywordInput = document.getElementById( 'wcdmc-keyword-input' );
	const confirmExecuteBtn = document.getElementById( 'wcdmc-confirm-execute' );
	const confirmExecuteLabel = document.getElementById( 'wcdmc-confirm-execute-label' );
	const modalCancelBtn = document.getElementById( 'wcdmc-modal-cancel' );
	const modalProgress = document.getElementById( 'wcdmc-modal-progress' );
	const modalError = document.getElementById( 'wcdmc-modal-error' );
	const btnSpinner = confirmExecuteBtn ? confirmExecuteBtn.querySelector( '.wcdmc-btn-spinner' ) : null;
	const defaultConfirmText = confirmExecuteLabel ? confirmExecuteLabel.textContent : 'Confirm Cleanup';
	let isProcessing = false;

	function showNotice( message, type ) {
		if ( ! noticeEl ) {
			return;
		}
		noticeEl.hidden = false;
		noticeEl.className = 'wcdmc-notice wcdmc-notice-' + ( type || 'info' );
		noticeEl.textContent = '';
		const p = document.createElement( 'p' );
		p.textContent = message;
		noticeEl.appendChild( p );
	}

	function getSelectedProductIds() {
		return Array.from( document.querySelectorAll( '.wcdmc-product-cb:checked' ) ).map(
			( cb ) => parseInt( cb.value, 10 )
		);
	}

	function updateSelectedCounter() {
		const all = document.querySelectorAll( '.wcdmc-product-cb' );
		const checked = document.querySelectorAll( '.wcdmc-product-cb:checked' );
		if ( selectedCountEl ) {
			selectedCountEl.textContent = checked.length + ' / ' + all.length;
		}
		if ( openConfirmBtn ) {
			openConfirmBtn.disabled = checked.length === 0;
		}
		if ( selectAll ) {
			selectAll.checked = all.length > 0 && checked.length === all.length;
		}
	}

	function keywordMatches( value ) {
		const normalized = ( value || '' ).trim().toLocaleUpperCase( 'tr-TR' );
		const expected = ( cfg.confirmKeyword || 'DELETE' ).toLocaleUpperCase( 'tr-TR' );
		return normalized === expected || normalized === 'SİL' || normalized === 'DELETE';
	}

	function syncConfirmButton() {
		if ( ! confirmExecuteBtn || ! backupCheckbox || ! keywordInput ) {
			return;
		}
		confirmExecuteBtn.disabled = ! ( backupCheckbox.checked && keywordMatches( keywordInput.value ) );
	}

	function setProcessingState( active ) {
		isProcessing = active;
		if ( modalProgress ) {
			modalProgress.hidden = ! active;
		}
		if ( btnSpinner ) {
			btnSpinner.hidden = ! active;
		}
		if ( confirmExecuteLabel ) {
			confirmExecuteLabel.textContent = active
				? ( i18n.processingBtn || 'Processing...' )
				: defaultConfirmText;
		}
		if ( modalCancelBtn ) {
			modalCancelBtn.disabled = active;
		}
		document.querySelectorAll( '#wcdmc-modal [data-close-modal], #wcdmc-modal input[name="wcdmc_mode"]' ).forEach( ( el ) => {
			if ( el.tagName === 'BUTTON' || el.tagName === 'INPUT' ) {
				el.disabled = active;
			}
		} );
		if ( backupCheckbox ) {
			backupCheckbox.disabled = active;
		}
		if ( keywordInput ) {
			keywordInput.disabled = active;
		}
		if ( confirmExecuteBtn ) {
			confirmExecuteBtn.disabled = active ? true : ! ( backupCheckbox && backupCheckbox.checked && keywordMatches( keywordInput ? keywordInput.value : '' ) );
		}
	}

	function showModalError( message ) {
		if ( ! modalError ) {
			return;
		}
		modalError.textContent = message;
		modalError.hidden = false;
	}

	function clearModalError() {
		if ( modalError ) {
			modalError.textContent = '';
			modalError.hidden = true;
		}
	}

	function closeModal() {
		if ( isProcessing ) {
			return;
		}
		if ( modal ) {
			modal.hidden = true;
		}
	}

	function openModal() {
		const selected = getSelectedProductIds();
		if ( ! selected.length ) {
			showNotice( i18n.noSelection || 'Please select at least one draft product.', 'error' );
			return;
		}

		const modeEl = document.querySelector( 'input[name="wcdmc_mode"]:checked' );
		const modeLabel = modeEl && modeEl.value === 'permanent' ? i18n.modePermanent : i18n.modeTrash;

		if ( modalSummary ) {
			modalSummary.textContent =
				selected.length +
				' draft product(s) selected · ' +
				( modeLabel || '' ) +
				'. Protected media will never be deleted.';
		}

		if ( backupCheckbox ) {
			backupCheckbox.checked = false;
		}
		if ( keywordInput ) {
			keywordInput.value = '';
		}
		clearModalError();
		setProcessingState( false );
		syncConfirmButton();

		if ( modal ) {
			modal.hidden = false;
		}
		if ( keywordInput ) {
			keywordInput.focus();
		}
	}

	async function postAjax( action, payload ) {
		const body = new URLSearchParams();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce || '' );

		Object.keys( payload || {} ).forEach( ( key ) => {
			const val = payload[ key ];
			if ( Array.isArray( val ) ) {
				val.forEach( ( item ) => body.append( key + '[]', String( item ) ) );
			} else {
				body.append( key, String( val ) );
			}
		} );

		const response = await fetch( cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString(),
		} );

		return response.json();
	}

	if ( selectAll ) {
		selectAll.addEventListener( 'change', () => {
			document.querySelectorAll( '.wcdmc-product-cb' ).forEach( ( cb ) => {
				cb.checked = selectAll.checked;
			} );
			updateSelectedCounter();
		} );
	}

	document.addEventListener( 'change', ( event ) => {
		if ( event.target && event.target.classList && event.target.classList.contains( 'wcdmc-product-cb' ) ) {
			updateSelectedCounter();
		}
		if ( event.target && event.target.name === 'wcdmc_mode' ) {
			const selected = getSelectedProductIds();
			const modeLabel = event.target.value === 'permanent' ? i18n.modePermanent : i18n.modeTrash;
			if ( modalSummary ) {
				modalSummary.textContent =
					selected.length +
					' draft product(s) selected · ' +
					( modeLabel || '' ) +
					'. Protected media will never be deleted.';
			}
		}
	} );

	// Filter buttons for Media Usage Audit table.
	document.querySelectorAll( '.wcdmc-filter-btn' ).forEach( ( btn ) => {
		btn.addEventListener( 'click', () => {
			const filter = btn.getAttribute( 'data-filter' );
			document.querySelectorAll( '.wcdmc-filter-btn' ).forEach( ( b ) => b.classList.remove( 'is-active' ) );
			btn.classList.add( 'is-active' );

			document.querySelectorAll( '#wcdmc-media-body tr' ).forEach( ( row ) => {
				const status = row.getAttribute( 'data-status' );
				row.hidden = filter !== 'all' && status !== filter;
			} );
		} );
	} );

	if ( rescanBtn ) {
		rescanBtn.addEventListener( 'click', async () => {
			rescanBtn.disabled = true;
			showNotice( i18n.scanning || 'Running read-only scan...', 'info' );
			try {
				const res = await postAjax( 'wcdmc_scan', {
					batch_size: batchSelect ? parseInt( batchSelect.value, 10 ) : 10,
				} );
				if ( res && res.success ) {
					window.location.reload();
				} else {
					showNotice( ( res && res.data && res.data.message ) || i18n.errorGeneric, 'error' );
				}
			} catch ( err ) {
				showNotice( i18n.errorGeneric || 'Error', 'error' );
			} finally {
				rescanBtn.disabled = false;
			}
		} );
	}

	if ( openConfirmBtn ) {
		openConfirmBtn.addEventListener( 'click', openModal );
	}

	document.querySelectorAll( '[data-close-modal]' ).forEach( ( el ) => {
		el.addEventListener( 'click', closeModal );
	} );

	if ( backupCheckbox ) {
		backupCheckbox.addEventListener( 'change', syncConfirmButton );
	}
	if ( keywordInput ) {
		keywordInput.addEventListener( 'input', syncConfirmButton );
	}

	if ( confirmExecuteBtn ) {
		confirmExecuteBtn.addEventListener( 'click', async () => {
			if ( isProcessing ) {
				return;
			}
			const selected = getSelectedProductIds();
			const modeEl = document.querySelector( 'input[name="wcdmc_mode"]:checked' );
			const mode = modeEl ? modeEl.value : 'trash';

			clearModalError();
			setProcessingState( true );
			showNotice( i18n.deleting || 'Please wait, cleanup is in progress...', 'info' );

			try {
				const res = await postAjax( 'wcdmc_execute_cleanup', {
					product_ids: selected,
					mode: mode,
					backup_confirmed: backupCheckbox && backupCheckbox.checked ? '1' : '0',
					confirm_keyword: keywordInput ? keywordInput.value : '',
				} );

				if ( res && res.success && res.data && res.data.result ) {
					const counts = res.data.result.counts || {};
					setProcessingState( false );
					closeModal();
					showNotice(
						String( counts.products || 0 ) +
							' product(s) processed · ' +
							String( counts.images || 0 ) +
							' unused image(s) deleted · ' +
							String( counts.protected || 0 ) +
							' protected image(s) skipped.',
						'success'
					);
					setTimeout( () => window.location.reload(), 900 );
				} else {
					const message = ( res && res.data && res.data.message ) || i18n.errorGeneric || 'Error';
					setProcessingState( false );
					showModalError( message );
					showNotice( message, 'error' );
				}
			} catch ( err ) {
				const message = i18n.errorGeneric || 'Error';
				setProcessingState( false );
				showModalError( message );
				showNotice( message, 'error' );
			}
		} );
	}

	if ( clearLogsBtn ) {
		clearLogsBtn.addEventListener( 'click', async () => {
			if ( ! window.confirm( i18n.clearLogsConfirm || 'Clear log?' ) ) {
				return;
			}
			const res = await postAjax( 'wcdmc_clear_logs', {} );
			if ( res && res.success ) {
				window.location.reload();
			}
		} );
	}

	document.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Escape' && modal && ! modal.hidden ) {
			closeModal();
		}
	} );
} )();
