/**
 * Media picker and tour rows for the Book a Tour widget form.
 */
jQuery(function ($) {
	'use strict';

	function closestAdmin(node) {
		return $(node).closest('.ee-bt-admin');
	}

	$(document).on('click', '.ee-bt-select', function (event) {
		event.preventDefault();
		var button = $(this);
		var box = button.closest('.ee-bt-image');
		var frame = wp.media({
			title: 'Select image',
			button: { text: 'Use this image' },
			library: { type: 'image' },
			multiple: false
		});
		frame.on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			var url = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;
			box.find('.ee-bt-image-id').val(attachment.id);
			box.find('.ee-bt-image-preview').attr('src', url).show();
			box.find('.ee-bt-remove-image').show();
			var altField = closestAdmin(box).find('input[name$="[image_alt]"]');
			if (altField.length && !altField.val() && attachment.alt) {
				altField.val(attachment.alt);
			}
		});
		frame.open();
	});

	$(document).on('click', '.ee-bt-remove-image', function (event) {
		event.preventDefault();
		var box = $(this).closest('.ee-bt-image');
		box.find('.ee-bt-image-id').val('0');
		box.find('.ee-bt-image-preview').attr('src', '').hide();
		$(this).hide();
	});

	$(document).on('click', '.ee-bt-add-tour', function (event) {
		event.preventDefault();
		var admin = closestAdmin(this);
		var list = admin.find('.ee-bt-tours').first();
		var template = admin.find('.ee-bt-tour-template').first();
		if (!template.length) {
			return;
		}
		var next = 0;
		list.find('.ee-bt-tour').each(function () {
			var current = parseInt($(this).attr('data-index'), 10);
			if (!isNaN(current) && current >= next) {
				next = current + 1;
			}
		});
		var base = admin.attr('data-tours-name') || '';
		var html = template.get(0).innerHTML;
		html = html.replace(/__NAME__/g, base).replace(/__INDEX__/g, String(next));
		list.append(html);
	});

	$(document).on('click', '.ee-bt-remove-tour', function (event) {
		event.preventDefault();
		$(this).closest('.ee-bt-tour').remove();
	});
});
