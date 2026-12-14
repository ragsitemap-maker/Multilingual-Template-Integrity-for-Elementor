'use strict';
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const vm = require( 'node:vm' );
const source = fs.readFileSync( 'polylang-elementor-archive-bridge/assets/js/admin-tabs.js', 'utf8' );

function fixture( hash = '', missingPanel = false ) {
	const ids = [ 'multilingual-integrity', 'template-protection', 'taxonomy-recovery' ];
	let activeElement;
	function element( id ) {
		const attributes = {};
		const listeners = {};
		const classes = new Set();
		return {
			id, attributes, listeners, hidden: false, tabIndex: 0,
			classList: { toggle: ( name, on ) => on ? classes.add( name ) : classes.delete( name ) },
			setAttribute: ( name, value ) => { attributes[ name ] = value; },
			addEventListener: ( name, callback ) => { listeners[ name ] = callback; },
			focus() { activeElement = this; },
		};
	}
	const tabs = ids.map( ( id ) => Object.assign( element( 'tab-' + id ), { hash: '#' + id } ) );
	const panels = ids.map( ( id, i ) => {
		const panel = element( id );
		panel.referer = i < 2 ? { value: '' } : null;
		panel.input = { checked: true };
		panel.querySelector = () => panel.referer;
		return panel;
	} );
	const navigation = element( 'navigation' );
	navigation.querySelectorAll = () => tabs;
	const root = { querySelector: () => navigation, contains: ( panel ) => panels.includes( panel ) };
	const location = new URL( 'https://example.test/wp-admin/options-general.php?page=polylang-elementor-archive-bridge&settings-updated=true&peab_rebuild=restored' + hash );
	const events = {};
	const history = [];
	const window = {
		location,
		history: { pushState( state, title, url ) { location.hash = url; history.push( url ); } },
		addEventListener: ( name, callback ) => { events[ name ] = callback; },
	};
	vm.runInNewContext( source, {
		document: { getElementById: ( id ) => id === 'peab-admin-tabs' ? root : missingPanel ? null : panels.find( ( panel ) => panel.id === id ) },
		window, URL,
		fetch() { throw new Error( 'Tab switching must not fetch' ); },
	} );
	function fire( index, type, extra = {} ) {
		const event = { button: 0, prevented: false, preventDefault() { this.prevented = true; }, ...extra };
		tabs[ index ].listeners[ type ]( event );
		return event;
	}
	function selected( index ) {
		assert.deepEqual( panels.map( ( panel ) => panel.hidden ), ids.map( ( id, i ) => i !== index ) );
		assert.deepEqual( tabs.map( ( tab ) => tab.attributes[ 'aria-selected' ] ), ids.map( ( id, i ) => String( i === index ) ) );
		assert.deepEqual( tabs.map( ( tab ) => tab.tabIndex ), ids.map( ( id, i ) => i === index ? 0 : -1 ) );
	}
	return { tabs, panels, navigation, location, history, events, fire, selected, active: () => activeElement };
}

const f = fixture();
f.selected( 0 );
assert.equal( f.navigation.attributes.role, 'tablist' );
f.panels[ 0 ].input.checked = false;
const originalInput = f.panels[ 0 ].input;
for ( let i = 0; i < 5; i++ ) {
	assert.equal( f.fire( 1, 'click' ).prevented, true );
	f.selected( 1 );
	f.fire( 2, 'click' );
	f.selected( 2 );
	f.fire( 0, 'click' );
	f.selected( 0 );
}
assert.equal( f.panels[ 0 ].input, originalInput );
assert.equal( originalInput.checked, false );
assert.equal( f.active(), f.tabs[ 0 ] );
assert.equal( f.fire( 0, 'keydown', { key: 'ArrowLeft' } ).prevented, true );
f.selected( 2 );
f.fire( 2, 'keydown', { key: 'ArrowRight' } );
f.selected( 0 );
f.fire( 0, 'keydown', { key: 'End' } );
f.selected( 2 );
f.fire( 2, 'keydown', { key: 'Home' } );
f.selected( 0 );
assert.equal( f.fire( 0, 'keydown', { key: 'Tab' } ).prevented, false );
assert.equal( f.fire( 1, 'click', { ctrlKey: true } ).prevented, false );
f.selected( 0 );
f.location.hash = '#template-protection';
f.events.popstate();
f.selected( 1 );
f.location.hash = '#taxonomy-recovery';
f.events.hashchange();
f.selected( 2 );
for ( const hash of [ '#unknown', '#%E0%A4%A', '#<script>', '' ] ) {
	f.location.hash = hash;
	f.events.hashchange();
	f.selected( 0 );
}
for ( const [ i, id ] of [ 'multilingual-integrity', 'template-protection', 'taxonomy-recovery' ].entries() ) {
	const direct = fixture( '#' + id );
	direct.selected( i );
	assert.equal( direct.history.length, 0 );
	assert.equal( direct.tabs[ i ].attributes[ 'aria-controls' ], id );
	assert.equal( direct.panels[ i ].attributes.role, 'tabpanel' );
	if ( i < 2 ) {
		assert.equal( direct.panels[ i ].referer.value, '/wp-admin/options-general.php?page=polylang-elementor-archive-bridge#' + id );
	}
}
const broken = fixture( '', true );
assert.ok( broken.panels.every( ( panel ) => ! panel.hidden ) );
vm.runInNewContext( source, { document: { getElementById: () => null } } );
console.log( 'All admin tab behavior checks passed (navigation, input retention, keyboard, history, return URLs and fail-open).' );
