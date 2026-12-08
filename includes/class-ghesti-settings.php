<?php
if (!defined('ABSPATH')) { exit; }

class Ghesti_Settings {

    public static function providers_catalog(): array {
        return [
            'snapppay' => ['name' => 'اسنپ‌پی', 'name_en' => 'Snapp! Pay', 'color' => '#007dfa', 'tint' => '#eef5ff', 'dark' => '#0057b8', 'installments' => 4, 'fee' => 0, 'tagline' => 'بدون سود، چک و ضامن', 'guide' => ''],
            'digipay'  => ['name' => 'دیجی‌پی', 'name_en' => 'DigiPay', 'color' => '#304ffe', 'tint' => '#eef1ff', 'dark' => '#1e3bb8', 'installments' => 4, 'fee' => 0, 'tagline' => 'بدون نیاز به ضامن و وثیقه', 'guide' => ''],
            'torobpay' => ['name' => 'ترب‌پی', 'name_en' => 'Torob Pay', 'color' => '#177245', 'tint' => '#eaf7ef', 'dark' => '#0e5c36', 'installments' => 4, 'fee' => 0, 'tagline' => '۴ قسط ماهانه، بدون سود و کارمزد', 'guide' => ''],
            'azkivam'  => ['name' => 'ازکی‌وام', 'name_en' => 'AzkiVam', 'color' => '#6a3df0', 'tint' => '#f3efff', 'dark' => '#4b21b8', 'installments' => 12, 'fee' => 0, 'tagline' => 'اعتبار خرید اقساطی', 'guide' => ''],
            'tara'     => ['name' => 'تارا', 'name_en' => 'Tara', 'color' => '#6c2bd9', 'tint' => '#f2edfd', 'dark' => '#4c1d95', 'installments' => 4, 'fee' => 0, 'tagline' => 'خرید اقساطی با اعتبار تارا', 'guide' => ''],
            'shop'     => ['name' => 'اقساط مستقیم فروشگاه', 'name_en' => 'Shop', 'color' => '#546e7a', 'tint' => '#f1f5f7', 'dark' => '#37474f', 'installments' => 4, 'fee' => 0, 'tagline' => 'پرداخت اقساطی مستقیم با فروشگاه', 'guide' => ''],
        ];
    }

    public static function defaults(): array {
        $providers = [];
        foreach (self::providers_catalog() as $key => $p) {
            $providers[$key] = [
                'enabled'      => in_array($key, ['snapppay', 'torobpay'], true) ? 1 : 0,
                'installments' => $p['installments'],
                'fee'          => $p['fee'],
                'tagline'      => $p['tagline'],
                'guide'        => $p['guide'],
                'logo'         => '',
                'min_amount'   => 0,
            ];
        }
        return [
            'enabled'         => 1,
            'position'        => 'under_price',
            'template'        => 'horizontal', // horizontal|square
            'show_on_shop'    => 0,
            'persian_numbers' => 1,
            'rounding'        => 100,
            'show_guide_link' => 1,
            'guide_text'      => 'راهنمای خرید اقساطی',
            'title_text'      => 'امکان خرید اقساطی',
            'per_month_text'  => 'هر قسط',
            'providers'       => $providers,
        ];
    }

    public static function get(): array {
        $saved = get_option('ghesti_commerce_settings', []);
        if (!is_array($saved)) { $saved = []; }
        $defaults = self::defaults();
        $merged = array_merge($defaults, $saved);
        // نگاشت قالب‌های نسخه‌های قبلی به قالب جدید
        if (!in_array($merged['template'], ['horizontal', 'square'], true)) {
            $merged['template'] = ($merged['template'] === 'compact') ? 'square' : 'horizontal';
        }
        $merged['providers'] = array_merge($defaults['providers'], $saved['providers'] ?? []);
        $merged['providers'] = array_intersect_key($merged['providers'], self::providers_catalog());
        foreach ($merged['providers'] as $k => $v) {
            $merged['providers'][$k] = array_merge($defaults['providers'][$k] ?? [], is_array($v) ? $v : []);
        }
        return $merged;
    }

    public static function init(): void {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_post_ghesti_save', [__CLASS__, 'save']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'admin_assets']);
    }

    public static function menu(): void {
        add_menu_page('قسطی کامرس', 'قسطی کامرس', 'manage_woocommerce', 'ghesti-commerce', [__CLASS__, 'page'], 'dashicons-cart', 58);
    }

    public static function admin_assets($hook): void {
        if ($hook !== 'toplevel_page_ghesti-commerce') { return; }
        wp_enqueue_style('ghesti-admin', GHESTI_URL . 'assets/css/admin.css', [], GHESTI_VERSION);
        if (class_exists('Ghesti_Frontend')) {
            $font = Ghesti_Frontend::font_face_css();
            if ($font !== '') { wp_add_inline_style('ghesti-admin', $font); }
        }
        wp_enqueue_script('ghesti-admin', GHESTI_URL . 'assets/js/admin.js', ['jquery'], GHESTI_VERSION, true);
    }

