<?php

add_action('admin_menu', 'global_coupons_admin_page');

global_coupons_default_settings();
global_coupons_menu_tab_names();

function global_coupons_is_valid_nonce($key, $action)
{
    return isset($_POST[$key]) && wp_verify_nonce($_POST[$key], $action);
}

function global_coupons_get_coupon_type_label($coupon)
{
    return $coupon->discount_type === 'fixed_cart' ? 'Fixed Cart Discount' : 'Percentage Discount';
}

function global_coupons_admin_page()
{
    add_menu_page(
        'Global Coupons',
        'Global Coupons',
        'manage_options',
        'global-coupons-admin-page',
        'global_coupons_admin_mainmenu',
        'dashicons-star-filled',
        '53'
    );

    add_submenu_page(
        'global-coupons-admin-page',
        'Coupon Operations',
        'Coupon Operations',
        'manage_options',
        'global-coupons-admin-submenu-1',
        'global_coupons_admin_submenu_1'
    );

    add_submenu_page(
        'global-coupons-admin-page',
        'Preview',
        'Preview',
        'manage_options',
        'global-coupons-admin-submenu-2',
        'global_coupons_admin_submenu_2'
    );

    add_submenu_page(
        'global-coupons-admin-page',
        'Reports',
        'Reports',
        'manage_options',
        'global-coupons-admin-submenu-3',
        'global_coupons_admin_submenu_3'
    );

    add_submenu_page(
        'global-coupons-admin-page',
        'Settings',
        'Settings',
        'manage_options',
        'global-coupons-admin-submenu-4',
        'global_coupons_admin_submenu_4'
    );
}

