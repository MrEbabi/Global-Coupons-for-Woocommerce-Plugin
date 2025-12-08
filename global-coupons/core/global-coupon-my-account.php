<?php

function global_coupons_my_account_page()
{
    $anyGC = global_coupons_count_all_global_coupons();

    if ($anyGC <= 0) {
        $frontend_settings = get_option('global_coupons');
        return "<center>" . esc_html($frontend_settings['no_coupons_found']) . "</center>";
    }

    $frontend_settings = get_option('global_coupons');
    $coupons = global_coupons_get_all_global_coupons();
    $content = "<table id='customers'>";
    $content .= "<tr style='background-color:" . esc_attr($frontend_settings['th_bg']) . "; color:" . esc_attr($frontend_settings['th_text']) . "'>
        <th>{$frontend_settings['coupon_code']}</th>
        <th>{$frontend_settings['coupon_type']}</th>
        <th>{$frontend_settings['coupon_amount']}</th>
        <th>{$frontend_settings['coupon_restriction']}</th>
        <th>{$frontend_settings['coupon_status']}</th>
        <th>{$frontend_settings['coupon_apply']}</th>
        <th>{$frontend_settings['you_have']}</th>
    </tr>";

    foreach ($coupons as $coupon) {
        $coupon_id = $coupon->ID;
        $coupon_name = $coupon->post_title;
        $coupon_amount = $coupon->coupon_amount;
        $coupon_desc = $coupon->post_excerpt;
        $coupon_type = $coupon->discount_type === "fixed_cart"
            ? $frontend_settings['fixed_cart']
            : $frontend_settings['percentage'];

        global $wp;
        $slug = add_query_arg(array(), $wp->request);
        $slugParts = explode('/', $slug);
        $isPreview = (isset($slugParts[1]) && $slugParts[1] === "my-global-coupons") ? false : true;

        if (!$isPreview) {
            $coupon_apply_text = WC()->cart->get_cart_contents_count() == 0
                ? $frontend_settings['empty_cart']
                : $coupon_name;
        } else {
            $coupon_apply_text = "preview";
        }

        $condition = "";
        $condition_for_user = " - ";
        $typePercentDisplay = "";

        if ($coupon_desc === "Discount For First Order") {
            global_coupons_first_order($coupon_id);
            $condition = $frontend_settings['first_order'];
            $condition_for_user = $frontend_settings['currently_orders'] . ": " . global_coupons_get_number_of_orders();
        } elseif (strpos($coupon_desc, 'At least') !== false) {
            $num = intval(preg_replace('/[^0-9]/', '', $coupon_desc));
            global_coupons_necessary_reviews($coupon_id, $num);
            $condition = $frontend_settings['number_of_reviews'] . ": " . $num;
            $condition_for_user = $frontend_settings['currently_reviews'] . ": " . global_coupons_get_number_of_reviews();
        } elseif (strpos($coupon_desc, 'Available: ') !== false) {
            $dates = trim(str_replace('Available: ', '', $coupon_desc));
            $dates = str_replace(' ', '', $dates);
            global_coupons_activate_on_dates($coupon_id, $dates);
            $condition = $frontend_settings['date_interval'] . ": " . $dates;
        } elseif (strpos($coupon_desc, 'Required number of orders:') !== false) {
            $required = intval(str_replace('Required number of orders: ', '', $coupon_desc));
            global_coupons_number_of_orders($coupon_id, $required);
            $condition = $frontend_settings['number_of_orders'] . ": " . $required;
            $condition_for_user = $frontend_settings['currently_orders'] . ": " . global_coupons_get_number_of_orders();
        } elseif (strpos($coupon_desc, 'Total amount of orders:') !== false) {
            $required = intval(str_replace('Total amount of orders: ', '', $coupon_desc));
            global_coupons_amount_of_orders($coupon_id, $required);
            $condition = $frontend_settings['amount_of_orders'] . ": " . get_woocommerce_currency_symbol() . $required;
            $condition_for_user = $frontend_settings['currently_amount'] . ": " . get_woocommerce_currency_symbol() . global_coupons_get_amount_of_orders();
        } elseif (strpos($coupon_desc, 'Required years of membership:') !== false) {
            $required = intval(str_replace('Required years of membership: ', '', $coupon_desc));
            global_coupons_years_of_membership($coupon_id, $required);
            $condition = $frontend_settings['years_of_membership'] . ": " . $required;
            $reg = get_userdata(get_current_user_id())->user_registered;
            $condition_for_user = $frontend_settings['currently_years'] . ": " . date("d.m.Y", strtotime($reg));
        } elseif (strpos($coupon_desc, 'Special Discount For You') !== false) {
            $condition = "Special Discount For You";
        }

        $isActive = false;
        $actText = "";
        $actColor = "";
        $customer_email = wp_get_current_user()->user_email;
        $coupon_emails = is_array($coupon->customer_email) ? $coupon->customer_email : array();

        if (!empty($coupon_emails)) {
            if (in_array($customer_email, $coupon_emails) && !global_coupons_get_customer_used($coupon)) {
                $isActive = true;
                $actText = $frontend_settings['active'];
                $actColor = "green";
            } elseif (global_coupons_get_customer_used($coupon)) {
                $actText = $frontend_settings['used'];
                $actColor = "blue";
            } else {
                $actText = $frontend_settings['inactive'];
                $actColor = "red";
            }
        } elseif (strpos($coupon_desc, 'Available:') !== false) {
            $isActive = true;
            $actText = $frontend_settings['active'];
            $actColor = "green";
        }

        if ($coupon_desc !== "" || current_user_can('administrator')) {
            $applyBtn = "";

            if ($isActive) {
                $applyBtn = "<form method='post'><button class='de-button de-button-anim-1' type='submit' value='" . esc_attr($coupon_apply_text) . "' name='appliedCoupon'>" . esc_html($coupon_apply_text) . "</button></form>";

                if ($_SERVER['REQUEST_METHOD'] === 'POST' && $coupon_apply_text !== "preview" && $coupon_apply_text !== $frontend_settings['empty_cart']) {
                    $code = sanitize_text_field($_POST['appliedCoupon'] ?? '');
                    if ($code && !WC()->cart->get_applied_coupons()) {
                        WC()->cart->apply_coupon($code);
                        wp_safe_redirect(wc_get_cart_url());
                        exit;
                    }
                }

            } else {
                $applyBtn = "<button class='de-button de-button-anim-11' disabled>Disabled</button>";
            }

            $amountCol = $coupon_type === $frontend_settings['percentage']
                ? esc_html($coupon_amount) . "%"
                : get_woocommerce_currency_symbol() . esc_html($coupon_amount);

            $content .= "<tr>
                <td>" . esc_html($coupon_name) . "</td>
                <td>" . esc_html($coupon_type) . "</td>
                <td>" . esc_html($amountCol) . "</td>
                <td>" . esc_html($condition) . "</td>
                <td style='color:" . esc_attr($actColor) . "'>" . esc_html($actText) . "</td>
                <td>{$applyBtn}</td>
                <td>" . esc_html($condition_for_user) . "</td>
            </tr>";
        }
    }

    $content .= "</table>";
    return $content;
}