    public static function save(): void {
        if (!current_user_can('manage_woocommerce')) { wp_die('دسترسی ندارید.'); }
        check_admin_referer('ghesti_save');
        $in = isset($_POST['ghesti']) && is_array($_POST['ghesti']) ? wp_unslash($_POST['ghesti']) : [];
        $out = self::get();
        $out['enabled']         = !empty($in['enabled']) ? 1 : 0;
        $out['show_on_shop']    = !empty($in['show_on_shop']) ? 1 : 0;
        $out['persian_numbers'] = !empty($in['persian_numbers']) ? 1 : 0;
        $out['position'] = in_array($in['position'] ?? '', ['under_title','under_price','under_short_desc','under_add_to_cart','shop_loop','manual'], true)
            ? $in['position'] : 'under_price';
        $out['template'] = in_array($in['template'] ?? '', ['horizontal','square'], true) ? $in['template'] : 'horizontal';
        $out['rounding'] = in_array((int)($in['rounding'] ?? 100), [0,100,1000,10000], true) ? (int)$in['rounding'] : 100;
        foreach (self::providers_catalog() as $key => $cat) {
            $p = $in['providers'][$key] ?? [];
            $out['providers'][$key] = [
                'enabled'      => !empty($p['enabled']) ? 1 : 0,
                'installments' => max(1, min(60, (int)($p['installments'] ?? $cat['installments']))),
                'fee'          => max(0, min(100, (float)($p['fee'] ?? 0))),
                'tagline'      => sanitize_text_field($p['tagline'] ?? $cat['tagline']),
                'guide'        => esc_url_raw($p['guide'] ?? ''),
                'logo'         => esc_url_raw($p['logo'] ?? ''),
                'min_amount'   => max(0, (float)($p['min_amount'] ?? 0)),
            ];
        }
        update_option('ghesti_commerce_settings', $out);
        wp_safe_redirect(admin_url('admin.php?page=ghesti-commerce&saved=1'));
        exit;
    }

    private static function switch_field(string $name, $checked, string $label): void {
        ?>
        <label class="ghesti-switch-wrap">
            <span class="ghesti-switch"><input type="checkbox" name="<?php echo esc_attr($name); ?>" value="1" <?php checked($checked, 1); ?>><span class="ghesti-slider"></span></span>
            <span><?php echo esc_html($label); ?></span>
        </label>
        <?php
    }

