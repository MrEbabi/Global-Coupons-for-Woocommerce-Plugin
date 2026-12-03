<?php
/**
 * Plugin Name: Global Coupons for WooCommerce
 * Description: Show personal coupons in WooCommerce My Account. Create first-order and loyalty offers in one form.
 * Version: 1.5.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Mr.Ebabi
 * Author URI: https://github.com/MrEbabi
 * License: GPL2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: global-coupons-for-woocommerce
 * Domain Path: /languages
 * WC requires at least: 6.2
 * WC tested up to: 11.3.0
 */
defined('ABSPATH') || exit;

define('GLOBAL_COUPONS_VERSION', '1.5.0');
define('GLOBAL_COUPONS_PLUGIN_FILE', __FILE__);
define('GLOBAL_COUPONS_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('GLOBAL_COUPONS_PLUGIN_URL', plugin_dir_url(__FILE__));

add_action('before_woocommerce_init', function () {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

function global_coupons_enqueue_style()
{
    wp_enqueue_style('global-coupons', GLOBAL_COUPONS_PLUGIN_URL . 'css/global-coupons.css', array(), GLOBAL_COUPONS_VERSION);
}

add_action('admin_enqueue_scripts', function ($hook) {
    if (strpos($hook, 'global-coupons-admin') !== false) {
        global_coupons_enqueue_style();
        wp_enqueue_script('global-coupons-admin', GLOBAL_COUPONS_PLUGIN_URL . 'js/global-coupons-admin.js', array(), GLOBAL_COUPONS_VERSION, true);
    }
});

add_action('wp_enqueue_scripts', function () {
    global $post;
    if ((function_exists('is_account_page') && is_account_page()) || ($post && has_shortcode($post->post_content, 'my-account-global-coupons'))) {
        global_coupons_enqueue_style();
    }
});

function global_coupons_init_plugin()
{
    if (!class_exists('WooCommerce') || !defined('WC_VERSION') || version_compare(WC_VERSION, '6.2', '<')) {
        add_action('admin_notices', function () {
            echo '<div class="notice notice-error"><p>' . esc_html__('Global Coupons requires WooCommerce 6.2 or later to be installed and active.', 'global-coupons-for-woocommerce') . '</p></div>';
        });
        return;
    }
    foreach (array('helper', 'rules', 'operations', 'readme', 'admin', 'my-account', 'reports') as $file) {
        require_once GLOBAL_COUPONS_PLUGIN_PATH . 'core/global-coupon-' . $file . '.php';
    }
    add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
        $links[] = '<a href="' . esc_url(admin_url('admin.php?page=global-coupons-admin-page')) . '">' . esc_html__('Manage coupons', 'global-coupons-for-woocommerce') . '</a>';
        return $links;
    });
}
add_action('plugins_loaded', 'global_coupons_init_plugin');

add_action('init', function () {
    load_plugin_textdomain('global-coupons-for-woocommerce', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

function global_coupons_activate()
{
    add_rewrite_endpoint('my-global-coupons', EP_ROOT | EP_PAGES);
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'global_coupons_activate');

function global_coupons_deactivate()
{
    global $wp_rewrite;
    foreach ($wp_rewrite->endpoints as $key => $endpoint) {
        if ($endpoint[1] === 'my-global-coupons') {
            unset($wp_rewrite->endpoints[$key]);
        }
    }
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'global_coupons_deactivate');
