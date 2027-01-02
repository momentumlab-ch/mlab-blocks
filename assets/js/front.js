/* MomentumLab Blocks auf der Website: Galerie vergrössern und Saison umschalten. */
( function ( texts ) {
	'use strict';

	function all( selector, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( selector ) );
	}

	// Saison: filtert über data-season auf <html>, siehe front.css.
	function setSeason( season ) {
		document.documentElement.setAttribute( 'data-season', season );
		all( '.season button[data-season]' ).forEach( function ( button ) {
			button.setAttribute( 'aria-pressed', String( button.getAttribute( 'data-season' ) === season ) );
		} );
	}

	if ( document.querySelector( '.season' ) ) {
		all( '.season button[data-season]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				setSeason( button.getAttribute( 'data-season' ) );
			} );
		} );
		var month = new Date().getMonth();
		// Mai bis September ist Sommer.
		setSeason( month >= 4 && month <= 8 ? 'sommer' : 'winter' );
	}

	if ( ! texts ) {
		return;
	}

	// Galerie: ein Dialog für alle, geblättert wird innerhalb der angeklickten Galerie.
	var dialog, image, caption, prev, next, items, index, opener;

	function element( tag, parent, attributes ) {
		var node = document.createElement( tag );
		Object.keys( attributes || {} ).forEach( function ( name ) {
			node.setAttribute( name, attributes[ name ] );
		} );
		parent.appendChild( node );
		return node;
	}

	function button( parent, label, sign, onClick ) {
		var node = element( 'button', parent, { type: 'button', 'aria-label': label } );
		node.textContent = sign;
		node.addEventListener( 'click', onClick );
		return node;
	}

	function show( target ) {
		index = ( target + items.length ) % items.length;
		var thumb = items[ index ].querySelector( 'img' );
		var srcset = thumb.getAttribute( 'srcset' );

		// Zuerst sizes und srcset, damit nicht zwei Dateien geladen werden.
		if ( srcset ) {
			image.setAttribute( 'sizes', '100vw' );
			image.setAttribute( 'srcset', srcset );
		} else {
			image.removeAttribute( 'srcset' );
			image.removeAttribute( 'sizes' );
		}
		image.setAttribute( 'src', thumb.getAttribute( 'src' ) );
		image.alt = thumb.alt;
		// Der Bildtext meldet das Blättern an Screenreader; ohne Beschreibung nur unsichtbar mit der Position.
		caption.textContent = thumb.alt || texts.position.replace( '%1$s', index + 1 ).replace( '%2$s', items.length );
		caption.className = thumb.alt ? '' : 'mlab-lightbox__nur-vorlesen';
	}

	function step( direction ) {
		if ( items.length > 1 ) {
			show( index + direction );
		}
	}

	function create() {
		dialog = element( 'dialog', document.body, { class: 'mlab-lightbox', 'aria-label': texts.gallery } );
		var figure = element( 'figure', dialog );
		image = element( 'img', figure, { alt: '' } );
		caption = element( 'figcaption', figure, { 'aria-live': 'polite' } );

		var buttons = element( 'div', dialog, { class: 'mlab-lightbox__knoepfe' } );
		prev = button( buttons, texts.prev, '‹', function () {
			step( -1 );
		} );
		button( buttons, texts.close, '×', function () {
			dialog.close();
		} );
		next = button( buttons, texts.next, '›', function () {
			step( 1 );
		} );

		dialog.addEventListener( 'keydown', function ( event ) {
			if ( 'ArrowLeft' === event.key || 'ArrowRight' === event.key ) {
				event.preventDefault();
				step( 'ArrowLeft' === event.key ? -1 : 1 );
			}
		} );
		// Klick neben Bild, Text und Knöpfe schliesst.
		dialog.addEventListener( 'click', function ( event ) {
			if ( event.target === dialog || event.target === figure ) {
				dialog.close();
			}
		} );
		dialog.addEventListener( 'close', function () {
			opener.focus();
		} );
	}

	function open( item ) {
		if ( ! dialog ) {
			create();
		}
		opener = item;
		// Kacheln nur mit Bild aus dem Design haben nichts zu zeigen.
		items = all( '.g-item', item.closest( 'ul.gallery' ) ).filter( function ( other ) {
			return other.querySelector( 'img' );
		} );
		prev.hidden = next.hidden = items.length < 2;
		show( items.indexOf( item ) );
		dialog.showModal();
	}

	all( 'ul.gallery .g-item' ).forEach( function ( item ) {
		if ( item.querySelector( 'img' ) ) {
			item.addEventListener( 'click', function () {
				open( item );
			} );
		}
	} );
}( window.mlabBlocksFront ) );
