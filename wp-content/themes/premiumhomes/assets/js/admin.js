/* Gallery pickers for project fields (Media Library). */
(function ($) {
  'use strict';

  $(document).on('click', '[data-ph-gallery-select]', function (e) {
    e.preventDefault();
    const $wrap = $(this).closest('[data-ph-gallery]');
    const $input = $wrap.find('[data-ph-gallery-input]');
    const $preview = $wrap.find('[data-ph-gallery-preview]');
    const current = ($input.val() || '').split(',').filter(Boolean).map(Number);

    const frame = wp.media({
      title: 'Select images',
      button: { text: 'Use these images' },
      library: { type: 'image' },
      multiple: 'add'
    });

    frame.on('open', function () {
      const selection = frame.state().get('selection');
      current.forEach(function (id) {
        const att = wp.media.attachment(id);
        att.fetch();
        selection.add(att);
      });
    });

    frame.on('select', function () {
      const items = frame.state().get('selection').toJSON();
      $input.val(items.map(function (a) { return a.id; }).join(','));
      $preview.empty();
      items.forEach(function (a) {
        const src = (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url;
        $('<li>').append($('<img>', { src: src, alt: '' })).appendTo($preview);
      });
    });

    frame.open();
  });

  $(document).on('click', '[data-ph-gallery-clear]', function (e) {
    e.preventDefault();
    const $wrap = $(this).closest('[data-ph-gallery]');
    $wrap.find('[data-ph-gallery-input]').val('');
    $wrap.find('[data-ph-gallery-preview]').empty();
  });
})(jQuery);
