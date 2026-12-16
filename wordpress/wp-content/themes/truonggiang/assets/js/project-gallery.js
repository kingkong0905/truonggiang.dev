/**
 * Project gallery: a row of image thumbnails, and a full-size viewer that opens from each one.
 *
 * Each thumbnail links to its full-size file, so the gallery still works without JavaScript. With JavaScript a plain
 * click opens the viewer instead. Escape closes it, and the arrow keys move between images.
 */
( function () {
	'use strict';

	var gallery = document.querySelector( '[data-project-gallery]' );
	var dialog = document.querySelector( '[data-project-lightbox]' );

	if ( ! gallery || ! dialog || typeof dialog.showModal !== 'function' ) {
		return;
	}

	var thumbs = Array.prototype.slice.call( gallery.querySelectorAll( '[data-lightbox-index]' ) );
	var slides = Array.prototype.slice.call( dialog.querySelectorAll( '[data-lightbox-slide]' ) );
	var count = dialog.querySelector( '[data-lightbox-count]' );
	var prev = dialog.querySelector( '[data-lightbox-prev]' );
	var next = dialog.querySelector( '[data-lightbox-next]' );
	var close = dialog.querySelector( '[data-lightbox-close]' );
	var current = 0;
	var opener = null;

	function show( index ) {
		current = ( index + slides.length ) % slides.length;

		slides.forEach( function ( slide, position ) {
			slide.hidden = position !== current;
		} );

		count.textContent = ( current + 1 ) + ' / ' + slides.length;
	}

	function open( index ) {
		opener = document.activeElement;
		show( index );
		dialog.showModal();
	}

	thumbs.forEach( function ( thumb ) {
		thumb.addEventListener( 'click', function ( event ) {
			// Cmd/Ctrl/Shift-click keeps the browser's own behaviour: open the full-size file in a new tab or window.
			if ( event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
				return;
			}

			event.preventDefault();
			open( Number( thumb.getAttribute( 'data-lightbox-index' ) ) );
		} );
	} );

	if ( prev ) {
		prev.addEventListener( 'click', function () {
			show( current - 1 );
		} );
	}

	if ( next ) {
		next.addEventListener( 'click', function () {
			show( current + 1 );
		} );
	}

	close.addEventListener( 'click', function () {
		dialog.close();
	} );

	dialog.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'ArrowLeft' ) {
			show( current - 1 );
		} else if ( event.key === 'ArrowRight' ) {
			show( current + 1 );
		}
	} );

	// A click on the backdrop reaches the <dialog> itself, outside its box.
	dialog.addEventListener( 'click', function ( event ) {
		var box = dialog.getBoundingClientRect();
		var outside = event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom;

		if ( outside ) {
			dialog.close();
		}
	} );

	// Give focus back to the thumbnail that was clicked, so keyboard users land where they were.
	dialog.addEventListener( 'close', function () {
		if ( opener ) {
			opener.focus();
			opener = null;
		}
	} );
}() );