function global_coupons_admin_mainmenu()
{
    $anyGC = global_coupons_count_all_global_coupons();
    $coupons = global_coupons_get_all_global_coupons();
    $coupon_ids = array();
    $is_selected = false;
    $coupon_id = null;
    $chosen_coupon = '';

    foreach ($coupons as $coupon) {
        $coupon_ids[] = (int)$coupon->ID;
    }

    if (global_coupons_is_valid_nonce('nonce_of_couponSelectionForm', 'coupon_selection_form_action')) {

        if (!empty($_POST['sameRadio'])) {
            $selected_id = (int)$_POST['sameRadio'];
            if (in_array($selected_id, $coupon_ids, true)) {
                $coupon_id = $selected_id;
                $chosen_coupon = 'Published Global Coupon: ' . get_the_title($coupon_id) . ' -> ';
                $is_selected = true;
            }
        }

        if ($is_selected && !empty($_POST['oldOrdersTotalAmount'])) {
            $amount = absint(sanitize_text_field($_POST['oldOrdersTotalAmount']));
            global_coupons_amount_of_orders($coupon_id, $amount);
            $msg = $chosen_coupon . 'Selected Restriction: Total Amount of Orders';
            echo "<script type='text/javascript'>alert(" . json_encode($msg) . ");</script>";
            header('Refresh: 0');
        }

        if ($is_selected && !empty($_POST['oldOrdersCount'])) {
            $count = absint(sanitize_text_field($_POST['oldOrdersCount']));
            global_coupons_number_of_orders($coupon_id, $count);
            $msg = $chosen_coupon . 'Selected Restriction: Total Number of Orders';
            echo "<script type='text/javascript'>alert(" . json_encode($msg) . ");</script>";
            header('Refresh: 0');
        }

        if ($is_selected && !empty($_POST['isFirstOrder'])) {
            global_coupons_first_order($coupon_id);
            $msg = $chosen_coupon . 'Selected Restriction: First Order';
            echo "<script type='text/javascript'>alert(" . json_encode($msg) . ");</script>";
            header('Refresh: 0');
        }

        if ($is_selected && !empty($_POST['specialEmails'])) {
            $emailString = sanitize_text_field($_POST['specialEmails']);
            if (!global_coupons_check_email_inputs($emailString)) {
                $msg = $chosen_coupon . 'Wrong Input.';
                echo "<script type='text/javascript'>alert(" . json_encode($msg) . ");</script>";
                header('Refresh: 0');
            } else {
                global_coupons_special_for_you($coupon_id, $emailString);
                $msg = $chosen_coupon . 'Selected Restriction: Special For You';
                echo "<script type='text/javascript'>alert(" . json_encode($msg) . ");</script>";
                header('Refresh: 0');
            }
        }

        if ($is_selected && !empty($_POST['oldCommentsCount'])) {
            $reviews = absint(sanitize_text_field($_POST['oldCommentsCount']));
            global_coupons_necessary_reviews($coupon_id, $reviews);
            $msg = $chosen_coupon . 'Selected Restriction: Total Number of Reviews';
            echo "<script type='text/javascript'>alert(" . json_encode($msg) . ");</script>";
            header('Refresh: 0');
        }

        if ($is_selected && !empty($_POST['startEndDate'])) {
            $dateStr = sanitize_text_field($_POST['startEndDate']);
            if (!global_coupons_check_date_inputs($dateStr)) {
                $msg = $chosen_coupon . 'Wrong Input.';
                echo "<script type='text/javascript'>alert(" . json_encode($msg) . ");</script>";
                header('Refresh: 0');
            } else {
                global_coupons_activate_on_dates($coupon_id, $dateStr);
                $msg = $chosen_coupon . 'Selected Restriction: Activate Date Interval';
                echo "<script type='text/javascript'>alert(" . json_encode($msg) . ");</script>";
                header('Refresh: 0');
            }
        }

        if ($is_selected && !empty($_POST['membershipYears'])) {
            $years = absint(sanitize_text_field($_POST['membershipYears']));
            global_coupons_years_of_membership($coupon_id, $years);
            $msg = $chosen_coupon . 'Selected Restriction: Required Years of Membership';
            echo "<script type='text/javascript'>alert(" . json_encode($msg) . ");</script>";
            header('Refresh: 0');
        }
    }

    $currency = get_woocommerce_currency_symbol();

    $content = '<h1>Global Coupons</h1>';

    if ($anyGC <= 0) {
        $content .= "<h2>No Global Coupons Found. Create your first Global Coupon on <a href='" . esc_url(admin_url('admin.php?page=global-coupons-admin-submenu-1')) . "'>Coupon Operations.</a></h2>";
    }

    $content .= "<div class='kuponozellik'>";
    $content .= "<table id='admins'>";
    $content .= "<tr><th></th><th>Coupon Code</th><th>Coupon Type</th><th>Coupon Amount</th><th>Global Operation</th></tr>";
    $content .= "<div class='forms'>";
    $content .= "<form action='' method='post' id='couponSelectionForm'>";
    $content .= "<h3> 1 - Choose <u>one</u> of the listed coupons:</h3>";

    foreach ($coupons as $coupon) {
        $id = (int)$coupon->ID;
        $name = $coupon->post_title;
        $amount = $coupon->coupon_amount;
        $desc = $coupon->post_excerpt;
        $type_label = global_coupons_get_coupon_type_label($coupon);

        if ($type_label === 'Percentage Discount') {
            $amount_html = esc_html($amount) . '%';
        } else {
            $amount_html = esc_html($currency . $amount);
        }

        $operation = $desc === '' ? 'Not Defined' : esc_html($desc);

        $content .= '<tr>';
        $content .= "<td style='width:10%'><input type='radio' name='sameRadio' value='" . esc_attr($id) . "'></td>";
        $content .= '<td>' . esc_html($name) . '</td>';
        $content .= '<td>' . esc_html($type_label) . '</td>';
        $content .= '<td>' . $amount_html . '</td>';
        $content .= '<td>' . $operation . '</td>';
        $content .= '</tr>';
    }

    $content .= '</table>';
    $content .= "<h3> 2 - Choose <u>one</u> of the listed restrictions:</h3>";
    $content .= "<table id='admins'>";
    $content .= '<tr><th>First Order</th><th>Number of Orders</th><th>Amount of Orders</th><th>Special For You</th><th>Number of Reviews</th><th>Activate Date Interval</th><th>Years of Membership</th></tr>';
    $content .= '<tr>';
    $content .= "<td style='width:10%'><input type='checkbox' name='isFirstOrder'></td>";
    $content .= "<td><input style='width:25%' type='number' name='oldOrdersCount' placeholder='5' min='0' step='1'></td>";
    $content .= "<td><input style='width:35%' type='number' name='oldOrdersTotalAmount' placeholder='4500' min='0' step='1'></td>";
    $content .= "<td><input style='width:100%' type='text' name='specialEmails' placeholder='ex1@test.com,ex2@test.com'></td>";
    $content .= "<td><input style='width:25%' type='number' name='oldCommentsCount' placeholder='7' min='0' step='1'></td>";
    $content .= "<td><input style='width:100%' type='text' name='startEndDate' placeholder='30.06.1995-25.12.1995'></td>";
    $content .= "<td><input style='width:25%' type='number' name='membershipYears' placeholder='2' min='0' step='1'></td>";
    $content .= '</tr>';
    $content .= '</table><br>';

    $content .= wp_nonce_field('coupon_selection_form_action', 'nonce_of_couponSelectionForm', true, false);
    $content .= "<center><button class='de-button-admin de-button-anim-4' type='submit' value='Update' name='chooseCoupon' id='submitChosenCoupon'>Update</button></center>";
    $content .= '</form></div>';
    $content .= global_coupons_readme_part_1();
    $content .= '</div>';

    echo $content;
}

