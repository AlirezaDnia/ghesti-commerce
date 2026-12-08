<?php
if (!defined('ABSPATH')) { exit; }

class Ghesti_Frontend {

    public static function init(): void {
        add_action('wp_enqueue_scripts', [__CLASS__, 'assets']);
        add_shortcode('ghesti_commerce', [__CLASS__, 'shortcode']);

        $s = Ghesti_Settings::get();
        if (empty($s['enabled'])) { return; }

        switch ($s['position']) {
            case 'under_title':
                add_action('woocommerce_single_product_summary', [__CLASS__, 'render'], 6);
                break;
            case 'under_short_desc':
                add_action('woocommerce_single_product_summary', [__CLASS__, 'render'], 21);
                break;
            case 'under_add_to_cart':
                add_action('woocommerce_single_product_summary', [__CLASS__, 'render'], 31);
                break;
            case 'shop_loop':
            case 'manual':
                break;
            case 'under_price':
            default:
                add_action('woocommerce_single_product_summary', [__CLASS__, 'render'], 11);
                break;
        }
        if (!empty($s['show_on_shop']) || $s['position'] === 'shop_loop') {
            add_action('woocommerce_after_shop_loop_item_title', [__CLASS__, 'render_loop'], 11);
        }
    }

    /**
     * پوشه ماندگار فایل‌های دستی (لوگو و فونت) داخل uploads —
     * وردپرس هنگام آپدیت افزونه پوشه uploads را دست نمی‌زند، پس این فایل‌ها
     * برخلاف assets افزونه، با هر آپدیت پاک نمی‌شوند.
     * مسیر: wp-content/uploads/ghesti-commerce/images/ و …/font/
     */
    public static function uploads_dir(): string {
        $up = wp_upload_dir();
        return trailingslashit($up['basedir']) . 'ghesti-commerce/';
    }

    public static function uploads_url(): string {
        $up = wp_upload_dir();
        return trailingslashit($up['baseurl']) . 'ghesti-commerce/';
    }

    /**
     * اگر لوگو یا فونتی دستی داخل assets افزونه بود، یک‌بار به uploads کپی
     * می‌شود تا با آپدیت بعدی پاک نشود. فایل‌هایی که در uploads هستند،
     * هرگز رونویسی نمی‌شوند (اولویت با نسخه uploads است).
     *
     * بعد از کپی موفق، نسخه داخل پوشه افزونه حذف می‌شود: فایل‌هایی که دستی
     * (مثلاً با فایل‌منیجر هاست، با مالکیت کاربر دیگر) داخل پوشه افزونه
     * گذاشته شوند، آپدیت بعدی وردپرس را خراب می‌کنند چون وردپرس نمی‌تواند
     * آن‌ها را رونویسی/حذف کند. با این پاک‌سازی، داخل پوشه افزونه دیگر
     * هیچ فایلی با مالکیت متفاوت نمی‌ماند و آپدیت‌های بعدی بی‌مشکل انجام
     * می‌شوند. نتیجه کار (کپی‌شده/حذف‌شده/ناموفق) برگردانده می‌شود.
     */
    public static function maybe_migrate_assets(): array {
        static $done = null;
        if ($done !== null) { return $done; }
        $result = ['copied' => [], 'deleted' => [], 'failed' => []];
        $pairs = [
            ['assets/images/', 'images/'],
            ['assets/font/', 'font/'],
        ];
        foreach ($pairs as [$src_rel, $dst_rel]) {
            $src = GHESTI_DIR . $src_rel;
            if (!is_dir($src)) { continue; }
            $dst = self::uploads_dir() . $dst_rel;
            if (!wp_mkdir_p($dst)) { continue; }
            foreach ((array) scandir($src) as $file) {
                if ($file === '.' || $file === '..' || $file === 'README.txt') { continue; }
                $src_file = $src . $file;
                $dst_file = $dst . $file;
                if (!is_file($src_file)) { continue; }
                if (!file_exists($dst_file)) {
                    if (@copy($src_file, $dst_file)) {
                        $result['copied'][] = $file;
                    } else {
                        $result['failed'][] = $file;
                        continue;
                    }
                }
                // نسخه امن در uploads هست؛ نسخه داخل پوشه افزونه را پاک کن
                // تا آپدیت بعدی وردپرس سر فایل‌های دستی گیر نکند.
                if (@unlink($src_file)) {
                    $result['deleted'][] = $file;
                } else {
                    $result['failed'][] = $file;
                }
            }
        }
        $done = $result;
        return $result;
    }

