/**
 * Sends a GA4 event when a visitor clicks something tracked: a project or post card, or a call-to-action button.
 * What was clicked is read from the data-tg-* attributes (see inc/analytics.php).
 *
 * A project or post card sends select_item and also a cta_click. A button sends one cta_click.
 * A link to a project inside a page's or post's text sends select_item.
 *
 * Adapted from the kim-flower theme.
 *
 * @package truonggiang
 */
(function () {
	'use strict';

	// Buttons that count as a Google Ads conversion, when a conversion label is set in Customize.
	var CONVERSION_CTAS = ['email'];

	function copy(source) {
		var out = {};
		for (var key in source) {
			if (Object.prototype.hasOwnProperty.call(source, key)) {
				out[key] = source[key];
			}
		}
		return out;
	}

	function itemFor(data) {
		if (!data.tgItemId) {
			return null;
		}
		var item = { item_id: data.tgItemId, item_name: data.tgItemName || '', item_list_name: data.tgList || '' };
		if (data.tgItemCategory) {
			item.item_category = data.tgItemCategory;
		}
		return item;
	}

	document.addEventListener('click', function (event) {
		var target = event.target;
		if (typeof window.gtag !== 'function') {
			return;
		}

		var el = target && target.closest ? target.closest('[data-tg-event]') : null;
		if (el) {
			var data = el.dataset;
			var base = { item_list_name: data.tgList || '', transport_type: 'beacon' };
			var item = itemFor(data);
			if (item) {
				base.items = [item];
			}

			// A Google Ads conversion for the email contact channel, when a conversion label is set.
			var conversion = window.tgAdsConversion;
			if (conversion && data.tgEvent === 'cta_click' && CONVERSION_CTAS.indexOf(data.tgCta) !== -1) {
				window.gtag('event', 'conversion', { send_to: conversion.send_to, transport_type: 'beacon' });
			}

			// The main event: select_item for a card, cta_click for a button.
			var main = copy(base);
			if (data.tgEvent === 'cta_click' && data.tgCta) {
				main.cta_type = data.tgCta;
			}

			// A mailto: or tel: link opens the mail or phone app at once, which can stop the analytics request before it
			// is sent. The link is followed when the event has been sent, or after half a second at most.
			var href = el.getAttribute('href') || '';
			if (/^(mailto|tel):/.test(href)) {
				event.preventDefault();
				var followed = false;
				var follow = function () {
					if (!followed) {
						followed = true;
						window.location.href = href;
					}
				};
				main.event_callback = follow;
				main.event_timeout = 500;
				window.gtag('event', data.tgEvent, main);
				setTimeout(follow, 600);
				return;
			}

			window.gtag('event', data.tgEvent, main);

			// A card that is also a call to action (view_project, view_post) sends a cta_click as well.
			if (data.tgEvent !== 'cta_click' && data.tgCta) {
				var cta = copy(base);
				cta.cta_type = data.tgCta;
				window.gtag('event', 'cta_click', cta);
			}
			return;
		}

		// A link to a project inside the text of a page or post.
		var link = target && target.closest ? target.closest('a[href]') : null;
		if (!link || !link.closest('.entry-content') || !/\/projects\//.test(link.getAttribute('href') || '')) {
			return;
		}
		var list = document.body.classList.contains('single-post') ? 'post_content' : 'page_content';
		var slug = (link.getAttribute('href') || '').replace(/\/+$/, '').split('/').pop();
		window.gtag('event', 'select_item', {
			item_list_name: list,
			transport_type: 'beacon',
			items: [{ item_id: slug, item_name: link.textContent.trim(), item_list_name: list }]
		});
	}, true);
})();
