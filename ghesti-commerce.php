<?php
/**
 * Plugin Name:       قسطی کامرس | Ghesti Commerce
 * Plugin URI:        https://davoodinia.ir/ghesti-commerce/
 * Description:       نمایش زیبا و حرفه‌ای قیمت اقساطی محصولات ووکامرس با اسنپ‌پی، دیجی‌پی، ترب‌پی و… — محاسبه خودکار مبلغ هر قسط در صفحه محصول.
 * Version:           1.0.0
 * Author:            Alireza Davoodinia
 * Author URI:        https://davoodinia.ir
 * Text Domain:       ghesti-commerce
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * WC requires at least: 6.0
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) { exit; }

define('GHESTI_VERSION', '1.0.0');
define('GHESTI_FILE', __FILE__);
define('GHESTI_DIR', plugin_dir_path(__FILE__));
define('GHESTI_URL', plugin_dir_url(__FILE__));

require_once GHESTI_DIR . 'includes/class-ghesti-settings.php';
require_once GHESTI_DIR . 'includes/class-ghesti-frontend.php';

register_activation_hook(__FILE__, static function () {
    if (!get_option('ghesti_commerce_settings')) {
        add_option('ghesti_commerce_settings', Ghesti_Settings::defaults());
    }
    Ghesti_Frontend::maybe_migrate_assets();
});

add_action('plugins_loaded', static function () {
    Ghesti_Settings::init();
    if (class_exists('WooCommerce')) {
        Ghesti_Frontend::init();
        // اگر لوگو/فونت دستی هنوز داخل assets افزونه بود، به uploads کپی می‌شود
        // تا با آپدیت بعدی افزونه پاک نشود (فقط فایل‌های جدید کپی می‌شوند).
        add_action('admin_init', ['Ghesti_Frontend', 'maybe_migrate_assets']);
    } else {
        add_action('admin_notices', static function () {
            echo '<div class="notice notice-warning"><p>' .
                esc_html__('قسطی کامرس برای کار کردن به ووکامرس نیاز دارد.', 'ghesti-commerce') .
                '</p></div>';
        });
    }
});
