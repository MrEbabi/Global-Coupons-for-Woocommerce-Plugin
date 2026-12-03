<?php
defined('ABSPATH') || exit;

add_action('admin_menu', function () {
    add_menu_page(__('Global Coupons', 'global-coupons-for-woocommerce'), __('Global Coupons', 'global-coupons-for-woocommerce'), 'manage_options', 'global-coupons-admin-page', 'global_coupons_admin_mainmenu', 'dashicons-tickets-alt', 53);
    foreach (array(
        '1' => array(__('Coupon editor', 'global-coupons-for-woocommerce'), 'global_coupons_admin_mainmenu'),
        '2' => array(__('Customer preview', 'global-coupons-for-woocommerce'), 'global_coupons_admin_preview'),
        '3' => array(__('Reports', 'global-coupons-for-woocommerce'), 'global_coupons_admin_reports'),
        '4' => array(__('Settings', 'global-coupons-for-woocommerce'), 'global_coupons_admin_settings'),
    ) as $key => $entry) {
        add_submenu_page('global-coupons-admin-page', $entry[0], $entry[0], 'manage_options', 'global-coupons-admin-submenu-' . $key, $entry[1]);
    }
});

function global_coupons_admin_guard()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You cannot manage these coupons.', 'global-coupons-for-woocommerce'), '', array('response' => 403));
    }
}

