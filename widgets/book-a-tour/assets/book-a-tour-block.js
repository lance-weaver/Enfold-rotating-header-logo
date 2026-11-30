/**
 * Book a Tour block. The preview is rendered by PHP so it matches the widget.
 */
(function (wp) {
	'use strict';

	if (!wp || !wp.blocks || !wp.element) {
		return;
	}

	var el = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var MediaUpload = wp.blockEditor.MediaUpload;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var SelectControl = wp.components.SelectControl;
	var Button = wp.components.Button;
	var __ = wp.i18n.__;
	var ServerSideRender = wp.serverSideRender;
	if (ServerSideRender && ServerSideRender.default) {
		ServerSideRender = ServerSideRender.default;
	}
	var domain = 'enfold-rotating-header-logo';

	function setTour(tours, index, patch) {
		return tours.map(function (tour, i) {
			if (i !== index) {
				return tour;
			}
			var next = {
				title: tour.title || '',
				url: tour.url || '',
				price: tour.price || '',
				duration: tour.duration || ''
			};
			if (patch.title !== undefined) {
				next.title = patch.title;
			}
			if (patch.url !== undefined) {
				next.url = patch.url;
			}
			if (patch.price !== undefined) {
				next.price = patch.price;
			}
			if (patch.duration !== undefined) {
				next.duration = patch.duration;
			}
			return next;
		});
	}

	registerBlockType('enfold-extras/book-a-tour', {
		edit: function (props) {
			var a = props.attributes;
			var set = props.setAttributes;
			var tours = Array.isArray(a.tours) ? a.tours : [];

			var tourControls = tours.map(function (tour, index) {
				return el(
					'div',
					{ key: 'tour-' + index, style: { marginBottom: '12px', paddingBottom: '8px', borderBottom: '1px solid #ddd' } },
					el(TextControl, {
						label: __('Tour name', domain),
						value: tour.title || '',
						onChange: function (value) {
							set({ tours: setTour(tours, index, { title: value }) });
						}
					}),
					el(TextControl, {
						label: __('Link', domain),
						type: 'url',
						value: tour.url || '',
						onChange: function (value) {
							set({ tours: setTour(tours, index, { url: value }) });
						}
					}),
					el(TextControl, {
						label: __('Price', domain),
						value: tour.price || '',
						onChange: function (value) {
							set({ tours: setTour(tours, index, { price: value }) });
						}
					}),
					el(TextControl, {
						label: __('Duration', domain),
						value: tour.duration || '',
						onChange: function (value) {
							set({ tours: setTour(tours, index, { duration: value }) });
						}
					}),
					el(
						Button,
						{
							variant: 'link',
							isDestructive: true,
							onClick: function () {
								set({ tours: tours.filter(function (_, i) { return i !== index; }) });
							}
						},
						__('Remove tour', domain)
					)
				);
			});

			var preview = ServerSideRender
				? el(ServerSideRender, { block: 'enfold-extras/book-a-tour', attributes: a })
				: el('p', null, a.title || __('Book a Tour', domain));

			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('Booking box', domain), initialOpen: true },
						el(TextControl, {
							label: __('Title', domain),
							value: a.title || '',
							onChange: function (value) { set({ title: value }); }
						}),
						el(TextareaControl, {
							label: __('Short text', domain),
							value: a.text || '',
							onChange: function (value) { set({ text: value }); }
						}),
						el(TextControl, {
							label: __('Price', domain),
							value: a.price || '',
							onChange: function (value) { set({ price: value }); }
						}),
						el(TextControl, {
							label: __('Duration', domain),
							value: a.duration || '',
							onChange: function (value) { set({ duration: value }); }
						}),
						el(TextControl, {
							label: __('Button text', domain),
							value: a.buttonText || '',
							onChange: function (value) { set({ buttonText: value }); }
						}),
						el(TextControl, {
							label: __('Button URL', domain),
							type: 'url',
							value: a.buttonUrl || '',
							help: __('Defaults to https://tours.utahgeology.com/', domain),
							onChange: function (value) { set({ buttonUrl: value }); }
						}),
						el(TextControl, {
							label: __('FareHarbor Book Now URL', domain),
							type: 'url',
							value: a.fareharborUrl || '',
							help: __('Optional. Replaces the button URL. A link only — no FareHarbor script is loaded.', domain),
							onChange: function (value) { set({ fareharborUrl: value }); }
						}),
						el(SelectControl, {
							label: __('Color scheme', domain),
							value: a.theme || 'light',
							options: [
								{ label: __('Light', domain), value: 'light' },
								{ label: __('Dark', domain), value: 'dark' },
								{ label: __('Match the visitor’s system', domain), value: 'auto' }
							],
							onChange: function (value) { set({ theme: value }); }
						})
					),
					el(
						PanelBody,
						{ title: __('Image', domain), initialOpen: false },
						el(MediaUpload, {
							onSelect: function (media) {
								set({
									imageId: media.id,
									imageUrl: media.url || '',
									imageAlt: media.alt || a.imageAlt || ''
								});
							},
							allowedTypes: ['image'],
							value: a.imageId || 0,
							render: function (obj) {
								return el(
									Button,
									{ variant: 'secondary', onClick: obj.open },
									a.imageId ? __('Replace image', domain) : __('Select image', domain)
								);
							}
						}),
						a.imageId ? el(
							Button,
							{
								variant: 'link',
								isDestructive: true,
								onClick: function () { set({ imageId: 0, imageUrl: '', imageAlt: '' }); }
							},
							__('Remove image', domain)
						) : null,
						el(TextControl, {
							label: __('Image description', domain),
							value: a.imageAlt || '',
							onChange: function (value) { set({ imageAlt: value }); }
						})
					),
					el(
						PanelBody,
						{ title: __('Tours', domain), initialOpen: false },
						el('p', { style: { marginTop: 0 } }, __('Each tour is its own link. The main button stays below them.', domain)),
						tourControls,
						tours.length < 8 ? el(
							Button,
							{
								variant: 'secondary',
								onClick: function () {
									set({ tours: tours.concat([{ title: '', url: '', price: '', duration: '' }]) });
								}
							},
							__('Add tour', domain)
						) : null
					)
				),
				preview
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
