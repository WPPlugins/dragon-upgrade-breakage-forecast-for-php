/**
 * Dragon Upgrade Breakage Forecast for PHP - scan loop.
 *
 * Markup hooks the screen view provides:
 *   #dpcc-start          Start button.
 *   #dpcc-target         select with the target PHP version.
 *   #dpcc-progress       progress container, hidden by default.
 *   #dpcc-progress-bar   inner bar inside a .dpcc-bar track, width set in percent.
 *   #dpcc-progress-text  progress sentence (sent ready-made by the server).
 *   #dpcc-pause, #dpcc-resume, #dpcc-cancel   control buttons.
 *   #dpcc-message        status line.
 *   .dpcc-more           "show more" buttons with data-package and data-page
 *                        (the next page to fetch).
 *   tbody[data-findings-for="<package key>"]   rows are appended here with the
 *                        columns file, line, rule title and detail.
 *   .dragon-finding[data-group="<group key>"]   explanation blocks above the
 *                        package's findings table; a page that brings a new
 *                        group adds its block there.
 *
 * Every visible string comes from dragonPhpCompat.strings.
 */
( function () {
	'use strict';

	var cfg = window.dragonPhpCompat;
	if ( ! cfg || ! window.fetch ) {
		return;
	}

	var strings = cfg.strings || {};
	var running = false;
	var generation = 0;
	var cancelTimer = null;
	var cancelLabel = '';
	var ended = false;
	var heldUntil = 0;

	function el( id ) {
		return document.getElementById( id );
	}

	function setHidden( node, hidden ) {
		if ( node ) {
			node.hidden = hidden;
		}
	}

	function setMessage( text ) {
		var node = el( 'dpcc-message' );
		if ( node ) {
			node.textContent = text || '';
			node.hidden = ! text;
		}
	}

	/**
	 * Shows a message the next few ticks of the loop do not clear.
	 */
	function holdMessage( text ) {
		heldUntil = Date.now() + 5000;
		setMessage( text );
	}

	/**
	 * Clears the status line once a held message has been shown long enough.
	 */
	function clearMessage() {
		if ( Date.now() >= heldUntil ) {
			setMessage( '' );
		}
	}

	/**
	 * Fills the %s in a localized string. A function replacer keeps $& and
	 * $1 in the text or the value as written.
	 */
	function format( text, value ) {
		return String( text || '' ).replace( '%s', function () {
			return String( value );
		} );
	}

	function post( fields ) {
		var body = new FormData();
		var key;
		body.append( 'nonce', cfg.nonce );
		for ( key in fields ) {
			if ( Object.prototype.hasOwnProperty.call( fields, key ) ) {
				body.append( key, fields[ key ] );
			}
		}
		return window.fetch( cfg.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } ).then( function ( response ) {
			var error;
			// A failed nonce or capability check: retrying will not help.
			if ( 403 === response.status ) {
				error = new Error( 'forbidden' );
				error.forbidden = true;
				throw error;
			}
			return response.json();
		} );
	}

	function isForbidden( error ) {
		return !! ( error && error.forbidden );
	}

	function request( action, fields ) {
		var data = fields || {};
		data.action = 'dragonphpcompatibilitychecker_' + action;
		return post( data );
	}

	function wait( ms ) {
		return new Promise( function ( resolve ) {
			window.setTimeout( resolve, ms );
		} );
	}

	function controls() {
		return [ el( 'dpcc-start' ), el( 'dpcc-pause' ), el( 'dpcc-resume' ), el( 'dpcc-cancel' ) ];
	}

	function setBusy( busy ) {
		var list = controls();
		var i;
		for ( i = 0; i < list.length; i++ ) {
			if ( list[ i ] ) {
				list[ i ].disabled = busy;
			}
		}
	}

	/**
	 * Shows the progress sentence (the package, its own files done and its
	 * place in the scan) and the bar, which the server sizes in percent over
	 * the whole scan.
	 */
	function showProgress( data ) {
		var progress = data.progress || {};
		var bar = el( 'dpcc-progress-bar' );
		var text = el( 'dpcc-progress-text' );
		var percent = Number( progress.percent );
		var shown = progress.text || ( progress.current_package ? format( strings.reading, progress.current_package ) : '' );

		setHidden( el( 'dpcc-progress' ), false );
		if ( text ) {
			text.textContent = shown;
		}
		if ( bar ) {
			if ( isFinite( percent ) && undefined !== progress.percent ) {
				bar.classList.remove( 'dpcc-indeterminate' );
				bar.style.width = Math.max( 0, Math.min( 100, percent ) ) + '%';
			} else {
				bar.classList.add( 'dpcc-indeterminate' );
				bar.style.width = '';
			}
		}
	}

	function showRunning() {
		setHidden( el( 'dpcc-pause' ), false );
		setHidden( el( 'dpcc-resume' ), true );
		setHidden( el( 'dpcc-cancel' ), false );
		setHidden( el( 'dpcc-start' ), true );
	}

	function showPaused( message ) {
		running = false;
		setHidden( el( 'dpcc-progress' ), false );
		setHidden( el( 'dpcc-pause' ), true );
		setHidden( el( 'dpcc-resume' ), false );
		setHidden( el( 'dpcc-cancel' ), false );
		setHidden( el( 'dpcc-start' ), true );
		setMessage( message );
	}

	function finish() {
		ended = true;
		running = false;
		window.location.reload();
	}

	function failureText( response ) {
		if ( response && response.data && response.data.message ) {
			return String( response.data.message );
		}
		return '';
	}

	/**
	 * Applies a status payload. Returns true while the loop should go on.
	 */
	function apply( data ) {
		if ( ! data || ! data.status ) {
			return false;
		}
		if ( 'done' === data.status || 'failed' === data.status || 'cancelled' === data.status ) {
			finish();
			return false;
		}
		if ( 'paused' === data.status ) {
			showProgress( data );
			showPaused( strings.paused );
			return false;
		}
		if ( 'running' === data.status ) {
			running = true;
			showRunning();
			showProgress( data );
			if ( data.error ) {
				// The server could not save its state: ticking again would redo the same files.
				showPaused( data.error );
				return false;
			}
			clearMessage();
			return true;
		}
		running = false;
		return false;
	}

	function lost() {
		showPaused( strings.lost );
	}

	/**
	 * A scan WP-CLI is ticking: the screen shows its progress and offers
	 * Cancel. Leaving the page does not stop it, so no leave warning. If
	 * WP-CLI stops, the server hands the scan to the screen's ticks.
	 */
	function watchCli( data ) {
		running = false;
		showProgress( data );
		setHidden( el( 'dpcc-pause' ), true );
		setHidden( el( 'dpcc-resume' ), true );
		setHidden( el( 'dpcc-cancel' ), false );
		setHidden( el( 'dpcc-start' ), true );
		if ( Date.now() >= heldUntil ) {
			setMessage( strings.cliRunning );
		}
	}

	function loop() {
		var mine = ++generation;
		var failures = 0;

		running = true;
		showRunning();

		function step() {
			if ( mine !== generation || ended ) {
				return;
			}
			request( 'tick' ).then( function ( response ) {
				if ( mine !== generation ) {
					return;
				}
				if ( ! response || ! response.success ) {
					throw new Error( 'tick' );
				}
				failures = 0;
				var data = response.data;
				if ( data.cli && 'running' === data.status ) {
					watchCli( data );
					return wait( 3000 ).then( step );
				}
				if ( data.busy ) {
					showProgress( data );
					if ( Date.now() >= heldUntil ) {
						setMessage( strings.busy );
					}
					return wait( 2000 ).then( step );
				}
				clearMessage();
				if ( apply( data ) ) {
					return step();
				}
			} ).catch( function ( error ) {
				if ( mine !== generation ) {
					return;
				}
				if ( isForbidden( error ) ) {
					showPaused( strings.forbidden );
					return;
				}
				if ( failures >= 3 ) {
					lost();
					return;
				}
				var delay = 1000 * Math.pow( 2, failures );
				failures++;
				return wait( delay ).then( step );
			} );
		}

		step();
	}

	function stopLoop() {
		generation++;
		running = false;
	}

	/**
	 * Sends a control request. On failure onFail gets the message to show
	 * and the error code; without onFail the message goes to the status line.
	 */
	function control( action, fields, onData, onFail ) {
		var fail = onFail || setMessage;
		setBusy( true );
		return request( action, fields ).then( function ( response ) {
			setBusy( false );
			if ( ! response || ! response.success ) {
				fail( failureText( response ) || strings.lost, response && response.data && response.data.code ? String( response.data.code ) : '' );
				return;
			}
			onData( response.data );
		} ).catch( function ( error ) {
			setBusy( false );
			fail( isForbidden( error ) ? strings.forbidden : strings.lost );
		} );
	}

	/**
	 * A failed Pause, Resume or Cancel leaves the loop stopped: show Resume
	 * with the reason, as lost() does.
	 */
	function stopped( message ) {
		showPaused( message || strings.lost );
	}

	/**
	 * A Pause or Cancel that found a step in progress, or a Pause refused for
	 * a WP-CLI scan, changed nothing: the scan still runs, so the loop goes on.
	 * Any other failure leaves the loop stopped.
	 */
	function busyOrStopped( message, code ) {
		if ( 'busy' === code || 'cli' === code ) {
			loop();
			holdMessage( 'busy' === code ? strings.controlBusy : message );
			return;
		}
		stopped( message );
	}

	function onStart() {
		var target = el( 'dpcc-target' );
		stopLoop();
		setMessage( '' );
		control( 'start', { target: target ? target.value : '' }, function ( data ) {
			if ( apply( data ) ) {
				loop();
			}
		} );
	}

	function onPause() {
		stopLoop();
		control( 'pause', {}, function ( data ) {
			if ( 'running' === data.status ) {
				showPaused( strings.paused );
				return;
			}
			if ( ! apply( data ) ) {
				return;
			}
			showPaused( strings.paused );
		}, busyOrStopped );
	}

	function onResume() {
		stopLoop();
		control( 'resume', {}, function ( data ) {
			if ( 'running' === data.status ) {
				setMessage( '' );
				loop();
				return;
			}
			apply( data );
		}, stopped );
	}

	function resetCancel() {
		var button = el( 'dpcc-cancel' );
		if ( cancelTimer ) {
			window.clearTimeout( cancelTimer );
			cancelTimer = null;
		}
		if ( button && cancelLabel ) {
			button.textContent = cancelLabel;
		}
		if ( button ) {
			button.removeAttribute( 'data-armed' );
		}
	}

	function onCancel() {
		var button = el( 'dpcc-cancel' );
		if ( ! button ) {
			return;
		}
		if ( ! button.getAttribute( 'data-armed' ) ) {
			cancelLabel = button.textContent;
			button.setAttribute( 'data-armed', '1' );
			button.textContent = strings.cancelAgain || cancelLabel;
			cancelTimer = window.setTimeout( resetCancel, 5000 );
			return;
		}
		resetCancel();
		stopLoop();
		control( 'cancel', {}, function ( data ) {
			if ( ! apply( data ) ) {
				setMessage( strings.cancelled );
			}
		}, busyOrStopped );
	}

	function cell( row, text ) {
		var td = document.createElement( 'td' );
		td.textContent = text;
		row.appendChild( td );
	}

	function paragraph( parent, text, asCode ) {
		var p = document.createElement( 'p' );
		var code;
		if ( asCode ) {
			code = document.createElement( 'code' );
			code.textContent = text;
			p.appendChild( code );
		} else {
			p.textContent = text;
		}
		parent.appendChild( p );
		return p;
	}

	/**
	 * The explanation block for a group, built the way the screen renders it.
	 */
	function explanation( group ) {
		var block = document.createElement( 'div' );
		var title = document.createElement( 'strong' );
		var detail;
		var link;

		block.className = 'dragon-finding ' + ( 'break' === group.severity ? 'dragon-finding--critical' : 'dragon-finding--warning' );
		block.setAttribute( 'data-group', String( group.key ) );
		title.textContent = String( group.title || '' );
		block.appendChild( title );
		if ( group.detail ) {
			block.appendChild( document.createTextNode( ' ' ) );
			detail = document.createElement( 'code' );
			detail.textContent = String( group.detail );
			block.appendChild( detail );
		}
		if ( group.message ) {
			paragraph( block, String( group.message ), true );
		}
		if ( group.explanation ) {
			paragraph( block, String( group.explanation ), false );
		}
		if ( group.fix ) {
			paragraph( block, format( strings.fix || '%s', group.fix ), false );
		}
		if ( group.url && /^https?:\/\//i.test( String( group.url ) ) ) {
			link = document.createElement( 'a' );
			link.href = String( group.url );
			link.target = '_blank';
			link.rel = 'noopener';
			link.textContent = strings.manual || String( group.url );
			paragraph( block, '', false ).appendChild( link );
		}
		return block;
	}

	/**
	 * Adds the explanation block for a group the package shows no block for yet,
	 * above the findings table with the others.
	 */
	function ensureExplanation( table, group ) {
		var container = table.parentNode;
		var blocks;
		var i;

		if ( ! container || ! group || undefined === group.key || null === group.key ) {
			return;
		}
		blocks = container.querySelectorAll( '[data-group]' );
		for ( i = 0; i < blocks.length; i++ ) {
			if ( blocks[ i ].getAttribute( 'data-group' ) === String( group.key ) ) {
				return;
			}
		}
		container.insertBefore( explanation( group ), table );
	}

	function appendFindings( body, rules ) {
		var table = body.parentNode;
		var i;
		var j;
		var group;
		var finding;
		var row;

		for ( i = 0; i < rules.length; i++ ) {
			group = rules[ i ];
			if ( table ) {
				ensureExplanation( table, group );
			}
			for ( j = 0; j < ( group.findings || [] ).length; j++ ) {
				finding = group.findings[ j ];
				row = document.createElement( 'tr' );
				cell( row, String( finding.file ) );
				cell( row, String( finding.line ) );
				cell( row, String( group.title ) );
				cell( row, String( finding.detail ) );
				body.appendChild( row );
			}
		}
	}

	function onMore( button ) {
		var key = button.getAttribute( 'data-package' ) || '';
		var page = parseInt( button.getAttribute( 'data-page' ), 10 ) || 1;
		var body = null;
		var bodies = document.querySelectorAll( 'tbody[data-findings-for]' );
		var i;

		for ( i = 0; i < bodies.length; i++ ) {
			if ( bodies[ i ].getAttribute( 'data-findings-for' ) === key ) {
				body = bodies[ i ];
				break;
			}
		}
		if ( ! body ) {
			return;
		}

		button.disabled = true;
		request( 'findings', { package: key, page: String( page ) } ).then( function ( response ) {
			if ( ! response || ! response.success ) {
				throw new Error( 'findings' );
			}
			appendFindings( body, response.data.rules || [] );
			if ( response.data.has_more ) {
				button.setAttribute( 'data-page', String( page + 1 ) );
				button.disabled = false;
			} else {
				button.hidden = true;
			}
		} ).catch( function ( error ) {
			button.disabled = false;
			setMessage( isForbidden( error ) ? strings.forbidden : strings.lost );
		} );
	}

	function on( id, handler ) {
		var node = el( id );
		if ( node ) {
			node.addEventListener( 'click', handler );
		}
	}

	on( 'dpcc-start', onStart );
	on( 'dpcc-pause', onPause );
	on( 'dpcc-resume', onResume );
	on( 'dpcc-cancel', onCancel );

	document.addEventListener( 'click', function ( event ) {
		var node = event.target;
		while ( node && node !== document ) {
			if ( node.classList && node.classList.contains( 'dpcc-more' ) ) {
				event.preventDefault();
				onMore( node );
				return;
			}
			node = node.parentNode;
		}
	} );

	window.addEventListener( 'beforeunload', function ( event ) {
		if ( running && ! ended ) {
			event.preventDefault();
			event.returnValue = strings.leave || '';
			return strings.leave || '';
		}
	} );

	var initial = cfg.state || {};
	if ( 'running' === initial.status ) {
		showProgress( initial );
		loop();
	} else if ( 'paused' === initial.status ) {
		showProgress( initial );
		showPaused( strings.paused );
	}
}() );
