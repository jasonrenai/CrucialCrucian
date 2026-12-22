(function ($) {
	var frame;
	var defaultPreview = (window.ccAdsSettings && ccAdsSettings.defaultImage) ? ccAdsSettings.defaultImage : $('#cc-ads-house-preview').attr('src');

	$('#cc-ads-house-image-select').on('click', function (event) {
		event.preventDefault();
		if (frame) {
			frame.open();
			return;
		}
		frame = wp.media({
			title: 'House ad background',
			button: { text: 'Use this image' },
			library: { type: 'image' },
			multiple: false
		});
		frame.on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			var url = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;
			$('#cc-ads-house-image-id').val(attachment.id);
			$('#cc-ads-house-preview').attr('src', url);
		});
		frame.open();
	});

	$('#cc-ads-house-image-clear').on('click', function (event) {
		event.preventDefault();
		$('#cc-ads-house-image-id').val('0');
		$('#cc-ads-house-preview').attr('src', defaultPreview);
	});
})(jQuery);
