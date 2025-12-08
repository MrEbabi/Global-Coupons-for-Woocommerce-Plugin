<?php

function global_coupons_default_settings()
{
    if (get_option('global_coupons')) {
        return;
    }

    add_option('global_coupons', array(
        'coupon_code' => 'Coupon Code',
        'coupon_type' => 'Coupon Type',
        'coupon_amount' => 'Coupon Amount',
        'coupon_restriction' => 'Comment/Condition',
        'coupon_status' => 'Status',
        'coupon_apply' => 'Apply Coupon',
        'fixed_cart' => 'Fixed Cart Discount',
        'percentage' => 'Percentage Cart Discount',
        'active' => 'Active',
        'inactive' => 'Inactive',
        'used' => 'Used',
        'empty_cart' => 'Empty Cart',
        'th_text' => 'white',
        'th_bg' => '#4CAF50',
        'first_order' => 'Discount For First Order',
        'number_of_orders' => 'Required number of orders',
        'amount_of_orders' => 'Total amount of orders',
        'special_for_you' => 'Special Discount For You',
        'number_of_reviews' => 'Required number of reviews',
        'date_interval' => 'Available Between',
        'years_of_membership' => 'Required years of membership',
        'no_coupons_found' => 'No Global Coupons Found',
        'you_have' => 'You Have',
        'currently_orders' => 'Number of Orders',
        'currently_reviews' => 'Number of Reviews',
        'currently_amount' => 'Amount of Orders',
        'currently_years' => 'Years of Membership',
    ));
}

function global_coupons_menu_tab_names()
{
    if (get_option('global_coupons_menu')) {
        return;
    }

    add_option('global_coupons_menu', array(
        'dashboard_1' => __('Dashboard', 'woocommerce'),
        'coupons_2' => __('Coupons', 'woocommerce'),
        'orders_3' => __('Orders', 'woocommerce'),
        'address_4' => __('Addresses', 'woocommerce'),
        'account_5' => __('Account Details', 'woocommerce'),
        'logout_6' => __('Logout', 'woocommerce'),
    ));
}

function global_coupons_get_all_global_coupons()
{
    return get_posts(array(
        's' => 'GC',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'asc',
        'post_type' => 'shop_coupon',
        'post_status' => 'publish',
    ));
}

function global_coupons_count_all_global_coupons()
{
    return count(global_coupons_get_all_global_coupons());
}

function global_coupons_get_all_categories()
{
    return get_terms(array(
        'taxonomy' => 'product_cat',
        'hide_empty' => false,
        'orderby' => 'name',
        'order' => 'ASC',
    ));
}

function global_coupons_get_all_products()
{
    return wc_get_products(array(
        'limit' => -1,
        'status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC',
    ));
}

function global_coupons_get_number_of_orders()
{
    return wc_get_customer_order_count(get_current_user_id());
}

function global_coupons_get_number_of_reviews()
{
    return count(get_comments(array('user_id' => get_current_user_id())));
}

function global_coupons_get_amount_of_orders()
{
    $orders = wc_get_orders(array(
        'customer_id' => get_current_user_id(),
        'status' => array('wc-processing', 'wc-completed'),
        'limit' => -1,
    ));

    $total = 0;

    foreach ($orders as $order) {
        $total += floatval($order->get_total());
    }

    return $total;
}

function global_coupons_get_all_users()
{
    return get_users(array('fields' => array('ID', 'user_email')));
}

function global_coupons_get_all_orders()
{
    return wc_get_orders(array(
        'limit' => -1,
        'status' => array('completed', 'pending', 'processing'),
    ));
}

function global_coupons_get_all_active($coupon)
{
    $count = 0;
    $allowed = isset($coupon->customer_email) ? (array)$coupon->customer_email : array();

    foreach (global_coupons_get_all_users() as $user) {
        if (in_array($user->user_email, $allowed, true)) {
            $count++;
        }
    }

    return $count;
}

function global_coupons_get_all_used($coupon)
{
    $count = 0;

    foreach (global_coupons_get_all_orders() as $order) {
        $coupons = $order->get_used_coupons();
        if (empty($coupons)) {
            continue;
        }

        $first = strtoupper($coupons[0]);
        $title = strtoupper($coupon->post_title);

        if ($order->get_discount_total() > 0 && $first === $title) {
            $count++;
        }
    }

    return $count;
}

function global_coupons_get_customer_used($coupon)
{
    $orders = wc_get_orders(array(
        'customer_id' => get_current_user_id(),
        'limit' => -1,
    ));

    foreach ($orders as $order) {
        $coupons = $order->get_used_coupons();
        if (empty($coupons)) {
            continue;
        }

        if (
            $order->get_discount_total() > 0 &&
            strtoupper($coupons[0]) === strtoupper($coupon->post_title)
        ) {
            return true;
        }
    }

    return false;
}

function global_coupons_check_email_inputs($input)
{
    $emails = array_map('trim', explode(',', $input));

    foreach ($emails as $email) {
        if (!is_email($email)) {
            return false;
        }
    }

    return true;
}

function global_coupons_check_date_inputs($input)
{
    if (strlen($input) !== 21) {
        return false;
    }

    $parts = explode('-', $input);
    if (count($parts) !== 2) {
        return false;
    }

    $start = explode('.', $parts[0]);
    $end = explode('.', $parts[1]);

    if (count($start) !== 3 || count($end) !== 3) {
        return false;
    }

    list($sd, $sm, $sy) = $start;
    list($ed, $em, $ey) = $end;

    if (!checkdate(intval($sm), intval($sd), intval($sy))) {
        return false;
    }

    if (!checkdate(intval($em), intval($ed), intval($ey))) {
        return false;
    }

    return true;
}

?>
