<?php
defined('ABSPATH') || exit;
function global_coupons_readme_part_1()
{
    return '<aside class="gc-help"><h2>' . esc_html__('How it works', 'global-coupons-for-woocommerce') . '</h2><ol><li>'
        . esc_html__('Choose a template, enter your discount and save the offer.', 'global-coupons-for-woocommerce') . '</li><li>'
        . esc_html__('Customers sign in and open My Account → Coupons. Selected-customer offers are hidden from everyone else.', 'global-coupons-for-woocommerce') . '</li><li>'
        . esc_html__('Requirements are checked again when the coupon is used. Standard WooCommerce limits still apply.', 'global-coupons-for-woocommerce') . '</li></ol><p>'
        . esc_html__('Order rules count processing and completed orders. Lifetime spend deducts refunds on those orders. Review rules count approved product reviews linked to the account. Date ranges include the full end date in your store timezone.', 'global-coupons-for-woocommerce')
        . '</p><p>' . esc_html__('Existing GC_ coupons retain their supported legacy rules until you edit them. Changing a rule does not erase usage history. Review and save unconfigured coupons before offering them to customers.', 'global-coupons-for-woocommerce') . '</p></aside>';
}
