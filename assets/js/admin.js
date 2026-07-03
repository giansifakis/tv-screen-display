jQuery(function ($) {
    let galleryFrame;

    function renderPreview(ids) {
        const preview = $('#tsd_gallery_preview');
        preview.empty();

        if (!ids.length) return;

        ids.forEach(function (id) {
            const attachment = wp.media.attachment(id);
            attachment.fetch().then(function () {
                const sizes = attachment.get('sizes') || {};
                const src = sizes.thumbnail ? sizes.thumbnail.url : attachment.get('url');
                if (src) {
                    preview.append('<img src="' + src + '" alt="">');
                }
            });
        });
    }

    $('#tsd_select_gallery').on('click', function (event) {
        event.preventDefault();

        if (galleryFrame) {
            galleryFrame.open();
            return;
        }

        galleryFrame = wp.media({
            title: 'Select carousel images',
            button: { text: 'Use selected images' },
            multiple: true,
            library: { type: 'image' }
        });

        galleryFrame.on('select', function () {
            const ids = [];
            galleryFrame.state().get('selection').each(function (attachment) {
                ids.push(attachment.id);
            });

            $('#tsd_gallery_ids').val(ids.join(','));
            renderPreview(ids);
        });

        galleryFrame.open();
    });

    $('#tsd_clear_gallery').on('click', function (event) {
        event.preventDefault();
        $('#tsd_gallery_ids').val('');
        $('#tsd_gallery_preview').empty();
    });
});
