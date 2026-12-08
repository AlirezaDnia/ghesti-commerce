(function ($) {
  // تب‌های پنل تنظیمات
  $('.ghesti-tab').on('click', function () {
    var key = $(this).data('ghesti-tab');
    $('.ghesti-tab').removeClass('is-active');
    $(this).addClass('is-active');
    $('.ghesti-panel').removeClass('is-active');
    $('.ghesti-panel[data-ghesti-panel="' + key + '"]').addClass('is-active');
  });

  // اگر آدرس ?tab=… داشت (مثلاً بعد از انتقال فایل‌ها)، همان تب باز شود
  var tab = new URLSearchParams(window.location.search).get('tab');
  if (tab) {
    var $btn = $('.ghesti-tab[data-ghesti-tab="' + tab + '"]');
    if ($btn.length) { $btn.trigger('click'); }
  }

})(window.jQuery);
