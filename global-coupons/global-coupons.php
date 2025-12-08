<?php
/**
 * Plugin Name: Global Coupons for Woocommerce
 * Description: Create smart, personalized WooCommerce coupons that appear automatically in each customer’s My Account page.
 * Version: 1.4.0
 * Author: Mr.Ebabi
 * Author URI: https://github.com/MrEbabi
 * License: GPL2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: global-coupons-for-woocommerce
 * WC requires at least: 2.5
 * WC tested up to: 10.3.6
 * WC HPOS compatible: yes
 * WC Blocks: yes
 */

defined('ABSPATH') || exit;

if (!defined('GLOBAL_COUPONS_VERSION')) define('GLOBAL_COUPONS_VERSION', '1.4.0');
if (!defined('GLOBAL_COUPONS_PLUGIN_FILE')) define('GLOBAL_COUPONS_PLUGIN_FILE', __FILE__);
if (!defined('GLOBAL_COUPONS_PLUGIN_PATH')) define('GLOBAL_COUPONS_PLUGIN_PATH', plugin_dir_path(__FILE__));
if (!defined('GLOBAL_COUPONS_PLUGIN_URL')) define('GLOBAL_COUPONS_PLUGIN_URL', plugin_dir_url(__FILE__));

add_action('before_woocommerce_init', function () {
    if (class_exists('\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            __FILE__,
            true
        );
    }
});

function global_coupons_require_woocommerce()
{
    if (!is_admin() || !current_user_can('activate_plugins')) return;
    if (!function_exists('is_plugin_active')) require_once ABSPATH . 'wp-admin/includes/plugin.php';
    if (!is_plugin_active('woocommerce/woocommerce.php')) {
        add_action('admin_notices', function () {
            echo '<div class="error"><p>Global Coupons for WooCommerce requires WooCommerce to be installed and active.</p></div>';
        });
        deactivate_plugins(plugin_basename(__FILE__));
        if (isset($_GET['activate'])) unset($_GET['activate']);
    }
}

add_action('admin_init', 'global_coupons_require_woocommerce');

add_action('admin_init', function () {
    wp_enqueue_style('global-coupons-admin', GLOBAL_COUPONS_PLUGIN_URL . 'css/global-coupons.css', [], GLOBAL_COUPONS_VERSION);
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('global-coupons-user', GLOBAL_COUPONS_PLUGIN_URL . 'css/global-coupons.css', [], GLOBAL_COUPONS_VERSION);
});

if (!class_exists('GlobalCoupons')) {
    class GlobalCoupons
    {
        public function __construct()
        {
            add_filter(
                'plugin_action_links_' . plugin_basename(GLOBAL_COUPONS_PLUGIN_FILE),
                function ($links) {
                    $links[] = '<a href="' . esc_url(admin_url('admin.php?page=global-coupons-admin-page')) . '">Settings</a>';
                    return $links;
                }
            );

            require_once GLOBAL_COUPONS_PLUGIN_PATH . 'core/global-coupon-helper.php';
            require_once GLOBAL_COUPONS_PLUGIN_PATH . 'core/global-coupon-operations.php';
            require_once GLOBAL_COUPONS_PLUGIN_PATH . 'core/global-coupon-readme.php';
            require_once GLOBAL_COUPONS_PLUGIN_PATH . 'core/global-coupon-admin.php';
            require_once GLOBAL_COUPONS_PLUGIN_PATH . 'core/global-coupon-my-account.php';
            require_once GLOBAL_COUPONS_PLUGIN_PATH . 'core/global-coupon-reports.php';
        }
    }
}

function global_coupons_init_plugin()
{
    global $globalCoupons;
    $globalCoupons = new GlobalCoupons();
}

add_action('plugins_loaded', 'global_coupons_init_plugin');

function global_coupons_activate()
{
}

register_activation_hook(__FILE__, 'global_coupons_activate');
