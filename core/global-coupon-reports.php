<?php
defined('ABSPATH') || exit;

function global_coupons_reports()
{
    $page = isset($_GET['gc_report_page']) && is_scalar($_GET['gc_report_page']) ? max(1, absint($_GET['gc_report_page'])) : 1;
    $orders = wc_get_orders(array('limit' => 25, 'page' => $page, 'paginate' => true, 'orderby' => 'date', 'order' => 'DESC'));
    ob_start();
    echo '<h1>' . esc_html__('Coupon reports', 'global-coupons-for-woocommerce') . '</h1><p>' . esc_html__('Usage counts come from WooCommerce. Eligibility is checked per customer when an offer is viewed or used; no store-wide customer scan runs here.', 'global-coupons-for-woocommerce') . '</p>';
    echo '<div class="gc-table-scroll"><table class="widefat striped"><thead><tr><th scope="col">' . esc_html__('Coupon', 'global-coupons-for-woocommerce') . '</th><th scope="col">' . esc_html__('Rule', 'global-coupons-for-woocommerce') . '</th><th scope="col">' . esc_html__('Uses', 'global-coupons-for-woocommerce') . '</th></tr></thead><tbody>';
    foreach (global_coupons_get_all_global_coupons() as $coupon) {
        echo '<tr><td>' . esc_html($coupon->get_code()) . '</td><td>' . esc_html(global_coupons_rule_summary($coupon)) . '</td><td>' . esc_html($coupon->get_usage_count()) . '</td></tr>';
    }
    echo '</tbody></table></div><h2>' . esc_html__('Recent orders', 'global-coupons-for-woocommerce') . '</h2><p>' . esc_html__('Showing 25 orders per page, including orders without global coupons. Discount totals include all coupons on the order.', 'global-coupons-for-woocommerce') . '</p><div class="gc-table-scroll"><table class="widefat striped"><thead><tr>';
    foreach (array(__('Order', 'global-coupons-for-woocommerce'), __('Date', 'global-coupons-for-woocommerce'), __('Status', 'global-coupons-for-woocommerce'), __('Total', 'global-coupons-for-woocommerce'), __('Discount', 'global-coupons-for-woocommerce'), __('Global coupons', 'global-coupons-for-woocommerce')) as $label) {
        echo '<th scope="col">' . esc_html($label) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($orders->orders as $order) {
        $codes = array_filter($order->get_coupon_codes(), function ($code) { return stripos($code, 'gc_') === 0; });
        echo '<tr><td><a href="' . esc_url($order->get_edit_order_url()) . '">' . esc_html($order->get_order_number()) . '</a></td><td>' . esc_html($order->get_date_created() ? $order->get_date_created()->date_i18n(get_option('date_format')) : '') . '</td><td>' . esc_html(wc_get_order_status_name($order->get_status())) . '</td><td>' . wp_kses_post(wc_price($order->get_total(), array('currency' => $order->get_currency()))) . '</td><td>' . wp_kses_post(wc_price($order->get_discount_total(), array('currency' => $order->get_currency()))) . '</td><td>' . esc_html(implode(', ', $codes)) . '</td></tr>';
    }
    if (!$orders->orders) {
        echo '<tr><td colspan="6">' . esc_html__('No orders found.', 'global-coupons-for-woocommerce') . '</td></tr>';
    }
    echo '</tbody></table></div>';
    $links = paginate_links(array('base' => add_query_arg('gc_report_page', '%#%'), 'format' => '', 'current' => $page, 'total' => max(1, $orders->max_num_pages)));
    if ($links) {
        echo wp_kses_post($links);
    }
    return ob_get_clean();
}