    /** محل لوگوی یک سرویس: 'uploads' (امن) | 'assets' (داخل پوشه افزونه) | '' (پیدا نشد). */
    public static function logo_location(string $key): string {
        if ($key === 'shop') { return 'site'; }
        if (self::find_logo_in_dir(self::uploads_dir() . 'images/', self::uploads_url() . 'images/', $key) !== '') {
            return 'uploads';
        }
        if (self::find_logo_in_dir(GHESTI_DIR . 'assets/images/', GHESTI_URL . 'assets/images/', $key) !== '') {
            return 'assets';
        }
        return '';
    }

    /** محل فونت وزیرمتن: 'uploads' (امن) | 'assets' (داخل پوشه افزونه) | '' (پیدا نشد). */
    public static function font_location(): string {
        foreach ([
            [self::uploads_dir() . 'font/', 'uploads'],
            [GHESTI_DIR . 'assets/font/', 'assets'],
        ] as [$dir, $where]) {
            if (!is_dir($dir)) { continue; }
            foreach ((array) scandir($dir) as $file) {
                if (preg_match('/^vazirmatn.*\.(ttf|woff2?)$/i', (string) $file)) {
                    return $where;
                }
            }
        }
        return '';
    }

    /** فایل لوگوی سرویس را در یک پوشه پیدا می‌کند (بدون حساسیت به بزرگی/کوچکی حروف). */
    private static function find_logo_in_dir(string $dir, string $url_base, string $key): string {
        if (!is_dir($dir)) { return ''; }
        foreach ((array) scandir($dir) as $file) {
            $info = pathinfo((string) $file);
            if (!isset($info['filename'], $info['extension'])) { continue; }
            if (strtolower($info['filename']) === $key &&
                in_array(strtolower($info['extension']), ['png', 'jpg', 'jpeg', 'webp', 'svg', 'gif'], true)) {
                return $url_base . $file;
            }
        }
        return '';
    }

    /** فونت وزیرمتن را اول در uploads و بعد در assets پیدا می‌کند. */
    private static function find_font(): string {
        foreach ([
            [self::uploads_dir() . 'font/', self::uploads_url() . 'font/'],
            [GHESTI_DIR . 'assets/font/', GHESTI_URL . 'assets/font/'],
        ] as [$dir, $url_base]) {
            if (!is_dir($dir)) { continue; }
            foreach ((array) scandir($dir) as $file) {
                if (preg_match('/^vazirmatn.*\.(ttf|woff2?)$/i', (string) $file)) {
                    return $url_base . $file;
                }
            }
        }
        return '';
    }

    /** اگر فایل فونت وزیرمتن (اول در uploads، بعد در assets) بود، همان خوانده و استفاده می‌شود. */
    public static function font_face_css(): string {
        $url = self::find_font();
        if ($url === '') { return ''; }
        $lower = strtolower($url);
        $format = (substr($lower, -6) === '.woff2') ? 'woff2' : ((substr($lower, -5) === '.woff') ? 'woff' : 'truetype');
        return "@font-face{font-family:'Vazirmatn';src:url('" . esc_url($url) . "') format('" . $format . "');font-weight:100 900;font-display:swap;}";
    }

    public static function assets(): void {
        if (!is_product() && !is_shop() && !is_product_category() && !is_product_tag()) { return; }
        wp_enqueue_style('ghesti-front', GHESTI_URL . 'assets/css/front.css', [], GHESTI_VERSION);
        $font = self::font_face_css();
        if ($font !== '') { wp_add_inline_style('ghesti-front', $font); }
        wp_enqueue_script('ghesti-front', GHESTI_URL . 'assets/js/front.js', [], GHESTI_VERSION, true);
    }

    private static function active_providers(float $price, array $s): array {
        $catalog = Ghesti_Settings::providers_catalog();
        $out = [];
        foreach ($s['providers'] as $key => $p) {
            if (empty($p['enabled']) || !isset($catalog[$key])) { continue; }
            if ($p['min_amount'] > 0 && $price < $p['min_amount']) { continue; }
            $total = $price * (1 + ((float)$p['fee']) / 100);
            $per = $total / max(1, (int)$p['installments']);
            if (!empty($s['rounding'])) {
                $per = ceil($per / $s['rounding']) * $s['rounding'];
            }
            $out[$key] = array_merge($catalog[$key], $p, ['per_installment' => $per]);
        }
        return $out;
    }