function global_coupons_admin_submenu_1()
{
    $currency = get_woocommerce_currency_symbol();

    $html = '<h1>Coupon Operations</h1>';
    $html .= "<div class='kuponozellik'><div class='forms'>";
    $html .= "<form action='' method='post' id='couponCreationForm'>";
    $html .= '<h3> 1 - Create Global Coupon:</h3>';

    $html .= "<table id='admins'>";
    $html .= '<tr><th>Coupon Code</th><th>Coupon Type</th><th>Coupon Amount</th></tr>';
    $html .= "<tr>
        <td><input type='text' name='newCouponName'></td>
        <td>
            <select name='newCouponType'>
                <option value='1'>Fixed Cart Discount</option>
                <option value='2'>Percentage Discount</option>
            </select>
        </td>
        <td><input type='number' name='newCouponAmount'></td>
    </tr>";
    $html .= '</table>';
    $html .= "<br><center><button class='de-button-admin de-button-anim-4' type='submit' value='Create'>Create</button></center>";

    $html .= wp_nonce_field('coupon_creation_form_action', 'nonce_of_couponCreationForm', true, false);
    $html .= '</form></div><br>';

    echo $html;

    if (global_coupons_is_valid_nonce('nonce_of_couponCreationForm', 'coupon_creation_form_action')
        && !empty($_POST['newCouponName'])
        && !empty($_POST['newCouponType'])
        && !empty($_POST['newCouponAmount'])
    ) {
        $name = sanitize_text_field($_POST['newCouponName']);
        $typeN = sanitize_text_field($_POST['newCouponType']);
        $amount = absint(sanitize_text_field($_POST['newCouponAmount']));

        if ($typeN === '1') {
            $type = 'fixed_cart';
        } elseif ($typeN === '2') {
            $type = 'percent';
        } else {
            $type = '';
        }

        if ($type) {
            $new_coupon = array(
                'post_title' => 'GC_' . $name,
                'post_content' => '',
                'post_status' => 'publish',
                'post_author' => get_current_user_id() ?: 1,
                'post_type' => 'shop_coupon',
            );

            $new_id = wp_insert_post($new_coupon);

            if ($new_id && !is_wp_error($new_id)) {
                $rand_email = 'noone' . wp_rand() . '@noone.com';

                update_post_meta($new_id, 'discount_type', $type);
                update_post_meta($new_id, 'coupon_amount', $amount);
                update_post_meta($new_id, 'usage_limit_per_user', '1');
                update_post_meta($new_id, 'individual_use', 'yes');
                update_post_meta($new_id, 'customer_email', $rand_email);
            }

            header('Refresh: 0');
        }
    }

    $coupons = global_coupons_get_all_global_coupons();
    $coupon_ids = array();

    $table = "<table id='admins'>";
    $table .= '<tr><th></th><th>Coupon Code</th><th>Coupon Type</th><th>Coupon Amount</th></tr>';
    $table .= "<div class='forms'>";
    $table .= "<form action='' method='post' id='couponDeletionForm'>";
    $table .= '<h3> 2 - Remove Global Coupon:</h3>';

    foreach ($coupons as $coupon) {
        $id = (int)$coupon->ID;
        $coupon_ids[] = $id;
        $name = $coupon->post_title;
        $amount = $coupon->coupon_amount;
        $type_label = global_coupons_get_coupon_type_label($coupon);

        if ($type_label === 'Percentage Discount') {
            $amount_html = esc_html($amount) . '%';
        } else {
            $amount_html = esc_html($currency . $amount);
        }

        $table .= '<tr>';
        $table .= "<td style='width:10%'><input type='radio' name='sameRadio' value='" . esc_attr($id) . "'></td>";
        $table .= '<td>' . esc_html($name) . '</td>';
        $table .= '<td>' . esc_html($type_label) . '</td>';
        $table .= '<td>' . $amount_html . '</td>';
        $table .= '</tr>';
    }

    $table .= '</table>';
    echo $table;

    $footer = wp_nonce_field('coupon_deletion_form_action', 'nonce_of_couponDeletionForm', true, false);
    $footer .= "<br><center><button class='de-button-admin de-button-anim-4' type='submit' value='Remove' name='chooseCoupon' id='submitChosenCoupon'>Remove</button></center>";
    $footer .= '</form></div>';
    $footer .= global_coupons_readme_part_2();
    $footer .= '</div>';

    echo $footer;

    if (global_coupons_is_valid_nonce('nonce_of_couponDeletionForm', 'coupon_deletion_form_action') && !empty($_POST['sameRadio'])) {
        $id = (int)sanitize_text_field($_POST['sameRadio']);
        if (in_array($id, $coupon_ids, true)) {
            wp_delete_post($id);
        }
        header('Refresh: 0');
    }
}

