/* In-document navigation; settings and recovery retain their WordPress forms. */
( function () {
	'use strict';
	const root = document.getElementById( 'peab-admin-tabs' );
	if ( ! root ) {
		return;
	}
	const navigation = root.querySelector( '.nav-tab-wrapper' );
	const tabs = Array.from( navigation.querySelectorAll( 'a' ) );
	const panels = tabs.map( ( tab ) => document.getElementById( tab.hash.slice( 1 ) ) );
	if ( ! tabs.length || panels.some( ( panel ) => ! panel || ! root.contains( panel ) ) ) {
		return;
	}

	function activate( index, focus, updateHistory ) {
		tabs.forEach( ( tab, position ) => {
			const selected = position === index;
			tab.classList.toggle( 'nav-tab-active', selected );
			tab.setAttribute( 'aria-selected', String( selected ) );
			tab.tabIndex = selected ? 0 : -1;
			panels[ position ].hidden = ! selected;
		} );
		if ( updateHistory && window.location.hash !== tabs[ index ].hash ) {
			window.history.pushState( null, '', tabs[ index ].hash );
		}
		if ( focus ) {
			tabs[ index ].focus();
		}
	}

	function restore() {
		const index = tabs.findIndex( ( tab ) => tab.hash === window.location.hash );
		activate( index < 0 ? 0 : index, false, false );
	}

	navigation.setAttribute( 'role', 'tablist' );
	tabs.forEach( ( tab, index ) => {
		const panel = panels[ index ];
		tab.setAttribute( 'role', 'tab' );
		tab.setAttribute( 'aria-controls', panel.id );
		panel.setAttribute( 'role', 'tabpanel' );
		panel.tabIndex = 0;
		// Core options.php uses this field for its post-save redirect.
		const referer = panel.querySelector( 'form[action="options.php"] input[name="_wp_http_referer"]' );
		if ( referer ) {
			const returnUrl = new URL( window.location.href );
			returnUrl.search = '';
			returnUrl.searchParams.set( 'page', 'polylang-elementor-archive-bridge' );
			returnUrl.hash = tab.hash;
			referer.value = returnUrl.pathname + returnUrl.search + returnUrl.hash;
		}
		tab.addEventListener( 'click', ( event ) => {
			if ( event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0 ) {
				return;
			}
			event.preventDefault();
			activate( index, true, true );
		} );
		tab.addEventListener( 'keydown', ( event ) => {
			let next;
			switch ( event.key ) {
				case 'ArrowRight': next = ( index + 1 ) % tabs.length; break;
				case 'ArrowLeft': next = ( index + tabs.length - 1 ) % tabs.length; break;
				case 'Home': next = 0; break;
				case 'End': next = tabs.length - 1; break;
				case ' ': next = index; break;
				default: return;
			}
			event.preventDefault();
			activate( next, true, true );
		} );
	} );
	window.addEventListener( 'popstate', restore );
	window.addEventListener( 'hashchange', restore );
	restore();
}() );