    /**
     * مبلغ قسط به‌صورت متن خالص ساخته می‌شود (نه روی HTML خروجی wc_price)
     * تا تبدیل ارقام فارسی، کدهای entity نماد «تومان» را خراب نکند.
     */
    private static function format_money(float $amount, array $s): string {
        $decimals = function_exists('wc_get_price_decimals') ? wc_get_price_decimals() : 0;
        $num = number_format($amount, $decimals, '.', ',');
        if (!empty($s['persian_numbers'])) {
            $num = strtr($num, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹',','=>'٬']);
        }
        $symbol = function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : '';
        $symbol = html_entity_decode((string)$symbol, ENT_QUOTES, 'UTF-8');
        // در متن قسطی کامرس واحد پول همیشه جلوی عدد می‌آید: «۲۷۵٬۰۰۰ تومان»
        // (واحد از ووکامرس گرفته می‌شود: تومان، ریال یا هر ارز دیگر)
        $text = $symbol !== '' ? $num . ' ' . $symbol : $num;
        return '<span class="woocommerce-Price-amount amount"><bdi>' . esc_html($text) . '</bdi></span>';
    }

    private static function fa_num($value, array $s): string {
        $str = (string)$value;
        if (!empty($s['persian_numbers'])) {
            $str = strtr($str, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);
        }
        return $str;
    }

    /**
     * لوگو: اول فایل دستی در wp-content/uploads/ghesti-commerce/images/
     * (با آپدیت افزونه پاک نمی‌شود)، بعد فایل دستی در assets/images افزونه:
     * snapppay.png / digipay.png / torobpay.png / azkivam.png
     * (پسوندهای png, jpg, jpeg, webp, svg پشتیبانی می‌شوند؛ به حروف
     * بزرگ/کوچک اسم فایل حساس نیست — SnappPay.PNG هم پیدا می‌شود.)
     * اگر هیچ‌کدام نبود، فقط نام سرویس با رنگ برندش نمایش داده می‌شود.
     */
    public static function logo_url(string $key, array $provider_settings = []): string {
        // «اقساط مستقیم فروشگاه»: اول لوگوی خود سایت
        if ($key === 'shop') {
            $custom_logo_id = (int) get_theme_mod('custom_logo');
            if ($custom_logo_id) {
                $url = wp_get_attachment_image_url($custom_logo_id, 'full');
                if ($url) { return esc_url($url); }
            }
            $icon = get_site_icon_url(192);
            if ($icon) { return esc_url($icon); }
        }
        // لوگوی ثابت هر سرویس — اول از uploads (ماندگار)، بعد از assets (سازگار با قبل)
        $url = self::find_logo_in_dir(self::uploads_dir() . 'images/', self::uploads_url() . 'images/', $key);
        if ($url !== '') { return $url; }
        return self::find_logo_in_dir(GHESTI_DIR . 'assets/images/', GHESTI_URL . 'assets/images/', $key);
    }

    private static function logo_html(string $key, array $p, string $class): string {
        $url = self::logo_url($key, $p);
        if ($url !== '') {
            return '<img class="' . esc_attr($class) . '" src="' . esc_url($url) . '" alt="' . esc_attr($p['name']) . '" loading="lazy">';
        }
        $label = $p['name'];
        if ($key === 'shop') {
            $site_name = get_bloginfo('name');
            if (is_string($site_name) && $site_name !== '') { $label = $site_name; }
        }
        return '<span class="' . esc_attr($class) . ' ghesti-logo-text" style="color:' . esc_attr($p['dark']) . '">' . esc_html($label) . '</span>';
    }

    public static function shortcode(): string {
        ob_start();
        self::render();
        return (string)ob_get_clean();
    }

    public static function render(): void {
        global $product;
        if (!$product instanceof WC_Product) { return; }
        $s = Ghesti_Settings::get();
        if (empty($s['enabled'])) { return; }

        $is_variable = $product->is_type('variable');
        $price = (float)$product->get_price();
        if ($is_variable) { $price = (float)$product->get_variation_price('min', true); }
        if ($price <= 0) { return; }
        $providers = self::active_providers($price, $s);
        if (!$providers) { return; }

        $template = in_array($s['template'], ['horizontal', 'square'], true) ? $s['template'] : 'horizontal';
        $js_providers = [];
        foreach ($providers as $key => $p) {
            $js_providers[$key] = ['installments' => (int)$p['installments'], 'fee' => (float)$p['fee']];
        }
        $data_attrs = sprintf(
            'data-ghesti data-variable="%s" data-rounding="%d" data-persian="%s" data-currency-decimals="%d" data-currency-symbol="%s"',
            $is_variable ? '1' : '0',
            (int)$s['rounding'],
            !empty($s['persian_numbers']) ? '1' : '0',
            wc_get_price_decimals(),
            esc_attr(html_entity_decode((string)get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8'))
        );
        echo '<div class="ghesti-box ghesti-tpl-' . esc_attr($template) . '" ' . $data_attrs .
             ' data-providers="' . esc_attr(wp_json_encode($js_providers)) . '">';
        if ($template === 'square') {
            self::tpl_square($providers, $s, $is_variable);
        } else {
            self::tpl_horizontal($providers, $s, $is_variable);
        }
        echo '</div>';
    }

    /** متن یگانهٔ باکس: «در X قسط Y بخرید» — بدون هیچ متن اضافه. */
    private static function buy_text(array $p, array $s, bool $is_variable): string {
        $n = max(1, (int)$p['installments']);
        return 'در ' . self::fa_num($n, $s) . ' قسط ';
    }

    /** افقی: بک خاکستری کمرنگ، لوگو سمت راست، کنارش همان یک جمله. */
    private static function tpl_horizontal(array $providers, array $s, bool $is_variable): void {
        foreach ($providers as $key => $p):
        ?>
        <div class="ghesti-row" data-ghesti-panel="<?php echo esc_attr($key); ?>" style="--dark:<?php echo esc_attr($p['dark']); ?>">
            <?php echo self::logo_html($key, $p, 'ghesti-logo'); ?>
            <span class="ghesti-text"><?php echo esc_html(self::buy_text($p, $s, $is_variable)); ?><strong data-ghesti-amount="<?php echo esc_attr($key); ?>"><?php echo self::format_money($p['per_installment'], $s); ?></strong> بخرید</span>
        </div>
        <?php endforeach;
    }

    /** مربعی: همان باکس خاکستری، منتها لوگو بالا و جمله زیرش، وسط‌چین. */
    private static function tpl_square(array $providers, array $s, bool $is_variable): void {
        echo '<div class="ghesti-square-row">';
        foreach ($providers as $key => $p):
        ?>
        <div class="ghesti-square" data-ghesti-panel="<?php echo esc_attr($key); ?>" style="--dark:<?php echo esc_attr($p['dark']); ?>">
            <?php echo self::logo_html($key, $p, 'ghesti-logo ghesti-logo-sq'); ?>
            <span class="ghesti-text"><?php echo esc_html(self::buy_text($p, $s, $is_variable)); ?><strong data-ghesti-amount="<?php echo esc_attr($key); ?>"><?php echo self::format_money($p['per_installment'], $s); ?></strong> بخرید</span>
        </div>
        <?php endforeach;
        echo '</div>';
    }

    public static function render_loop(): void {
        global $product;
        if (!$product instanceof WC_Product) { return; }
        $s = Ghesti_Settings::get();
        if (empty($s['enabled'])) { return; }
        if (empty($s['show_on_shop']) && ($s['position'] ?? '') !== 'shop_loop') { return; }
        $price = (float)$product->get_price();
        if ($product->is_type('variable')) { $price = (float)$product->get_variation_price('min', true); }
        if ($price <= 0) { return; }
        $providers = self::active_providers($price, $s);
        if (!$providers) { return; }
        $key = array_key_first($providers);
        $p = $providers[$key];
        echo '<span class="ghesti-loop-badge">' . self::logo_html($key, $p, 'ghesti-logo ghesti-logo-badge') .
             '<span>در ' . esc_html(self::fa_num($p['installments'], $s)) . ' قسط ' .
             self::format_money($p['per_installment'], $s) . ' بخرید</span></span>';
    }
}
