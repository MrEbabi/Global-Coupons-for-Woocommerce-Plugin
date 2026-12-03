<?php
defined('ABSPATH') || exit;

function global_coupons_is_global($coupon)
{
    return $coupon instanceof WC_Coupon && stripos($coupon->get_code(), 'gc_') === 0;
}

function global_coupons_rule_types()
{
    return array(
        'first_order' => __('First order', 'global-coupons-for-woocommerce'),
        'orders' => __('Minimum completed/processing orders', 'global-coupons-for-woocommerce'),
        'spend' => __('Minimum lifetime spend', 'global-coupons-for-woocommerce'),
        'reviews' => __('Approved product reviews', 'global-coupons-for-woocommerce'),
        'membership' => __('Years of membership', 'global-coupons-for-woocommerce'),
        'dates' => __('Date range', 'global-coupons-for-woocommerce'),
        'emails' => __('Selected customers', 'global-coupons-for-woocommerce'),
    );
}

// Read legacy rules without modifying descriptions or customer_email in the database.
function global_coupons_rule($coupon)
{
    $rule = $coupon->get_meta('_global_coupons_rule', true);
    if (is_array($rule) && isset($rule['type'])) {
        return $rule;
    }
    $desc = trim($coupon->get_description('edit'));
    if ($desc === 'Discount For First Order') {
        return array('type' => 'first_order', 'legacy' => true);
    }
    $patterns = array(
        'orders' => '/^Required number of orders: (\d+)$/',
        'spend' => '/^Total amount of orders: ([0-9.]+)$/',
        'reviews' => '/^At least (\d+) product review\(s\)$/',
        'membership' => '/^Required years of membership: (\d+)$/',
    );
    foreach ($patterns as $type => $pattern) {
        if (preg_match($pattern, $desc, $match)) {
            return array('type' => $type, 'value' => (float)$match[1], 'legacy' => true);
        }
    }
    if (preg_match('/^Available: (\d{2}\.\d{2}\.\d{4})\s*-\s*(\d{2}\.\d{2}\.\d{4})$/', $desc, $match)) {
        $start = global_coupons_parse_date($match[1], 'd.m.Y');
        $end = global_coupons_parse_date($match[2], 'd.m.Y');
        if ($start && $end && $start <= $end) {
            return array('type' => 'dates', 'start' => $start->format('Y-m-d'), 'end' => $end->format('Y-m-d'), 'legacy' => true);
        }
    }
    if ($desc === 'Special Discount For You') {
        // Unfiltered context preserves the explicitly selected legacy customer list.
        return array('type' => 'emails', 'emails' => $coupon->get_email_restrictions('edit'), 'legacy' => true);
    }
    return array('type' => 'undefined');
}

function global_coupons_parse_date($value, $format = 'Y-m-d')
{
    if (!is_string($value)) {
        return false;
    }
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value, wp_timezone());
    return $date && $date->format($format) === $value ? $date : false;
}

function global_coupons_customer_stats($user_id)
{
    static $cache = array();
    $user_id = absint($user_id);
    if (!$user_id) {
        return array('orders' => 0, 'spend' => 0, 'reviews' => 0, 'membership' => 0);
    }
    if (isset($cache[$user_id])) {
        return $cache[$user_id];
    }
    $orders = 0;
    $spend = 0;
    $page = 1;
    do {
        $batch = wc_get_orders(array('customer_id' => $user_id, 'status' => array('processing', 'completed'), 'limit' => 100, 'page' => $page));
        foreach ($batch as $order) {
            $orders++;
            $spend += max(0, (float)$order->get_total() - (float)$order->get_total_refunded());
        }
        $page++;
    } while (count($batch) === 100);
    $user = get_userdata($user_id);
    $registered = $user ? new DateTimeImmutable($user->user_registered, new DateTimeZone('UTC')) : null;
    $now = current_datetime();
    $cache[$user_id] = array(
        'orders' => $orders,
        'spend' => $spend,
        'reviews' => global_coupons_get_number_of_reviews($user_id),
        'membership' => $registered && $registered <= $now ? $registered->diff($now)->y : 0,
    );
    return $cache[$user_id];
}

