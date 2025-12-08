<?php

function global_coupons_reports()
{
    $coupons = global_coupons_get_all_global_coupons();
    $orders = global_coupons_get_all_orders();

    ob_start();

    echo "<div class='reports-active'>";
    echo "<h1>" . esc_html__('Activation Report of Global Coupons', 'global-coupons-for-woocommerce') . "</h1>";
    echo "<table id='admins'>";
    echo "<tr>
            <th>Coupon Code</th>
            <th>Coupon Type</th>
            <th>Coupon Amount</th>
            <th>Global Operation</th>
            <th>Total Activations</th>
            <th>Used Amount</th>
            <th>Live Activations</th>
          </tr>";

    foreach ($coupons as $coupon) {

        $coupon_id = $coupon->ID;
        $coupon_name = $coupon->post_title;
        $coupon_amount = $coupon->coupon_amount;
        $coupon_description = $coupon->post_excerpt;

        $coupon_type = ($coupon->discount_type === "fixed_cart")
            ? "Fixed Cart Discount"
            : "Percentage Discount";

        $total_used = global_coupons_get_all_used($coupon);
        $live_activations = global_coupons_get_all_active($coupon);
        $total_activations = $total_used + $live_activations;

        $amount_display = $coupon_type === "Percentage Discount"
            ? esc_html($coupon_amount) . "%"
            : get_woocommerce_currency_symbol() . esc_html($coupon_amount);

        echo "<tr>
                <td>" . esc_html($coupon_name) . "</td>
                <td>" . esc_html($coupon_type) . "</td>
                <td>" . esc_html($amount_display) . "</td>
                <td>" . esc_html($coupon_description) . "</td>
                <td>" . esc_html($total_activations) . "</td>
                <td>" . esc_html($total_used) . "</td>
                <td>" . esc_html($live_activations) . "</td>
              </tr>";
    }

    echo "</table>";
    echo "</div>";

    echo "<div class='reports-orders'>";
    echo "<h1>" . esc_html__('Order Report of Global Coupons', 'global-coupons-for-woocommerce') . "</h1>";
    echo "<table id='admins'>";
    echo "<tr>
            <th>Order</th>
            <th>Order Date</th>
            <th>Order Status</th>
            <th>Total</th>
            <th>Discount</th>
            <th>Used Global Coupon</th>
          </tr>";

    foreach ($orders as $order_obj) {

        $order = wc_get_order($order_obj->ID);
        if (!$order) {
            continue;
        }

        $order_id = $order->get_id();
        $order_date = $order->get_date_created() ? $order->get_date_created()->date('Y-m-d') : '';
        $order_status = ucfirst($order->get_status());
        $order_discount = floatval($order->get_discount_total());
        $order_total = floatval($order->get_total()) + $order_discount;
        $used_coupons = $order->get_used_coupons();

        if (empty($used_coupons)) {
            continue;
        }

        $used_coupon = $used_coupons[0];

        if ($order_discount > 0 && stripos($used_coupon, 'gc_') === 0) {
            echo "<tr>
                    <td>" . esc_html($order_id) . "</td>
                    <td>" . esc_html($order_date) . "</td>
                    <td>" . esc_html($order_status) . "</td>
                    <td>" . get_woocommerce_currency_symbol() . " " . esc_html($order_total) . "</td>
                    <td>" . get_woocommerce_currency_symbol() . " " . esc_html($order_discount) . "</td>
                    <td>" . esc_html(strtoupper($used_coupon)) . "</td>
                  </tr>";
        }
    }

    echo "</table>";
    echo "</div>";

    return wp_kses_post(ob_get_clean());
}

?>