function global_coupons_admin_input()
{
    $input = array();
    foreach (array('coupon_id', 'code', 'description', 'discount_type', 'amount', 'rule_type', 'rule_value', 'start_date', 'end_date', 'emails', 'template') as $key) {
        $input[$key] = isset($_POST[$key]) && is_string($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
    }
    return $input;
}

function global_coupons_admin_request()
{
    if (!isset($_POST['gc_action'])) {
        return;
    }
    global_coupons_admin_guard();
    check_admin_referer('gc_editor');
    $input = global_coupons_admin_input();
    $GLOBALS['gc_editor_input'] = $input;
    try {
        $action = is_string($_POST['gc_action']) ? sanitize_key($_POST['gc_action']) : '';
        $id = $input['coupon_id'] === '' ? 0 : filter_var($input['coupon_id'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
        if ($id === false) {
            throw new Exception(__('Coupon not found or access denied.', 'global-coupons-for-woocommerce'));
        }
        $coupon = $id ? new WC_Coupon($id) : new WC_Coupon();
        if ($id && (!$coupon->get_id() || !global_coupons_is_global($coupon) || !current_user_can('edit_post', $id))) {
            throw new Exception(__('Coupon not found or access denied.', 'global-coupons-for-woocommerce'));
        }
        if ($action === 'trash') {
            if (!$id || !current_user_can('delete_post', $id)) {
                throw new Exception(__('You cannot remove this coupon.', 'global-coupons-for-woocommerce'));
            }
            wp_trash_post($id);
        } elseif ($action === 'save') {
            $rule = global_coupons_validate_rule_input($input);
            $code = wc_format_coupon_code($input['code']);
            if (stripos($code, 'gc_') !== 0) {
                $code = 'gc_' . $code;
            }
            if ($code === 'gc_' || strlen($code) > 200) {
                throw new Exception(__('Enter a coupon code of up to 200 characters.', 'global-coupons-for-woocommerce'));
            }
            $existing = wc_get_coupon_id_by_code($code);
            if ($existing && (int)$existing !== $id) {
                throw new Exception(__('This coupon code already exists.', 'global-coupons-for-woocommerce'));
            }
            $amount = global_coupons_decimal_input($input['amount']);
            if (!in_array($input['discount_type'], array('percent', 'fixed_cart'), true) || !is_numeric($amount) || (float)$amount <= 0 || ($input['discount_type'] === 'percent' && (float)$amount > 100)) {
                throw new Exception(__('Enter a positive discount; percentage discounts cannot exceed 100.', 'global-coupons-for-woocommerce'));
            }
            // Snapshot legacy data before replacing its encoded description.
            global_coupons_set_rule($coupon, $rule);
            $coupon->set_code($code);
            $coupon->set_description($input['description']);
            $coupon->set_discount_type($input['discount_type']);
            $coupon->set_amount($amount);
            if (!$id) {
                $coupon->set_status('publish');
                $coupon->set_individual_use(true);
                $coupon->set_usage_limit_per_user(1);
            }
            $coupon->save();
        } else {
            throw new Exception(__('Unknown coupon action.', 'global-coupons-for-woocommerce'));
        }
        wp_safe_redirect(add_query_arg('gc_saved', '1', admin_url('admin.php?page=global-coupons-admin-page')));
        exit;
    } catch (Exception $error) {
        $GLOBALS['gc_editor_error'] = $error->getMessage();
    }
}
add_action('admin_init', 'global_coupons_admin_request');

function global_coupons_reset_request()
{
    if (!isset($_POST['gc_reset'])) {
        return;
    }
    global_coupons_admin_guard();
    check_admin_referer('gc_reset');
    // Process before the admin header is sent so nonce failures return HTTP 403.
    delete_option('global_coupons');
    wp_safe_redirect(add_query_arg('gc_reset_done', '1', admin_url('admin.php?page=global-coupons-admin-submenu-4')));
    exit;
}
add_action('admin_init', 'global_coupons_reset_request');

function global_coupons_admin_field($key, $label, $value, $type = 'text', $attributes = '')
{
    echo '<div class="gc-field"><label for="gc-' . esc_attr($key) . '">' . esc_html($label) . '</label>';
    echo '<input id="gc-' . esc_attr($key) . '" name="' . esc_attr($key) . '" type="' . esc_attr($type) . '" value="' . esc_attr($value) . '" ' . $attributes . '></div>';
}

function global_coupons_admin_mainmenu()
{
    global_coupons_admin_guard();
    $values = array('coupon_id' => '', 'code' => '', 'description' => '', 'discount_type' => 'percent', 'amount' => '10', 'rule_type' => 'first_order', 'rule_value' => '3', 'start_date' => '', 'end_date' => '', 'emails' => '', 'template' => 'custom');
    if (isset($_GET['edit']) && is_scalar($_GET['edit'])) {
        $coupon = new WC_Coupon(absint($_GET['edit']));
        if (global_coupons_is_global($coupon) && current_user_can('edit_post', $coupon->get_id())) {
            $rule = global_coupons_rule($coupon);
            $values = array_merge($values, array('coupon_id' => $coupon->get_id(), 'code' => $coupon->get_code(), 'description' => empty($rule['legacy']) ? $coupon->get_description() : '', 'discount_type' => $coupon->get_discount_type(), 'amount' => $coupon->get_amount(), 'rule_type' => $rule['type'], 'rule_value' => $rule['value'] ?? '', 'start_date' => $rule['start'] ?? '', 'end_date' => $rule['end'] ?? '', 'emails' => implode(', ', (array)($rule['emails'] ?? array()))));
        }
    }
    $values = array_merge($values, $GLOBALS['gc_editor_input'] ?? array());
    echo '<div class="wrap gc-admin"><h1>' . esc_html__('Personal coupons, ready in one form', 'global-coupons-for-woocommerce') . '</h1>';
    echo '<p>' . esc_html__('Create an offer, choose who qualifies, and let customers find it under My Account → Coupons.', 'global-coupons-for-woocommerce') . '</p>';
    if (isset($_GET['gc_saved'])) {
        echo '<div class="notice notice-success"><p>' . esc_html__('Coupon changes saved.', 'global-coupons-for-woocommerce') . '</p></div>';
    }
    if (isset($GLOBALS['gc_editor_error'])) {
        echo '<div class="notice notice-error" role="alert"><p>' . esc_html($GLOBALS['gc_editor_error']) . '</p></div>';
    }
    echo '<form method="post" class="gc-editor">';
    wp_nonce_field('gc_editor');
    echo '<input type="hidden" name="coupon_id" value="' . esc_attr($values['coupon_id']) . '">';
    echo '<h2>' . esc_html($values['coupon_id'] ? __('Edit coupon', 'global-coupons-for-woocommerce') : __('Create your first offer', 'global-coupons-for-woocommerce')) . '</h2>';
    echo '<div class="gc-field"><label for="gc-template">' . esc_html__('Start with a campaign', 'global-coupons-for-woocommerce') . '</label><select name="template" id="gc-template">';
    foreach (array('custom' => __('Custom offer', 'global-coupons-for-woocommerce'), 'welcome' => __('First order: 10% off', 'global-coupons-for-woocommerce'), 'loyalty' => __('After 3 orders: 10% off', 'global-coupons-for-woocommerce'), 'spend' => __('After 500 spent: 10% off', 'global-coupons-for-woocommerce')) as $key => $label) {
        echo '<option value="' . esc_attr($key) . '" ' . selected($values['template'], $key, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select><p class="description">' . esc_html__('Templates fill editable defaults. Amounts use your store currency.', 'global-coupons-for-woocommerce') . '</p></div>';
    global_coupons_admin_field('code', __('Coupon code (GC_ is added automatically)', 'global-coupons-for-woocommerce'), $values['code'], 'text', 'required maxlength="200"');
    global_coupons_admin_field('description', __('Customer-facing description', 'global-coupons-for-woocommerce'), $values['description']);
    echo '<div class="gc-field"><label for="gc-discount_type">' . esc_html__('Discount type', 'global-coupons-for-woocommerce') . '</label><select name="discount_type" id="gc-discount_type">';
    foreach (array('percent' => __('Percentage', 'global-coupons-for-woocommerce'), 'fixed_cart' => __('Fixed cart discount', 'global-coupons-for-woocommerce')) as $key => $label) {
        echo '<option value="' . esc_attr($key) . '" ' . selected($values['discount_type'], $key, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></div>';
    global_coupons_admin_field('amount', __('Discount amount', 'global-coupons-for-woocommerce'), $values['amount'], 'number', 'min="0.01" step="0.01" required');
    echo '<div class="gc-field"><label for="gc-rule_type">' . esc_html__('Customer requirement', 'global-coupons-for-woocommerce') . '</label><select name="rule_type" id="gc-rule_type">';
    foreach (global_coupons_rule_types() as $key => $label) {
        echo '<option value="' . esc_attr($key) . '" ' . selected($values['rule_type'], $key, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></div><div data-gc-rules="orders spend reviews membership">';
    global_coupons_admin_field('rule_value', __('Required amount, count or years', 'global-coupons-for-woocommerce'), $values['rule_value'], 'number', 'min="0.01" step="any"');
    echo '</div><div data-gc-rules="dates">';
    global_coupons_admin_field('start_date', __('Start date (store timezone)', 'global-coupons-for-woocommerce'), $values['start_date'], 'date');
    global_coupons_admin_field('end_date', __('End date (inclusive)', 'global-coupons-for-woocommerce'), $values['end_date'], 'date');
    echo '</div><div data-gc-rules="emails">';
    global_coupons_admin_field('emails', __('Customer emails, separated by commas', 'global-coupons-for-woocommerce'), $values['emails']);
    echo '</div><p>' . esc_html__('New offers are limited to one use per customer and cannot be combined. More WooCommerce restrictions can be edited using the native coupon editor.', 'global-coupons-for-woocommerce') . '</p>';
    echo '<button name="gc_action" value="save" class="button button-primary">' . esc_html__('Save coupon and rule', 'global-coupons-for-woocommerce') . '</button>';
    if ($values['coupon_id']) {
        echo ' <a class="button" href="' . esc_url(admin_url('admin.php?page=global-coupons-admin-page')) . '">' . esc_html__('New coupon', 'global-coupons-for-woocommerce') . '</a>';
    }
    echo '</form><h2>' . esc_html__('Your global coupons', 'global-coupons-for-woocommerce') . '</h2><div class="gc-table-scroll"><table class="widefat striped"><thead><tr>';
    foreach (array(__('Code', 'global-coupons-for-woocommerce'), __('Discount', 'global-coupons-for-woocommerce'), __('Rule', 'global-coupons-for-woocommerce'), __('Actions', 'global-coupons-for-woocommerce')) as $label) {
        echo '<th scope="col">' . esc_html($label) . '</th>';
    }
    echo '</tr></thead><tbody>';
    $coupons = global_coupons_get_all_global_coupons();
    foreach ($coupons as $coupon) {
        $id = $coupon->get_id();
        echo '<tr><td><code>' . esc_html($coupon->get_code()) . '</code></td><td>' . ($coupon->is_type('percent') ? esc_html($coupon->get_amount()) . '%' : wp_kses_post(wc_price($coupon->get_amount()))) . '</td><td>' . esc_html(global_coupons_rule_summary($coupon)) . '</td><td>';
        echo '<a href="' . esc_url(add_query_arg('edit', $id, admin_url('admin.php?page=global-coupons-admin-page'))) . '">' . esc_html__('Edit offer', 'global-coupons-for-woocommerce') . '</a> · <a href="' . esc_url(get_edit_post_link($id)) . '">' . esc_html__('WooCommerce settings', 'global-coupons-for-woocommerce') . '</a>';
        echo '<form method="post" class="gc-inline">';
        echo '<input type="hidden" name="_wpnonce" value="' . esc_attr(wp_create_nonce('gc_editor')) . '">';
        echo '<input type="hidden" name="coupon_id" value="' . esc_attr($id) . '"><button name="gc_action" value="trash" class="button-link-delete" data-gc-confirm="' . esc_attr__('Move this coupon to the trash?', 'global-coupons-for-woocommerce') . '">' . esc_html__('Trash', 'global-coupons-for-woocommerce') . '</button></form></td></tr>';
    }
    if (!$coupons) {
        echo '<tr><td colspan="4">' . esc_html__('No offers yet. Choose a template above to get started.', 'global-coupons-for-woocommerce') . '</td></tr>';
    }
    echo '</tbody></table></div>' . global_coupons_readme_part_1() . '</div>';
}

function global_coupons_admin_preview()
{
    global_coupons_admin_guard();
    echo '<div class="wrap gc-admin"><h1>' . esc_html__('Customer preview', 'global-coupons-for-woocommerce') . '</h1><p>' . esc_html__('This preview uses your account. Hidden and unconfigured offers are shown here for administrators only. Sign in as a test customer to check visibility and cart behavior.', 'global-coupons-for-woocommerce') . '</p><p><a href="' . esc_url(wc_get_account_endpoint_url('my-global-coupons')) . '">' . esc_html__('Open My Account coupons', 'global-coupons-for-woocommerce') . '</a></p>';
    echo global_coupons_my_account_page();
    echo '</div>';
}

function global_coupons_admin_reports()
{
    global_coupons_admin_guard();
    echo '<div class="wrap gc-admin">' . global_coupons_reports() . '</div>';
}

function global_coupons_admin_settings()
{
    global_coupons_admin_guard();
    if (isset($_GET['gc_reset_done'])) {
        echo '<div class="notice notice-success"><p>' . esc_html__('Default labels restored.', 'global-coupons-for-woocommerce') . '</p></div>';
    }
    echo '<div class="wrap gc-admin"><h1>' . esc_html__('Coupon labels and colors', 'global-coupons-for-woocommerce') . '</h1><form action="options.php" method="post">';
    settings_fields('global_coupons_group');
    do_settings_sections('global-coupons-settings');
    submit_button();
    echo '</form><form method="post">';
    wp_nonce_field('gc_reset');
    echo '<button class="button" name="gc_reset" value="1">' . esc_html__('Restore defaults', 'global-coupons-for-woocommerce') . '</button></form></div>';
}

add_action('admin_init', function () {
    register_setting('global_coupons_group', 'global_coupons', array('sanitize_callback' => 'global_coupons_sanitize_settings'));
    add_settings_section('gc_labels', __('Labels and colors', 'global-coupons-for-woocommerce'), '__return_false', 'global-coupons-settings');
    foreach (global_coupons_defaults() as $key => $default) {
        $color_labels = array('th_bg' => __('Card accent and button color', 'global-coupons-for-woocommerce'), 'th_text' => __('Button text color', 'global-coupons-for-woocommerce'));
        add_settings_field($key, esc_html($color_labels[$key] ?? $default), function () use ($key) {
            echo '<input id="gc-setting-' . esc_attr($key) . '" class="regular-text" type="text" name="global_coupons[' . esc_attr($key) . ']" value="' . esc_attr(global_coupons_label($key)) . '">';
        }, 'global-coupons-settings', 'gc_labels', array('label_for' => 'gc-setting-' . $key));
    }
});