function global_coupons_eligibility($coupon, $user_id)
{
    $rule = global_coupons_rule($coupon);
    $type = $rule['type'];
    $result = array('visible' => true, 'eligible' => false, 'message' => '', 'progress' => '');
    if (!$user_id || !get_userdata($user_id)) {
        $result['message'] = __('Sign in to use your personal coupons.', 'global-coupons-for-woocommerce');
        return $result;
    }
    if ($type === 'undefined') {
        $result['visible'] = false;
        $result['message'] = __('This coupon has no supported rule. Ask the store owner to configure it.', 'global-coupons-for-woocommerce');
        return $result;
    }
    if ($type === 'emails') {
        $emails = array_map('strtolower', (array)($rule['emails'] ?? array()));
        $result['eligible'] = in_array(strtolower(get_userdata($user_id)->user_email), $emails, true);
        $result['visible'] = $result['eligible'];
        $result['message'] = $result['eligible'] ? global_coupons_label('special_for_you') : __('This coupon is reserved for selected customers.', 'global-coupons-for-woocommerce');
        return $result;
    }
    if ($type === 'dates') {
        $start = global_coupons_parse_date($rule['start'] ?? '');
        $end = global_coupons_parse_date($rule['end'] ?? '');
        $result['eligible'] = $start && $end && $start <= $end && current_datetime() >= $start && current_datetime() <= $end->setTime(23, 59, 59);
        $result['message'] = $start && $end
            ? sprintf(__('%1$s: %2$s – %3$s', 'global-coupons-for-woocommerce'), global_coupons_label('date_interval'), $start->format(get_option('date_format')), $end->format(get_option('date_format')))
            : __('Invalid coupon date range.', 'global-coupons-for-woocommerce');
        return $result;
    }
    if (!in_array($type, array('first_order', 'orders', 'spend', 'reviews', 'membership'), true)) {
        $result['visible'] = false;
        $result['message'] = __('Unsupported coupon rule.', 'global-coupons-for-woocommerce');
        return $result;
    }
    $stats = global_coupons_customer_stats($user_id);
    $value = (float)($rule['value'] ?? 0);
    if ($type === 'first_order') {
        $result['eligible'] = $stats['orders'] === 0;
        $result['message'] = global_coupons_label('first_order');
        $result['progress'] = sprintf(__('Completed/processing orders: %d', 'global-coupons-for-woocommerce'), $stats['orders']);
    } else {
        $labels = array('orders' => 'number_of_orders', 'spend' => 'amount_of_orders', 'reviews' => 'number_of_reviews', 'membership' => 'years_of_membership');
        $result['eligible'] = $value > 0 && $stats[$type] >= $value;
        $required = $type === 'spend' ? html_entity_decode(wp_strip_all_tags(wc_price($value)), ENT_QUOTES, 'UTF-8') : (string)$value;
        $current = $type === 'spend' ? html_entity_decode(wp_strip_all_tags(wc_price($stats[$type])), ENT_QUOTES, 'UTF-8') : (string)$stats[$type];
        $result['message'] = global_coupons_label($labels[$type]) . ': ' . $required;
        $result['progress'] = sprintf(__('%1$s: %2$s / %3$s', 'global-coupons-for-woocommerce'), global_coupons_label('you_have'), $current, $required);
    }
    return $result;
}

// Old versions stored generated eligibility lists in the native email field.
// Ignore only those generated lists for recognized legacy dynamic rules.
// Explicit selected-customer lists and all new native email restrictions remain intact.
function global_coupons_legacy_email_restrictions($emails, $coupon)
{
    if (global_coupons_is_global($coupon)) {
        $rule = global_coupons_rule($coupon);
        if (!empty($rule['legacy']) && $rule['type'] !== 'emails') {
            return array();
        }
    }
    return $emails;
}
add_filter('woocommerce_coupon_get_email_restrictions', 'global_coupons_legacy_email_restrictions', 10, 2);

function global_coupons_validate_rule($valid, $coupon, $discounts = null)
{
    if (!$valid || !global_coupons_is_global($coupon)) {
        return $valid;
    }
    $result = global_coupons_eligibility($coupon, get_current_user_id());
    if (!$result['eligible']) {
        throw new Exception(wp_strip_all_tags($result['message']));
    }
    return $valid;
}
add_filter('woocommerce_coupon_is_valid', 'global_coupons_validate_rule', 10, 3);