function global_coupons_admin_submenu_2()
{
    $myaccount_id = get_option('woocommerce_myaccount_page_id');
    $myaccount_url = $myaccount_id ? get_permalink($myaccount_id) : '';
    if ($myaccount_url) {
        $myaccount_url = trailingslashit($myaccount_url) . 'my-global-coupons/';
    }

    $content = '<h1>Preview</h1>';
    $content .= "<div class='preview'><h2>This is how the global coupons will be shown in the user side.</h2>";
    $content .= "<h2>Be aware that, the Active/Inactive part is depending on the user account - in this case your account!</h2>";
    $content .= "<h2>Also note that, if the global coupon is not defined (blank comment/condition) then users will not see that coupon in the table but admin can.</h2>";

    if ($myaccount_url) {
        $content .= "<h2>You can also check this preview by visiting <a href='" . esc_url($myaccount_url) . "' target='_blank'>My Account</a> page.</h2><br>";
    }

    $content .= "<h4><i>To ask new properties or report bugs, kindly inform <a href='mailto:globalcoupons@mrebabi.com'>globalcoupons@mrebabi.com</a></i></h4></div>";
    $content .= "<div style='margin-left: 20%; width:60%'><br>";

    echo $content;
    echo global_coupons_my_account_page();
    echo '</div>';
}

function global_coupons_admin_submenu_3()
{
    echo '<h1>Reports</h1>';
    echo global_coupons_reports();
}

function global_coupons_admin_submenu_4()
{
    echo '<div class="wrap"><h1>Global Coupons – Settings</h1>';

    if (isset($_POST['reset_global_coupons']) && check_admin_referer('global_coupons_reset_settings')) {
        $default = array(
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
            'th_bg' => '#333333',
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
        );

        update_option('global_coupons', $default);
        echo '<div class="updated"><p>All settings have been reset.</p></div>';
    }

    echo '<form method="post" action="options.php">';
    settings_fields('global_coupons_group');
    do_settings_sections('global-coupons-settings');
    submit_button();
    echo '</form>';

    echo '<form method="post">';
    wp_nonce_field('global_coupons_reset_settings');
    echo '<input type="hidden" name="reset_global_coupons" value="1">';
    submit_button('Reset All Settings', 'delete');
    echo '</form></div>';
}

function global_coupons_register_settings()
{
    register_setting('global_coupons_group', 'global_coupons');

    $fields = array(
        'coupon_code' => 'Coupon Code',
        'coupon_type' => 'Coupon Type',
        'coupon_amount' => 'Coupon Amount',
        'coupon_restriction' => 'Comment/Condition',
        'coupon_status' => 'Status',
        'coupon_apply' => 'Apply Button Text',
        'you_have' => 'You Have Text',
        'th_bg' => 'Table Header Background',
        'th_text' => 'Table Header Text Color',
        'fixed_cart' => 'Fixed Cart Text',
        'percentage' => 'Percentage Text',
        'active' => 'Active Text',
        'inactive' => 'Inactive Text',
        'used' => 'Used Text',
        'empty_cart' => 'Empty Cart Text',
        'first_order' => 'First Order Text',
        'number_of_orders' => 'Number of Orders Text',
        'amount_of_orders' => 'Amount of Orders Text',
        'special_for_you' => 'Special For You Text',
        'number_of_reviews' => 'Number of Reviews Text',
        'date_interval' => 'Date Interval Text',
        'years_of_membership' => 'Years of Membership Text',
        'no_coupons_found' => 'No Coupons Found Text',
        'currently_orders' => 'Current Orders Text',
        'currently_reviews' => 'Current Reviews Text',
        'currently_amount' => 'Current Amount Text',
        'currently_years' => 'Current Years Text',
    );

    add_settings_section(
        'global_coupons_main_section',
        'Customize Front-end Labels',
        function () {
            echo '<p>Edit all front-end text below.</p>';
        },
        'global-coupons-settings'
    );

    foreach ($fields as $key => $label) {
        add_settings_field(
            $key,
            esc_html($label),
            function () use ($key) {
                $options = get_option('global_coupons');
                $value = isset($options[$key]) ? esc_attr($options[$key]) : '';
                echo "<input type='text' name='global_coupons[" . esc_attr($key) . "]' value='{$value}' class='regular-text'>";
            },
            'global-coupons-settings',
            'global_coupons_main_section'
        );
    }
}

add_action('admin_init', 'global_coupons_register_settings');