    public static function page(): void {
        $s = self::get();
        $catalog = self::providers_catalog();
        $positions = [
            'under_title'       => 'زیر عنوان محصول',
            'under_price'       => 'زیر قیمت محصول (پیشنهادی)',
            'under_short_desc'  => 'زیر توضیحات کوتاه محصول',
            'under_add_to_cart' => 'زیر دکمه افزودن به سبد خرید',
            'shop_loop'         => 'فقط در لیست محصولات فروشگاه',
            'manual'            => 'دستی — فقط با شورت‌کد [ghesti_commerce]',
        ];
        ?>
        <div class="wrap ghesti-admin" dir="rtl">
            <div class="ghesti-header">
                <div class="ghesti-header-icon">💳</div>
                <div>
                    <h1>قسطی کامرس <span class="ghesti-ver">نسخه <?php echo esc_html(GHESTI_VERSION); ?></span></h1>
                    <p>نمایش مبلغ قسط در صفحه محصول — ساده و تمیز: لوگو + «در X قسط Y بخرید». مبلغ خودکار حساب می‌شود و به هیچ درگاهی نیاز ندارد.</p>
                </div>
            </div>
            <?php if (!empty($_GET['saved'])): ?><div class="notice notice-success is-dismissible ghesti-saved"><p>تنظیمات ذخیره شد ✅</p></div><?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="ghesti-form">
                <?php wp_nonce_field('ghesti_save'); ?>
                <input type="hidden" name="action" value="ghesti_save">

                <nav class="ghesti-tabs" role="tablist">
                    <button type="button" class="ghesti-tab is-active" data-ghesti-tab="providers">💳 سرویس‌های اقساطی</button>
                    <button type="button" class="ghesti-tab" data-ghesti-tab="display">🎨 نمایش و قالب</button>
                    <button type="button" class="ghesti-tab" data-ghesti-tab="general">⚙️ تنظیمات کلی</button>
                </nav>

                <!-- تب سرویس‌ها -->
                <section class="ghesti-panel is-active" data-ghesti-panel="providers">
                    <?php foreach ($catalog as $key => $cat): $p = $s['providers'][$key]; $logo = Ghesti_Frontend::logo_url($key, $p); ?>
                    <div class="ghesti-provider" style="--c1:<?php echo esc_attr($cat['color']); ?>">
                        <div class="ghesti-provider-head">
                            <span class="ghesti-provider-logo"><?php if ($logo): ?><img src="<?php echo esc_url($logo); ?>" alt=""><?php else: ?><span style="color:<?php echo esc_attr($cat['dark']); ?>"><?php echo esc_html($cat['name']); ?></span><?php endif; ?></span>
                            <div class="ghesti-provider-name"><strong><?php echo esc_html($cat['name']); ?></strong><small dir="ltr"><?php echo esc_html($cat['name_en']); ?></small></div>
                            <?php self::switch_field('ghesti[providers][' . $key . '][enabled]', $p['enabled'], 'فعال'); ?>
                        </div>
                        <div class="ghesti-provider-grid">
                            <label>تعداد قسط<input type="number" min="1" max="60" name="ghesti[providers][<?php echo esc_attr($key); ?>][installments]" value="<?php echo esc_attr($p['installments']); ?>"></label>
                            <label>کارمزد (٪)<input type="number" step="0.1" min="0" max="100" name="ghesti[providers][<?php echo esc_attr($key); ?>][fee]" value="<?php echo esc_attr($p['fee']); ?>"></label>
                            <label>حداقل مبلغ خرید<input type="number" min="0" name="ghesti[providers][<?php echo esc_attr($key); ?>][min_amount]" value="<?php echo esc_attr($p['min_amount']); ?>"></label>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </section>

                <!-- تب نمایش -->
                <section class="ghesti-panel" data-ghesti-panel="display">
                    <div class="ghesti-card">
                        <h2>قالب باکس</h2>
                        <div class="ghesti-template-picker">
                            <label class="ghesti-template-card">
                                <input type="radio" name="ghesti[template]" value="horizontal" <?php checked($s['template'], 'horizontal'); ?>>
                                <span class="ghesti-demo ghesti-demo-h"><i class="ghesti-demo-logo">لوگو</i><i class="ghesti-demo-line"></i></span>
                                <strong>افقی</strong><small>لوگو سمت راست، جمله کنارش — زیر قیمت محصول</small>
                            </label>
                            <label class="ghesti-template-card">
                                <input type="radio" name="ghesti[template]" value="square" <?php checked($s['template'], 'square'); ?>>
                                <span class="ghesti-demo ghesti-demo-s"><i class="ghesti-demo-logo">لوگو</i><i class="ghesti-demo-line"></i></span>
                                <strong>مربعی</strong><small>لوگو بالا، جمله زیرش — مناسب سایدبار و ویجت</small>
                            </label>
                        </div>
                    </div>
                    <div class="ghesti-card">
                        <h2>محل و جزئیات نمایش</h2>
                        <table class="form-table">
                            <tr><th>محل نمایش</th><td><select name="ghesti[position]"><?php foreach ($positions as $k => $label): ?><option value="<?php echo esc_attr($k); ?>" <?php selected($s['position'], $k); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></td></tr>
                            <tr><th>گرد کردن مبلغ قسط</th><td>
                                <select name="ghesti[rounding]">
                                    <option value="0" <?php selected($s['rounding'], 0); ?>>بدون گرد کردن</option>
                                    <option value="100" <?php selected($s['rounding'], 100); ?>>به نزدیک‌ترین ۱۰۰</option>
                                    <option value="1000" <?php selected($s['rounding'], 1000); ?>>به نزدیک‌ترین ۱٬۰۰۰</option>
                                    <option value="10000" <?php selected($s['rounding'], 10000); ?>>به نزدیک‌ترین ۱۰٬۰۰۰</option>
                                </select>
                                <p class="description">بر اساس واحد پول فروشگاه. مثلاً ۹۲٬۴۱۰ می‌شود ۹۲٬۵۰۰.</p>
                            </td></tr>
                            <tr><th>گزینه‌ها</th><td>
                                <?php self::switch_field('ghesti[persian_numbers]', $s['persian_numbers'], 'نمایش اعداد به فارسی'); ?><br>
                                <?php self::switch_field('ghesti[show_on_shop]', $s['show_on_shop'], 'نمایش بج قسطی در آرشیو محصولات (فروشگاه، دسته‌ها و جستجو)'); ?>
                            </td></tr>
                        </table>
                    </div>
                </section>

                <!-- تب کلی -->
                <section class="ghesti-panel" data-ghesti-panel="general">
                    <div class="ghesti-card">
                        <h2>تنظیمات کلی</h2>
                        <?php self::switch_field('ghesti[enabled]', $s['enabled'], 'فعال بودن افزونه'); ?>
                        <p class="description" style="margin-top:14px">برای محصولات متغیر، مبلغ قسط با انتخاب گزینه‌ها (رنگ، سایز و…) خودکار و زنده به‌روز می‌شود.</p>
                    </div>
                </section>

                <div class="ghesti-savebar">
                    <span>بعد از هر تغییر، ذخیره کنید.</span>
                    <?php submit_button('💾 ذخیره تنظیمات', 'primary', 'submit', false); ?>
                </div>
            </form>
            <p class="ghesti-foot">ساخته‌شده توسط <a href="https://davoodinia.ir" target="_blank" rel="noopener">علیرضا داوودینیا — Davoodinia.ir</a></p>
        </div>
        <?php
    }
}
