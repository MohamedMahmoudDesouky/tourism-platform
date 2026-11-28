/* Gallery picker using the WordPress core media API (wp.media). */
(function () {
	'use strict';
	document.addEventListener('click', function (event) {
		if (!event.target || event.target.id !== 'tourism-gallery-picker') { return; }
		event.preventDefault();
		if (typeof window.wp === 'undefined' || !window.wp.media) { return; }
		var field = document.getElementById('_tour_gallery_ids');
		var preview = document.getElementById('tourism-gallery-preview');
		var frame = window.wp.media({ title: 'Select gallery images', multiple: true, library: { type: 'image' } });
		frame.on('select', function () {
			var ids = [];
			var html = '';
			frame.state().get('selection').each(function (attachment) {
				ids.push(attachment.id);
				var url = attachment.attributes.sizes && attachment.attributes.sizes.thumbnail
					? attachment.attributes.sizes.thumbnail.url : attachment.attributes.url;
				html += '<img src="' + url + '" alt="" />';
			});
			if (field) { field.value = ids.join(','); }
			if (preview) { preview.innerHTML = html; }
		});
		frame.open();
	});
})();
