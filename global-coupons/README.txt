=== Global Coupons for WooCommerce ===
Contributors: mrebabi
Author URI: https://github.com/MrEbabi
Tags: woocommerce, coupons, my account, loyalty, first order
Requires at least: 5.8
Requires PHP: 7.4
Tested up to: 7.1.5
Stable tag: 1.5.0
License: GPL2
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: global-coupons-for-woocommerce

Show personal coupons in WooCommerce My Account. Create first-order and loyalty offers in one form.

== Description ==

Help customers find their discounts instead of searching for coupon codes.

Global Coupons adds a Coupons section to WooCommerce My Account. Customers see mobile-friendly offer cards, understand what they need to qualify, and apply an available coupon to their cart.

= Create your first offer in one form =

Choose a starting campaign, adjust the discount and save:
* First order: 10% off for a customer's first processing or completed order.
* Repeat purchases: 10% off after 3 processing/completed orders.
* Lifetime spend: 10% off after spending 500 in your store currency.

Templates are editable starting points. New offers default to one use per customer and cannot be combined with other coupons.

= Choose who qualifies =

Each global coupon has one customer rule:
* First order
* Minimum processing/completed order count
* Minimum lifetime spend on those orders, less refunds
* Approved product reviews linked to the customer's account
* Years of membership
* Date range, including the full end date in the store timezone
* Selected customer email addresses

Selected-customer offers are hidden from other customers. Other offers can appear before the customer qualifies, with their current progress.

= Use the WooCommerce tools you already know =

Global coupons use the GC_ code prefix and native WooCommerce coupon objects. Standard expiry dates, usage limits, product restrictions and cart requirements still apply. Customer rules are checked when a coupon is used, including when its code is entered directly.

Existing supported legacy rules are read automatically. When you edit a legacy offer in the new editor, its previous rule and email restrictions are backed up in coupon metadata.

= Built for your customer account =

* Responsive coupon cards with clear requirements and apply buttons
* Existing account tabs, including Downloads and third-party tabs, are preserved
* Translatable interface and customizable labels and card colors
* Paginated order reports using WooCommerce APIs, compatible with HPOS
* No store-wide customer scan when a customer views coupons

== Installation ==

1. Install and activate WooCommerce.
2. Install and activate Global Coupons for WooCommerce.
3. Open Global Coupons in WordPress Admin.
4. Choose a campaign, enter the code and discount, and save.
5. Sign in as a test customer and open My Account → Coupons.
6. Add products to the cart and apply an eligible offer.

== Frequently Asked Questions ==

= What platform versions does this release target? =
WordPress 7.1.5 and WooCommerce 11.3.0. Minimum requirements are WordPress 5.8, PHP 7.4 and WooCommerce 6.2.

= Will my existing coupons change? =
Regular coupons without the GC_ prefix are unaffected. Supported legacy GC_ rules continue to work. Editing an offer preserves WooCommerce usage history and standard restrictions. Unconfigured or unrecognized GC_ coupons must be given a supported rule before customers can use them.

= Can guest customers use global coupons? =
No. Customers must sign in so order history, reviews and membership can be checked against their account. Guest orders and guest reviews are not automatically linked by matching email.

= What does first order mean? =
The account has no processing or completed orders. Pending, failed and cancelled orders do not count. This is not a check of every historical order status.

= Can I use several customer rules on one coupon? =
This version supports one customer rule per global coupon. Standard WooCommerce product, cart, expiry and usage restrictions can be added in the native coupon editor.

= Why is a coupon not usable in my cart? =
Qualifying for the customer rule does not guarantee the cart meets the coupon's minimum spend, product restrictions or other WooCommerce requirements. Cards show the validation reason where available.

= How are older email restrictions handled? =
For recognized legacy dynamic rules, old generated customer lists are replaced at runtime by the customer rule check; they are not rewritten during page views. Legacy selected-customer lists are retained as the audience rule. New native WooCommerce email restrictions remain in force.

= Can I translate or customize the interface? =
Interface strings use the plugin text domain. Labels and card colors can also be changed in Global Coupons → Settings. Your existing customized labels are retained.

= How can I get support? =
Use the WordPress.org support forum or email globalcoupons@mrebabi.com. Include your WordPress, WooCommerce and plugin versions, the rule type and reproduction steps. Do not send customer data or passwords.

== Screenshots ==
1. Personal coupon cards in My Account, with an available offer and loyalty progress.
2. Create a coupon and customer requirement in one form.
3. Start from first-order, repeat-purchase or lifetime-spend campaigns.

== Changelog ==

= 1.5.0 =
* Added a single coupon editor with three editable campaign templates.
* Added responsive customer coupon cards with requirements, progress and cart validation.
* Enforced customer rules during WooCommerce coupon validation without store-wide customer scans.
* Preserved existing My Account tabs and supported legacy coupon rules.
* Fixed selected-customer visibility, membership calculation and inclusive store-timezone date ranges.
* Replaced global animation styles with small, scoped styles on relevant screens.
* Added translatable labels, settings sanitization and paginated HPOS-safe order reports.
* Updated minimum requirements to WordPress 5.8, PHP 7.4 and WooCommerce 6.2.

= 1.4.3 =
- Updated compatibility information for WordPress **7.1.5** and WooCommerce **11.3.0**

= 1.4.2 =
- Updated compatibility information for WordPress **7.1.3** and WooCommerce **11.2.1**

= 1.4.1 =
- Tested with WordPress **7.0** and WooCommerce **10.8.1**
- Added nonce validation to the coupon application form
- Limited review-based coupon rules to approved WooCommerce product reviews
- Improved rewrite rule handling to run only during plugin activation and deactivation
- Updated the minimum required WooCommerce version to 3.0
- Removed unused code and unnecessary PHP closing tags
- Updated plugin icon and banner assets

= 1.4.0 =
- Tested with WordPress **6.9** and WooCommerce **10.3.6**
- Improved compatibility with new WooCommerce features
- Stability improvements and small performance fixes
- Updated readme for SEO and clearer plugin presentation

= 1.3.6 =
- Tested with WordPress 6.8.3 and WooCommerce 9.x
- Minor UI and performance improvements
- Enhanced readme & SEO optimization

= 1.3.5 =
- Updated tested WordPress and WooCommerce versions

= 1.3.0 =
- Added “Required Years of Membership” restriction
- Added related UI and settings fields

= 1.2.x and below =
- “You Have” feature added
- Report sections added
- New translations and customization options
- Various bug fixes

== Upgrade Notice ==

= 1.5.0 =
New coupon editor, campaign templates and customer coupon cards. Customer rules are now enforced at coupon use. Test legacy offers and customer checkout on staging before updating a live store.
