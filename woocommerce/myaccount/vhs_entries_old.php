<?php
$users = get_users(
    array()
);

$bookings = $this->get_bookings;
$old_year = new DateTime('Y');
$old_year->modify('-1 year');
?>

<table>
    <thead>
        <tr>
            <th colspan="6">Member Standings for Scheduling Year <?php echo $old_year->format('Y'); ?></th>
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
                        $now_year = date('Y');
                        $booking_create = date('Y', strtotime($booking->booking_start));
                        if ($booking->user_id == $user->ID && $now_year == $booking_create + 1) {
                            $spent_pts += $booking->spent_pts;
                        }
                    }
                }
                $acc_pts = floatval(get_user_meta($user->ID, 'vhs_trash_pts', true));
                $refund = floatval(get_user_meta($user->ID, 'vhs_trash_refund', true));
                $canceled = floatval(get_user_meta($user->ID, 'vhs_trash_canceled', true));
                $pts = $acc_pts - $spent_pts - $canceled + $refund;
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
                        <button data-id="<?php echo $user->ID; ?>" data-year="<?php echo $old_year->format('Y');?>" class="vhs_show_rez">Show</button>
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
            <th colspan="6">My Bookings for <?php echo $old_year->format('Y');?></th>
        </tr>
        <tr>
            <th>Sn</th>
            <th>Booking Time (Mountain Time)</th>
            <th>Booking Start</th>
            <th>Booking End</th>
            <th>Booked Days</th>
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
                if ($booking->user_id == $user_id && $now_year == $booking_create + 1) :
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
                    </tr>
            <?php
                    $i++;
                endif;
            endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>