add_shortcode('my-account-global-coupons', 'global_coupons_my_account_page');

function global_coupons_tab_endpoint()
{
    add_rewrite_endpoint('my-global-coupons', EP_ROOT | EP_PAGES);
}

add_action('init', 'global_coupons_tab_endpoint');

function global_coupons_tab_query_vars($vars)
{
    $vars[] = 'my-global-coupons';
    return $vars;
}

add_filter('query_vars', 'global_coupons_tab_query_vars', 0);

function global_coupons_tab_my_account($items)
{
    $items['my-global-coupons'] = 'Coupons';
    return $items;
}

add_filter('woocommerce_account_menu_items', 'global_coupons_tab_my_account');

function global_coupons_tab_content()
{
    echo do_shortcode('[my-account-global-coupons]');
}

function global_coupons_tab_rewrite_rules()
{
    flush_rewrite_rules();
}

add_action('wp_loaded', 'global_coupons_tab_rewrite_rules');

add_action('woocommerce_account_my-global-coupons_endpoint', 'global_coupons_tab_content');

function global_coupons_my_account_menu_order()
{
    global_coupons_menu_tab_names();
    $names = get_option("global_coupons_menu");

    return array(
        'dashboard' => $names['dashboard_1'],
        'my-global-coupons' => $names['coupons_2'],
        'orders' => $names['orders_3'],
        'edit-address' => $names['address_4'],
        'edit-account' => $names['account_5'],
        'customer-logout' => $names['logout_6'],
    );
}

add_filter('woocommerce_account_menu_items', 'global_coupons_my_account_menu_order');

?>
