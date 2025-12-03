<?php

/**
 * My Account Dashboard
 *
 * Shows the first intro screen on the account dashboard.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/dashboard.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woo.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 4.4.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}
?>


<div id="vhs_calendar"></div>
<form class="vhs_booking_form" action="" method="post">
    <label class="vhs_label">Book your trip: </label>
    <div class="vhs_form_group">
        <label for="vhs_booking_start">Start date:</label>
        <input type="text" name="vhs_booking_start" id="vhs_booking_start" required autocomplete="off"/>
    </div>
    <div class="vhs_form_group">
        <label for="vhs_booking_end">End date:</label>
        <input type="text" name="vhs_booking_end" id="vhs_booking_end" class="vhs_disabled" required autocomplete="off"/>
    </div>
    <input type="hidden" id="vhs_user_id" value="<?php echo get_current_user_id();?>">
    <button type="submit" class="vhs_submit button button-primary">Book</button>
</form>