<?php
$users = get_users(
    array()
);

$bookings = $this->get_bookings;

?>

<a href="<?php echo site_url('/my-account') ?>" target="_blank" class="vhs_dashboard"> Enter a New Reservation for <?php echo date('Y') ?></a>

<table>
    <thead>
        <tr>
            <th colspan="6">Member Standings for Scheduling Year <?php echo date('Y') ?></th>
        </tr>
        <tr>
            <th>Member</th>
            <th>% of ownership</th>
            <th>Days in Acct.</th>
            <th>Days Used</th>
            <th>Days Avail.</th>
            <th>Show Rez.</th>
        </tr>
    </thead>
    <tbody>
        <?php
        if (!empty($users)) :
            foreach ($users as $user) :
                if (!get_user_meta($user->ID, 'vhs_user_pts', true)) {
                    update_user_meta($user->ID, 'vhs_user_pts', 0);
                }
                if (!get_user_meta($user->ID, 'vhs_user_percentage', true)) {
                    update_user_meta($user->ID, 'vhs_user_percentage', 0);
                }
                if (!get_user_meta($user->ID, 'vhs_user_code', true)) {
                    update_user_meta($user->ID, 'vhs_user_code', 'N/A');
                }
                $spent_pts = 0;
                if (!empty($bookings)) {
                    foreach ($bookings as $booking) {
                        $now_year = intval(date('Y'));
                        $booking_create = intval(date('Y', strtotime($booking->booking_start)));
                        if ($booking->user_id == $user->ID && $now_year == $booking_create) {
                            $spent_pts += floatval($booking->spent_pts);
                        }
                    }
                }
                $refunds = floatval(get_user_meta($user->ID, 'vhs_user_refund', true));
                $acc_pts = floatval(get_user_meta($user->ID, 'vhs_user_pts', true));
                $user_canceled = floatval(get_user_meta($user->ID, 'vhs_user_canceled', true));
                $pts = $acc_pts + $refunds - $spent_pts - $user_canceled;
                $share = 0 ;
                $group = get_user_meta($user->ID, 'vhs_user_group', true);

                if($group == 'A'){
                    $share = floatval(6.25);
                }elseif($group == 'B'){
                    $share = floatval(12.5);
                }elseif($group == 'C'){
                    $share = floatval(25);
                }
        ?>
                <tr>
                    <td>
                        <?php echo '(' . get_user_meta($user->ID, 'vhs_user_code', true) . ') ' . $user->data->display_name; ?>
                    </td>
                    <td align="center">
                        <?php echo $share . '%'; ?>
                    </td>
                    <td align="center">
                        <?php echo $acc_pts . ' Days'; ?>
                    </td>
                    <td align="center">
                        <?php echo $acc_pts - $pts . ' Days'; ?>
                    </td>
                    <td align="center">
                        <?php echo $pts . ' Days' ?>
                    </td>
                    <td width="120px">
                        <button data-id="<?php echo $user->ID; ?>" data-year="<?php echo date('Y');?>" class="vhs_show_rez">Show</button>
                    </td>
                </tr>
        <?php
            endforeach;
        endif;
        ?>
    </tbody>
</table>
<div class="vhs_popup_container">
    <div class="vhs_popup_inner">
        <button type="button" class="vhs_button vhs_close_popup"><i class="fa-solid fa-angle-left"></i></button>
        <table>
            <tbody>
                <tr>
                    <td style="font-weight: bold ">Name:</td>
                    <td class="vhs_popup_name"></td>
                </tr>
                <tr>
                    <td style="font-weight: bold ">Group:</td>
                    <td class="vhs_popup_group"></td>
                </tr>
                <tr>
                    <td colspan="2" style="padding: 20px">
                        <div id="vhs_popup_calendar">

                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<table class="vhs_my_bookings">
    <thead>
        <tr>
            <th colspan="6">My Bookings for <?php echo date('Y');?></th>
        </tr>
        <tr>
            <th>Sn</th>
            <th>Booking Time (Mountain Time)</th>
            <th>Booking Start</th>
            <th>Booking End</th>
            <th>Booked Days</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php
        global $wpdb;
        $user_table = $wpdb->prefix . 'vhs_bookings';
        $user_id = get_current_user_id();
        $user_bookings = $wpdb->get_results("SELECT * FROM $user_table WHERE user_id = '$user_id'");

        if (!empty($user_bookings)) : ?>
            <?php
            $i = 1 ;
            foreach ($user_bookings as $booking) :
                $now_year = date('Y');
                $booking_create = date('Y', strtotime($booking->booking_start));

                if ($booking->user_id == $user_id && $now_year == $booking_create) :
                    $booking_time = $booking->booking_create;
                    $org_timezone = new DateTimeZone('UTC');
                    $dateTimeOrg = new DateTime($booking_time, $org_timezone);
                    $target_timezone = new DateTimeZone('America/Denver');
                    $dateTimeOrg->setTimezone($target_timezone);
                    $convertBookingTime = $dateTimeOrg->format('M j, Y | g:iA');

            ?>
                    <tr>
                        <td align="center"><?php echo $i; ?></td>
                        <td align="center"><?php echo $convertBookingTime; ?></td>
                        <td align="center"><?php echo date('M j, Y', strtotime($booking->booking_start)); ?></td>
                        <td align="center"><?php echo date('M j, Y', strtotime($booking->booking_end)); ?></td>
                        <td align="center"><?php echo $booking->booking_days . ' days'; ?></td>
                        <td width="120px" align="center">
                            <span data-id="<?php echo $booking->id; ?>" data-days="<?php echo $booking->booking_days; ?>" data-start="<?php echo date('m/d/Y', strtotime($booking->booking_start)); ?>" data-end="<?php echo date('m/d/Y', strtotime($booking->booking_end)); ?>" class="edit_booking_btn"><i class="fa-regular fa-pen-to-square"></i></span>
                            <span data-id="<?php echo $booking->id; ?>" class="vhs_cancel_booking"><i class="fa-solid fa-trash"></i></span>
                        </td>
                    </tr>
            <?php
                    $i++ ;
                endif;
            endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<div class="edit_booking_dialog">
    <div class="vhs_form_group">
        <label>Reduce Days:</label>
        <input min="1" type="number" id="vhs_reduced_days" required autocomplete="off" />
    </div>
    <div class="vhs_form_group vhs_radio_group">
        <label>
            <input type="radio" name="edit_from" value="start" class="edit_from">
            From Start
        </label>
        <label>
            <input type="radio" name="edit_from" value="end" class="edit_from" checked>
            From End
        </label>
    </div>
    <button class="update_booking">Update</button>
</div>
