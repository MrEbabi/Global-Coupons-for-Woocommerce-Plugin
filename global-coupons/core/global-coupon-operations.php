<?php
defined('ABSPATH') || exit;

function global_coupons_decimal_input($value)
{
    if (!is_scalar($value)) {
        return null;
    }
    $value = trim((string)$value);
    $separator = wc_get_price_decimal_separator();
    if ($separator !== '.') {
        $value = str_replace($separator, '.', $value);
    }
    // Validate before formatting: wc_format_decimal alone silently strips text.
    if (!preg_match('/^(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)$/D', $value) || !is_finite((float)$value)) {
        return null;
    }
    return wc_format_decimal($value);
}

function global_coupons_validate_rule_input($input)
{
    $type = sanitize_key($input['rule_type'] ?? '');
    if (!array_key_exists($type, global_coupons_rule_types())) {
        throw new Exception(__('Choose a supported coupon rule.', 'global-coupons-for-woocommerce'));
    }
    $rule = array('type' => $type);
    if (in_array($type, array('orders', 'spend', 'reviews', 'membership'), true)) {
        $value = global_coupons_decimal_input($input['rule_value'] ?? '');
        if (!is_numeric($value) || (float)$value <= 0 || ($type !== 'spend' && floor((float)$value) !== (float)$value)) {
            throw new Exception(__('Enter a positive requirement; counts and years must be whole numbers.', 'global-coupons-for-woocommerce'));
        }
        $rule['value'] = $type === 'spend' ? (float)$value : (int)$value;
    }
    if ($type === 'dates') {
        $start = global_coupons_parse_date($input['start_date'] ?? '');
        $end = global_coupons_parse_date($input['end_date'] ?? '');
        if (!$start || !$end || $start > $end) {
            throw new Exception(__('Enter valid dates with the end on or after the start.', 'global-coupons-for-woocommerce'));
        }
        $rule['start'] = $start->format('Y-m-d');
        $rule['end'] = $end->format('Y-m-d');
    }
    if ($type === 'emails') {
        $emails = array_filter(array_map('trim', explode(',', (string)($input['emails'] ?? ''))));
        if (!$emails) {
            throw new Exception(__('Enter at least one customer email address.', 'global-coupons-for-woocommerce'));
        }
        foreach ($emails as $email) {
            if (!is_email($email)) {
                throw new Exception(__('One of the customer email addresses is invalid.', 'global-coupons-for-woocommerce'));
            }
        }
        $rule['emails'] = array_values(array_unique(array_map('strtolower', $emails)));
    }
    return $rule;
}

function global_coupons_set_rule($coupon, $rule)
{
    $old = global_coupons_rule($coupon);
    if (!empty($old['legacy'])) {
        $coupon->update_meta_data('_global_coupons_legacy_backup', array(
            'description' => $coupon->get_description(),
            'email_restrictions' => $coupon->get_email_restrictions('edit'),
            'rule' => $old,
        ));
        $coupon->set_email_restrictions(array());
    } elseif ($old['type'] === 'undefined') {
        $emails = $coupon->get_email_restrictions('edit');
        if (count($emails) === 1 && preg_match('/^noone\d+@noone\.com$/i', reset($emails))) {
            $coupon->set_email_restrictions(array());
        }
    }
    $coupon->update_meta_data('_global_coupons_rule', $rule);
}

function global_coupons_save_rule($coupon, $rule)
{
    global_coupons_set_rule($coupon, $rule);
    $coupon->save();
    // Reload: WC_Data::apply_changes recursively merges arrays, so a cleared
    // email array can otherwise remain stale on the same in-memory object.
    return new WC_Coupon($coupon->get_id());
}
