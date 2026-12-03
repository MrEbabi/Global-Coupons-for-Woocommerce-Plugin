<?php
defined('ABSPATH') || exit;

// Handle requests before templates output headers; never mutate coupons while rendering.
function global_coupons_apply_request()
{
    if (!isset($_POST['gc_apply'])) {
        return;
    }
    $nonce = isset($_POST['gc_nonce']) && is_string($_POST['gc_nonce']) ? sanitize_text_field(wp_unslash($_POST['gc_nonce'])) : '';
    if (!is_user_logged_in() || !wp_verify_nonce($nonce, 'gc_apply') || !WC()->cart) {
        wc_add_notice(__('The coupon request expired. Refresh the page and try again.', 'global-coupons-for-woocommerce'), 'error');
        return;
    }
    $id = isset($_POST['gc_apply']) && is_string($_POST['gc_apply'])
        ? filter_var(wp_unslash($_POST['gc_apply']), FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)))
        : false;
    $id = $id === false ? 0 : $id;
    $coupon = new WC_Coupon($id);
    if (global_coupons_is_global($coupon) && $coupon->get_status() === 'publish') {
        WC()->cart->apply_coupon($coupon->get_code());
    } else {
        wc_add_notice(__('This coupon is unavailable.', 'global-coupons-for-woocommerce'), 'error');
    }
    wp_safe_redirect(wc_get_cart_url());
    exit;
}
add_action('template_redirect', 'global_coupons_apply_request');

function global_coupons_my_account_page()
{
    if (!is_user_logged_in()) {
        return '<p>' . esc_html__('Sign in to see your personal coupons.', 'global-coupons-for-woocommerce') . '</p>';
    }
    global_coupons_enqueue_style();
    $preview = is_admin();
    $cart = WC()->cart;
    $cards = '';
    $offers = array();
    foreach (global_coupons_get_all_global_coupons() as $coupon) {
        $offers[] = array('coupon' => $coupon, 'result' => global_coupons_eligibility($coupon, get_current_user_id()));
    }
    usort($offers, function ($left, $right) {
        $priority = (int)$right['result']['eligible'] <=> (int)$left['result']['eligible'];
        return $priority ?: strcasecmp($left['coupon']->get_code(), $right['coupon']->get_code());
    });
    foreach ($offers as $offer) {
        $coupon = $offer['coupon'];
        $result = $offer['result'];
        if (!$result['visible'] && !$preview) {
            continue;
        }
        $status = global_coupons_label('inactive');
        $note = $result['message'];
        $enabled = false;
        if ($coupon->get_date_expires() && $coupon->get_date_expires()->getTimestamp() < time()) {
            $status = __('Expired', 'global-coupons-for-woocommerce');
        } elseif (global_coupons_get_customer_used($coupon)) {
            $status = global_coupons_label('used');
        } elseif ($coupon->get_usage_limit() && $coupon->get_usage_count() >= $coupon->get_usage_limit()) {
            $status = __('Usage limit reached', 'global-coupons-for-woocommerce');
        } elseif ($result['eligible']) {
            $status = global_coupons_label('active');
            if ($preview) {
                $note = __('Preview only. Cart availability is checked in the customer account.', 'global-coupons-for-woocommerce');
            } elseif (!$cart || $cart->is_empty()) {
                $note = global_coupons_label('empty_cart');
            } elseif ($cart->has_discount($coupon->get_code())) {
                $status = __('Applied', 'global-coupons-for-woocommerce');
            } else {
                $valid = (new WC_Discounts($cart))->is_coupon_valid($coupon);
                if (is_wp_error($valid)) {
                    $status = __('Cart requirements not met', 'global-coupons-for-woocommerce');
                    $note = $valid->get_error_message();
                } else {
                    $enabled = true;
                }
            }
        }
        $amount = $coupon->is_type('percent') ? esc_html(wc_format_localized_decimal($coupon->get_amount())) . '%' : wp_kses_post(wc_price($coupon->get_amount()));
        $cards .= '<article class="gc-card"><div class="gc-card__heading"><h3>' . $amount . ' <span>' . esc_html__('off', 'global-coupons-for-woocommerce') . '</span></h3><span class="gc-status">' . esc_html($status) . '</span></div>';
        $cards .= '<p class="gc-code"><span>' . esc_html(global_coupons_label('coupon_code')) . '</span> <code>' . esc_html($coupon->get_code()) . '</code></p>';
        // Legacy descriptions encode rules rather than marketing copy.
        if (empty(global_coupons_rule($coupon)['legacy']) && $coupon->get_description()) {
            $cards .= '<p>' . esc_html($coupon->get_description()) . '</p>';
        }
        $cards .= '<p>' . esc_html($result['message']) . '</p>';
        if ($result['progress']) {
            $cards .= '<p class="gc-progress">' . esc_html($result['progress']) . '</p>';
        }
        if ($note !== $result['message']) {
            $cards .= '<p class="gc-note">' . esc_html(wp_strip_all_tags($note)) . '</p>';
        }
        if ($enabled) {
            $cards .= '<form method="post" action="' . esc_url(wc_get_account_endpoint_url('my-global-coupons')) . '">';
            $cards .= '<input type="hidden" name="gc_nonce" value="' . esc_attr(wp_create_nonce('gc_apply')) . '">';
            $cards .= '<button class="button gc-button" name="gc_apply" value="' . esc_attr($coupon->get_id()) . '">' . esc_html(global_coupons_label('coupon_apply')) . '</button></form>';
        }
        $cards .= '</article>';
    }
    $style = '--gc-accent:' . (sanitize_hex_color(global_coupons_label('th_bg')) ?: '#245c47') . ';--gc-accent-text:' . (sanitize_hex_color(global_coupons_label('th_text')) ?: '#ffffff');
    return $cards ? '<div class="gc-coupons" style="' . esc_attr($style) . '">' . $cards . '</div>'
        : '<p class="gc-empty">' . esc_html(global_coupons_label('no_coupons_found')) . '</p>';
}
add_shortcode('my-account-global-coupons', 'global_coupons_my_account_page');

function global_coupons_tab_endpoint()
{
    add_rewrite_endpoint('my-global-coupons', EP_ROOT | EP_PAGES);
}
add_action('init', 'global_coupons_tab_endpoint');

function global_coupons_account_menu($items)
{
    $label = __('Coupons', 'global-coupons-for-woocommerce');
    $legacy = get_option('global_coupons_menu', array());
    if (!empty($legacy['coupons_2']) && $legacy['coupons_2'] !== 'Coupons') {
        $label = sanitize_text_field($legacy['coupons_2']);
    }
    $output = array();
    foreach ($items as $key => $value) {
        if ($key === 'customer-logout') {
            $output['my-global-coupons'] = $label;
        }
        if ($key !== 'my-global-coupons') {
            $output[$key] = $value;
        }
    }
    if (!isset($output['my-global-coupons'])) {
        $output['my-global-coupons'] = $label;
    }
    return $output;
}
add_filter('woocommerce_account_menu_items', 'global_coupons_account_menu', 40);

function global_coupons_tab_content()
{
    echo global_coupons_my_account_page();
}
add_action('woocommerce_account_my-global-coupons_endpoint', 'global_coupons_tab_content');
