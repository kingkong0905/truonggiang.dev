/**
 * Small behaviour for the theme: the intro loader and the Vietnam map dialog.
 *
 * @package truonggiang
 */
(function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function removeElement(element) {
		if (element && element.parentNode) {
			element.parentNode.removeChild(element);
		}
	}

	function wait(ms) {
		return new Promise(function (resolve) {
			window.setTimeout(resolve, ms);
		});
	}

	/**
	 * Play the intro once per visit: hold for a short time, let the fonts load (at most 3 seconds), then fade out.
	 */
	function startIntro(loader) {
		var previousOverflow = document.body.style.overflow;
		var fontsReady = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();

		document.body.style.overflow = 'hidden';

		try {
			sessionStorage.setItem('truonggiang-intro', '1');
		} catch (e) {
			// Storage can be blocked. The intro then shows on each page, which is acceptable.
		}

		Promise.all([
			wait(reduceMotion ? 200 : 1400),
			Promise.race([fontsReady, wait(3000)])
		]).then(function () {
			loader.classList.add('is-leaving');

			window.setTimeout(function () {
				document.body.style.overflow = previousOverflow;
				removeElement(loader);
			}, reduceMotion ? 0 : 450);
		});
	}

	var loader = document.querySelector('.dragon-loader');
	if (loader) {
		if (document.documentElement.classList.contains('intro-seen')) {
			removeElement(loader);
		} else {
			startIntro(loader);
		}
	}

	// The map: each trigger opens the <dialog> it names. Without <dialog> support the trigger is hidden.
	document.querySelectorAll('[data-open-dialog]').forEach(function (button) {
		var dialog = document.getElementById(button.getAttribute('data-open-dialog'));

		if (!dialog || typeof dialog.showModal !== 'function') {
			button.hidden = true;
			return;
		}

		button.addEventListener('click', function () {
			if (!dialog.open) {
				dialog.showModal();
			}
		});
	});

	document.querySelectorAll('dialog.map-dialog').forEach(function (dialog) {
		var closeButton = dialog.querySelector('[data-close-dialog]');

		if (closeButton) {
			closeButton.addEventListener('click', function () {
				dialog.close();
			});
		}

		// A click on the backdrop reaches the <dialog> itself, outside its box.
		dialog.addEventListener('click', function (event) {
			var box = dialog.getBoundingClientRect();
			var outside = event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom;

			if (outside) {
				dialog.close();
			}
		});
	});
})();
