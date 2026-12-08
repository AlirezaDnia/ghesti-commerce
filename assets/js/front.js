(function () {
  function faDigits(str, persian) {
    if (!persian) return str;
    return String(str).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; })
                      .replace(/,/g, '٬');
  }
  function format(amount, box) {
    var decimals = parseInt(box.getAttribute('data-currency-decimals') || '0', 10);
    var num = amount.toFixed(decimals);
    var parts = num.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return faDigits(parts.join('.'), box.getAttribute('data-persian') === '1');
  }
  document.querySelectorAll('[data-ghesti]').forEach(function (box) {
    // Tabs
    var tabs = box.querySelectorAll('[data-ghesti-tab]');
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        tabs.forEach(function (t) { t.classList.remove('is-active'); });
        tab.classList.add('is-active');
        box.querySelectorAll('[data-ghesti-panel]').forEach(function (p) {
          p.classList.toggle('is-active', p.getAttribute('data-ghesti-panel') === tab.getAttribute('data-ghesti-tab'));
        });
      });
    });
    // Variable products: recalc on variation change
    if (box.getAttribute('data-variable') !== '1') return;
    var form = document.querySelector('form.variations_form');
    if (!form) return;
    var providers;
    try { providers = JSON.parse(box.getAttribute('data-providers') || '{}'); } catch (e) { providers = {}; }
    var rounding = parseInt(box.getAttribute('data-rounding') || '0', 10);
    var symbol = box.getAttribute('data-currency-symbol') || '';

    function recalc(price) {
      if (!price || price <= 0) return;
      Object.keys(providers).forEach(function (key) {
        var p = providers[key];
        var per = price * (1 + (parseFloat(p.fee) || 0) / 100) / Math.max(1, parseInt(p.installments, 10) || 1);
        if (rounding) per = Math.ceil(per / rounding) * rounding;
        box.querySelectorAll('[data-ghesti-amount="' + key + '"]').forEach(function (el) {
          el.innerHTML = '<span class="woocommerce-Price-amount amount"><bdi>' +
            format(per, box) + (symbol ? ' ' + symbol : '') +
            '</bdi></span>';
        });
      });
    }
    if (window.jQuery) {
      window.jQuery(form).on('found_variation', function (e, variation) {
        if (variation && variation.display_price) recalc(parseFloat(variation.display_price));
      });
      window.jQuery(form).on('reset_data', function () {
        // برگشت به قیمت پایه: صفحه را با اولین مبلغ رندرشده نگه می‌داریم
      });
    }
  });
})();
