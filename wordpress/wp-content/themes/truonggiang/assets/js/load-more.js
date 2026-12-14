/**
 * "Load more" for the post list: fetches the next page and adds its posts to the list in place.
 * Without JavaScript the button is a normal link to the next page, so the list still works.
 *
 * @package truonggiang
 */
(function () {
	'use strict';

	var buttons = document.querySelectorAll('[data-load-more]');

	Array.prototype.forEach.call(buttons, function (button) {
		var nav = button.closest('.load-more');
		var list = document.querySelector('.post-list');

		if (!nav || !list) {
			return;
		}

		var label = button.textContent.trim();

		button.addEventListener('click', function (event) {
			// Leave modified clicks (new tab, new window) to the browser.
			if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
				return;
			}
			if (button.getAttribute('aria-busy') === 'true') {
				event.preventDefault();
				return;
			}
			event.preventDefault();

			button.setAttribute('aria-busy', 'true');
			button.textContent = button.getAttribute('data-loading-text') || label;

			var firstNewIndex = list.children.length;

			fetch(button.href, { credentials: 'same-origin' })
				.then(function (response) {
					if (!response.ok) {
						throw new Error('HTTP ' + response.status);
					}
					return response.text();
				})
				.then(function (html) {
					var doc = new DOMParser().parseFromString(html, 'text/html');
					var incomingList = doc.querySelector('.post-list');
					var incomingButton = doc.querySelector('[data-load-more]');

					if (incomingList) {
						while (incomingList.firstElementChild) {
							list.appendChild(incomingList.firstElementChild);
						}
					}

					if (incomingButton) {
						button.href = incomingButton.href;
						button.removeAttribute('aria-busy');
						button.textContent = label;
					} else {
						nav.parentNode.removeChild(nav);
					}

					var firstNew = list.children[firstNewIndex];
					if (firstNew) {
						firstNew.focus({ preventScroll: true });
					}
				})
				.catch(function () {
					// The posts could not be loaded here, so go to the page the link points to.
					window.location.href = button.href;
				});
		});
	});
})();
