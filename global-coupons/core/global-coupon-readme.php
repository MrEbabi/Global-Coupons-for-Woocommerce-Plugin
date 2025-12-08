<?php

function global_coupons_readme_part_1()
{
    $content = "<div class='helps'>";
    $content .= "<ul><li><b>You can edit your existing coupons from Global Coupons section to restrict them by selecting the <u>properties</u> below:</b></li></ul>";

    $content .= "<ol>";

    $content .= "<li><b>First Order:</b> When selected, the coupon becomes active only for customers who have no orders. <u>Regular Input: Checking the box.</u></li>";

    $content .= "<li><b>Number of Orders:</b> Activates only if the customer has at least the required number of orders. Example: 7 Orders. A customer with 5 orders will see it as inactive until reaching 7 orders. <u>Regular Input: Positive Integer</u></li>";

    $content .= "<li><b>Amount of Orders:</b> Activates only if the total order amount reaches the required minimum. Example: 300 USD. A customer with 250 USD total will see it inactive until reaching 300 USD. <u>Regular Input: Positive Integer</u></li>";

    $content .= "<li><b>Special For You:</b> This coupon is visible only to specified customers. Others cannot see it at all. <u>Regular Input: test@test.com,test2@test2.com,test3@test3.com</u></li>";

    $content .= "<li><b>Number of Reviews:</b> Activates only if the customer has submitted enough product/post reviews. Example: 5 Reviews. A customer with 3 reviews will see it inactive until reaching 5. <u>Regular Input: Positive Integer</u></li>";

    $content .= "<li><b>Activate Date Interval:</b> Coupon activates only between the defined start and end dates. Example: 30.06.2035–25.12.2035. Before the start date, users see it as inactive. <u>Regular Input: DD.MM.YYYY-DD.MM.YYYY</u></li>";

    $content .= "<li><b>Years of Membership:</b> Activates only if the customer has been registered long enough. Example: 2 Years. If the customer registered 3 years ago, the coupon appears active. <u>Regular Input: Positive Integer</u></li>";

    $content .= "</ol>";
    $content .= "</div>";

    return $content;
}

function global_coupons_readme_part_2()
{
    $content = "<div class='helps'>";
    $content .= "<ul><li><b>You can create or remove Global Coupons from the Coupon Operations section:</b></li></ul>";

    $content .= "<ol>";

    $content .= "<li><b>Create Global Coupon:</b> Works similar to standard WooCommerce coupon creation. Global Coupons are automatically created with the prefix 'GC_' so they are distinguished from normal coupons.</li>";

    $content .= "<li><b>Remove Global Coupon:</b> You may remove an existing Global Coupon. Be careful: removing may result in losing related order information.</li>";

    $content .= "<li><b>Extra:</b> You are not limited to using this panel. Any standard WooCommerce coupon you manually create with the prefix 'GC_' will automatically function as a Global Coupon.</li>";

    $content .= "</ol>";
    $content .= "</div>";

    return $content;
}

?>
