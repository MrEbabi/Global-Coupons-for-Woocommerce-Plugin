<?php
defined('ABSPATH') || exit;

function global_coupons_defaults()
{
    return array(
        'coupon_code' => __('Coupon code', 'global-coupons-for-woocommerce'),
        'coupon_type' => __('Coupon type', 'global-coupons-for-woocommerce'),
        'coupon_amount' => __('Discount', 'global-coupons-for-woocommerce'),
        'coupon_restriction' => __('Requirements', 'global-coupons-for-woocommerce'),
        'coupon_status' => __('Status', 'global-coupons-for-woocommerce'),
        'coupon_apply' => __('Apply coupon', 'global-coupons-for-woocommerce'),
        'fixed_cart' => __('Fixed cart discount', 'global-coupons-for-woocommerce'),
        'percentage' => __('Percentage discount', 'global-coupons-for-woocommerce'),
        'active' => __('Available', 'global-coupons-for-woocommerce'),
        'inactive' => __('Not yet available', 'global-coupons-for-woocommerce'),
        'used' => __('Used', 'global-coupons-for-woocommerce'),
        'empty_cart' => __('Add products to your cart first.', 'global-coupons-for-woocommerce'),
        'th_text' => '#ffffff', 'th_bg' => '#245c47',
        'first_order' => __('For your first order', 'global-coupons-for-woocommerce'),
        'number_of_orders' => __('Orders required', 'global-coupons-for-woocommerce'),
        'amount_of_orders' => __('Lifetime spend required', 'global-coupons-for-woocommerce'),
        'special_for_you' => __('Just for you', 'global-coupons-for-woocommerce'),
        'number_of_reviews' => __('Approved product reviews required', 'global-coupons-for-woocommerce'),
        'date_interval' => __('Available between', 'global-coupons-for-woocommerce'),
        'years_of_membership' => __('Years of membership required', 'global-coupons-for-woocommerce'),
        'no_coupons_found' => __('No personal coupons yet. Check back soon.', 'global-coupons-for-woocommerce'),
        'you_have' => __('Your progress', 'global-coupons-for-woocommerce'),
        'currently_orders' => __('Orders', 'global-coupons-for-woocommerce'),
        'currently_reviews' => __('Product reviews', 'global-coupons-for-woocommerce'),
        'currently_amount' => __('Lifetime spend', 'global-coupons-for-woocommerce'),
        'currently_years' => __('Membership years', 'global-coupons-for-woocommerce'),
    );
}

function global_coupons_label($key)
{
    $options = get_option('global_coupons', array());
    $defaults = global_coupons_defaults();
    $legacy = array(
        'coupon_code' => 'Coupon Code', 'coupon_type' => 'Coupon Type',
        'coupon_amount' => 'Coupon Amount', 'coupon_restriction' => 'Comment/Condition',
        'coupon_status' => 'Status', 'coupon_apply' => 'Apply Coupon',
        'fixed_cart' => 'Fixed Cart Discount', 'percentage' => 'Percentage Cart Discount',
        'active' => 'Active', 'inactive' => 'Inactive', 'used' => 'Used', 'empty_cart' => 'Empty Cart',
        'first_order' => 'Discount For First Order', 'number_of_orders' => 'Required number of orders',
        'amount_of_orders' => 'Total amount of orders', 'special_for_you' => 'Special Discount For You',
        'number_of_reviews' => 'Required number of reviews', 'date_interval' => 'Available Between',
        'years_of_membership' => 'Required years of membership', 'no_coupons_found' => 'No Global Coupons Found',
        'you_have' => 'You Have', 'currently_orders' => 'Number of Orders',
        'currently_reviews' => 'Number of Reviews', 'currently_amount' => 'Amount of Orders',
        'currently_years' => 'Years of Membership',
    );
    if (isset($options[$key]) && is_scalar($options[$key]) && (!isset($legacy[$key]) || $options[$key] !== $legacy[$key])) {
        return (string)$options[$key];
    }
    return $defaults[$key] ?? '';
}

function global_coupons_sanitize_settings($input)
{
    $output = array();
    foreach (global_coupons_defaults() as $key => $default) {
        $value = is_array($input) && isset($input[$key]) && is_scalar($input[$key]) ? (string)$input[$key] : '';
        if (!in_array($key, array('th_bg', 'th_text'), true) && $value === $default) {
            continue;
        }
        $output[$key] = in_array($key, array('th_bg', 'th_text'), true)
            ? (sanitize_hex_color($value) ?: $default) : sanitize_text_field($value);
    }
    return $output;
}

function global_coupons_get_all_global_coupons()
{
    $coupons = array();
    $ids = get_posts(array('post_type' => 'shop_coupon', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC'));
    foreach ($ids as $id) {
        $coupon = new WC_Coupon($id);
        if (global_coupons_is_global($coupon)) {
            $coupons[] = $coupon;
        }
    }
    return $coupons;
}

function global_coupons_get_number_of_reviews($user_id = null)
{
    $user_id = $user_id === null ? get_current_user_id() : absint($user_id);
    return $user_id ? (int)get_comments(array('user_id' => $user_id, 'post_type' => 'product', 'status' => 'approve', 'type' => 'review', 'count' => true)) : 0;
}

function global_coupons_get_customer_used($coupon)
{
    $user = wp_get_current_user();
    if (!$user->ID || !$coupon->get_usage_limit_per_user()) {
        return false;
    }
    $used = array_map('strtolower', array_map('strval', $coupon->get_used_by()));
    return count(array_keys($used, strtolower((string)$user->ID), true))
        + count(array_keys($used, strtolower($user->user_email), true)) >= $coupon->get_usage_limit_per_user();
}

function global_coupons_rule_summary($coupon)
{
    $rule = global_coupons_rule($coupon);
    $types = global_coupons_rule_types();
    $label = $types[$rule['type']] ?? __('Not configured', 'global-coupons-for-woocommerce');
    if ($rule['type'] === 'emails') {
        return $label . ': ' . count((array)($rule['emails'] ?? array()));
    }
    if ($rule['type'] === 'dates') {
        return $label . ': ' . ($rule['start'] ?? '') . ' – ' . ($rule['end'] ?? '');
    }
    return $label . (isset($rule['value']) ? ': ' . $rule['value'] : '');
}
