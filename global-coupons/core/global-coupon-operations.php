<?php

function global_coupons_necessary_reviews($coupon_id, $count)
{
    $emails = array();

    foreach (global_coupons_get_all_users() as $user) {
        $reviews = get_comments(array('user_id' => $user->ID));
        if (count($reviews) >= intval($count)) {
            $emails[] = $user->user_email;
        }
    }

    update_post_meta($coupon_id, 'customer_email', $emails);
    wp_update_post(array(
        'ID' => $coupon_id,
        'post_excerpt' => "At least {$count} product review(s)"
    ));
}

function global_coupons_special_for_you($coupon_id, $email_string)
{
    $emails = array_filter(array_map('trim', explode(',', $email_string)));

    update_post_meta($coupon_id, 'customer_email', $emails);
    wp_update_post(array(
        'ID' => $coupon_id,
        'post_excerpt' => 'Special Discount For You'
    ));
}

function global_coupons_first_order($coupon_id)
{
    $emails = array();

    foreach (global_coupons_get_all_users() as $user) {
        $order_count = wc_get_customer_order_count($user->ID);
        if ($order_count === 0) {
            $emails[] = $user->user_email;
        }
    }

    update_post_meta($coupon_id, 'customer_email', $emails);
    wp_update_post(array(
        'ID' => $coupon_id,
        'post_excerpt' => 'Discount For First Order'
    ));
}

function global_coupons_activate_on_dates($coupon_id, $dates)
{
    $parts = explode('-', $dates);
    if (count($parts) !== 2) {
        return;
    }

    $start = DateTime::createFromFormat('d.m.Y', trim($parts[0]));
    $end = DateTime::createFromFormat('d.m.Y', trim($parts[1]));
    $today = new DateTime();

    $is_active = ($today >= $start && $today <= $end);

    $excerpt = "Available: {$start->format('d.m.Y')} - {$end->format('d.m.Y')}";

    if ($is_active) {
        update_post_meta($coupon_id, 'customer_email', '');
        update_post_meta($coupon_id, 'individual_use', 'yes');
    } else {
        $admin_email = get_option('admin_email');
        update_post_meta($coupon_id, 'customer_email', $admin_email);
        update_post_meta($coupon_id, 'individual_use', 'yes');
    }

    wp_update_post(array(
        'ID' => $coupon_id,
        'post_excerpt' => $excerpt
    ));
}

function global_coupons_number_of_orders($coupon_id, $required)
{
    $emails = array();

    foreach (global_coupons_get_all_users() as $user) {
        $count = wc_get_customer_order_count($user->ID);
        if ($count >= intval($required)) {
            $emails[] = $user->user_email;
        }
    }

    update_post_meta($coupon_id, 'customer_email', $emails);

    wp_update_post(array(
        'ID' => $coupon_id,
        'post_excerpt' => "Required number of orders: {$required}"
    ));
}

function global_coupons_amount_of_orders($coupon_id, $required_amount)
{
    $emails = array();

    foreach (global_coupons_get_all_users() as $user) {
        $orders = wc_get_orders(array(
            'customer_id' => $user->ID,
            'status' => array('wc-processing', 'wc-completed'),
            'limit' => -1
        ));

        $total = 0;
        foreach ($orders as $order) {
            $total += floatval($order->get_total());
        }

        if ($total >= floatval($required_amount)) {
            $emails[] = $user->user_email;
        }
    }

    update_post_meta($coupon_id, 'customer_email', $emails);

    wp_update_post(array(
        'ID' => $coupon_id,
        'post_excerpt' => "Total amount of orders: {$required_amount}"
    ));
}

function global_coupons_years_of_membership($coupon_id, $years)
{
    $emails = array();
    $years = intval($years);
    $today = new DateTime();

    foreach (global_coupons_get_all_users() as $user) {
        $registered = new DateTime($user->user_registered);
        $difference = $registered->diff($today)->y;

        if ($difference >= $years) {
            $emails[] = $user->user_email;
        }
    }

    update_post_meta($coupon_id, 'customer_email', $emails);

    wp_update_post(array(
        'ID' => $coupon_id,
        'post_excerpt' => "Required years of membership: {$years}"
    ));
}

?>
