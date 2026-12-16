/**
 * Project editor: the "Project images" panel. Adds images from the media library (several at once, or uploaded in the
 * same window), removes them and keeps them in order. The IDs go to one hidden field, comma separated, in the order
 * they are shown. PHP draws the list; this script only changes it.
 *
 * @package truonggiang
 */
(function ($, media) {
	'use strict';

	var box = document.getElementById('truonggiang-project-images');
	if (!box || !media) {
		return;
	}

	var input = box.querySelector('input[name="truonggiang_project_images"]');
	var list = box.querySelector('.truonggiang-project-images__list');
	var empty = box.querySelector('.truonggiang-project-images__empty');
	var template = box.querySelector('.truonggiang-project-images__template');
	var addButton = box.querySelector('.truonggiang-project-images__add');
	var frame = null;

	function currentIds() {
		return Array.prototype.map.call(list.children, function (item) {
			return item.getAttribute('data-id');
		});
	}

	function save() {
		var ids = currentIds();
		input.value = ids.join(',');
		empty.hidden = ids.length > 0;
		// Tells the editor that the form changed, so it offers to save and sends this field.
		input.dispatchEvent(new Event('input', { bubbles: true }));
		input.dispatchEvent(new Event('change', { bubbles: true }));
	}

	function addImage(attachment) {
		var item = template.content.firstElementChild.cloneNode(true);
		var img = item.querySelector('img');
		var sizes = attachment.sizes || {};

		item.setAttribute('data-id', String(attachment.id));
		img.src = sizes.thumbnail ? sizes.thumbnail.url : attachment.url;
		img.alt = attachment.title || '';
		list.appendChild(item);
	}

	addButton.addEventListener('click', function (event) {
		event.preventDefault();

		if (!frame) {
			frame = media({
				title: addButton.getAttribute('data-title'),
				button: { text: addButton.getAttribute('data-button') },
				library: { type: 'image' },
				// 'add': a click adds the image to the selection, so several can be picked one after another.
				// (true would make a plain click replace the selection.)
				multiple: 'add'
			});

			frame.on('open', function () {
				// Every time starts with nothing selected, so an image chosen before is not added twice.
				frame.state().get('selection').reset();
			});

			frame.on('select', function () {
				var known = currentIds();

				frame.state().get('selection').each(function (model) {
					var attachment = model.toJSON();
					if (known.indexOf(String(attachment.id)) === -1) {
						addImage(attachment);
						known.push(String(attachment.id));
					}
				});
				save();
			});
		}

		frame.open();
	});

	list.addEventListener('click', function (event) {
		var button = event.target.closest('.truonggiang-project-images__remove');
		if (button) {
			button.closest('.truonggiang-project-images__item').remove();
			save();
		}
	});

	// The items sit in a grid, so they are sorted sideways: "floating" tells jQuery UI sortable to swap them left and right.
	$(list).sortable({
		placeholder: 'truonggiang-project-images__placeholder',
		floating: true,
		tolerance: 'pointer',
		update: save
	});
})(window.jQuery, window.wp && window.wp.media);
