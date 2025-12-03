<?php
    /**
     * @package VHS Admin Settings
     * 
     */

     if(!defined('ABSPATH')){
        return ;
     }

     class VHS_Admin_Settings{
        function __construct()
        {
            add_action('admin_menu', [$this, 'vhs_admin_settings']);
            add_filter('manage_users_columns', [$this, 'vhs_user_columns']);
            add_filter('manage_users_custom_column', [$this, 'vhs_user_columns_content'], 10, 3);
            add_action('admin_enqueue_scripts', [$this, 'vhs_admin_script']);

            add_action('wp_ajax_vhs_update_user', [$this, 'vhs_update_user']);
            add_action('wp_ajax_vhs_delete_booking_admin', [$this, 'vhs_delete_booking_admin']);
        }

        function vhs_admin_script(){
            wp_enqueue_style('vhs_datepickr_styles', '//code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css', array(), null, 'all');
            wp_enqueue_script('jquery');
            wp_enqueue_script('vhs_datepicker', 'https://code.jquery.com/ui/1.13.2/jquery-ui.js', array(), null, true);
            wp_enqueue_script('vhs_admin_script', vhs_url . 'assets/admin.js', array(), time(), true);
            wp_localize_script( 'vhs_admin_script', 'vhs_admin', [
                'ajax' => admin_url('admin-ajax.php')
            ]);
        }

        function vhs_delete_booking_admin(){
            global $wpdb ;
            $table = $wpdb->prefix . 'vhs_bookings';
            $id = $_POST['id'];
            $delete = "DELETE FROM $table WHERE id = '$id'" ;
            $wpdb->query($delete);
            wp_die();
        }

        function vhs_update_user(){
            $user_id = $_POST['user_id'];
            $group = $_POST['group'];
            $inputPTS = $_POST['inputPTS'];
            update_user_meta($user_id, 'vhs_user_group', $group);
            update_user_meta($user_id, 'vhs_user_pts', $inputPTS);
            wp_die();
        }

        function vhs_user_columns($columns){
            unset($columns['posts']);
            $columns['vhs_group'] = 'Member Group';
            $columns['vhs_share'] = '% of ownership';
            $columns['vhs_balance'] = 'Days Balance';
            $columns['vhs_user_code'] = 'User Code';
            $columns['vhs_color_code'] = 'Color Code';
            $columns['vhs_update'] = 'Action';
            return $columns ;
        }

        function vhs_user_columns_content($output, $column_name, $user_id){
            switch($column_name){
                case 'vhs_group':
                    $group = get_user_meta($user_id, 'vhs_user_group', true) ? get_user_meta($user_id, 'vhs_user_group', true) : 'A';
                    $html = '<select id="vhs_user_group_'.$user_id.'">';
                    $html .= '<option value="A">Group A</option>';
                    $html .= '<option value="B">Group B</option>';
                    $html .= '<option value="C">Group C</option>';
                    $html .= '</select>';
                    $html .= '<script>jQuery("#vhs_user_group_'.$user_id.'").val("'.$group.'").change()</script>';
                    $output = $html  ;
                    break ;
                case 'vhs_balance':                    
                    $user_pts = get_user_meta($user_id, 'vhs_user_pts', true) ? floatval(get_user_meta($user_id, 'vhs_user_pts', true)): 0 ;
                    $output = '<input id="vhs_pts_input_'.$user_id.'" style="width:55px; padding-right: 0 ;" type="number" min="0" value="'.$user_pts.'" required/>' . '&nbsp; Days';
                    break ;
                case 'vhs_user_code':
                    $output = get_user_meta($user_id, 'vhs_user_code', true) ? get_user_meta($user_id, 'vhs_user_code', true) : 'N/A';
                    break;
                case 'vhs_color_code':
                    $output = get_user_meta($user_id, 'vhs_color_code', true) ? get_user_meta($user_id, 'vhs_color_code', true) : '000000';
                    $output = '<p style="text-align: center ; display: inline-block ;background-color: #'.$output.'; color: #fff ; margin-bottom: 0 ; padding: 5px 15px; ">'.$output.'</p>';
                    break;
                case 'vhs_update': 
                    $output = '<button type="button" data-id="'.$user_id.'" class="button button-secondary vhs_update_user">Update</button>';
                    break;
                case 'vhs_share': 
                    $group = get_user_meta($user_id, 'vhs_user_group', true);
                    $share = 0 ;
                    if($group == 'A'){
                        $share = 6.25;
                    }elseif($group == 'B'){
                        $share = 12.5;
                    }elseif($group == 'C'){
                        $share = 25;
                    }
                    $output = floatval($share) . '%';
                    break;
                default: 
                    return $output;
            }
            return $output ;
        }

        function vhs_admin_settings(){
            add_menu_page( 'Vacation Booking', 'Vacation Booking', 'manage_options', 'vhs-settings', [$this, 'vhs_settings_callback'], 'dashicons-calendar', 99 );
        }

        function vhs_settings_callback(){
            global $wpdb ;
            $table = $wpdb->prefix . 'vhs_bookings';
            $bookings = $wpdb->get_results("SELECT * FROM $table") ;
            if($_SERVER['REQUEST_METHOD'] == 'POST'){
                $start = new DateTime($_POST['vhs_start_booking']);
                $end = new DateTime($_POST['vhs_end_booking']);
                $user_id = $_POST['vhs_booking_user'];
                $difference = $start->diff($end);
                $days = $difference->format('%a');
                $current = date('Y-m-d H:i:s');
                $error = '';
                if(!empty($bookings)){
                    foreach($bookings as $booking){
                        $booking_start = new DateTime($booking->booking_start);
                        $booking_end = new DateTime($booking->booking_end);
                        $user_name = get_user_by('id', $booking->user_id)->display_name;
                        if ($start >= $booking_start && $start < $booking_end) {
                            $error = 'Slot already booked by ' . $user_name;
                        }
                    }
                }

                if ($error) {
                    echo '<script>alert("'.$error.'")</script>';
                } else {
                    $start = date_format($start, 'Y-m-d');
                    $end = date_format($end, 'Y-m-d');
                    $insert = "INSERT INTO $table (id, booking_start, booking_end, booking_days, spent_pts, booking_create, user_id) VALUES (NULL, '$start', '$end', '$days', '$days', '$current', '$user_id')";
                    $wpdb->query($insert);
                    echo '<script>alert("Booking Successfull")</script>';
                }
            }

            ?>
                <div class="wrap">
                    <h2>Vacation Home Booking</h2>
                    <hr>
                    <?php              
                        $bookings = $wpdb->get_results("SELECT * FROM $table") ;          
                    ?>
                        <style>
                            .vhs_admin_table{
                                border-collapse: collapse;
                                width: 100% ;
                            }

                            .vhs_admin_table td, .vhs_admin_table th{
                                border: 1px solid #d9d9d9 ;
                                padding: 10px ;
                                text-align: center;
                                background-color: #fff;
                            }
                        </style>
                        <form action="" method="POST" style="margin-bottom: 20px ; display: flex; align-items: center ; gap: 15px">
                            <input type="text" name="vhs_start_booking" id="vhs_start_booking" placeholder="Booking Start" autocomplete="off" required>
                            <input type="text" name="vhs_end_booking" id="vhs_end_booking" placeholder="Booking End" autocomplete="off" required>
                            <select name="vhs_booking_user" id="vhs_booking_user">
                                <?php 
                                    $users = get_users(array());
                                    if(!empty($users)):
                                        foreach($users as $user):
                                            echo '<option value="'.$user->ID.'">'.$user->data->display_name.'</option>';
                                        endforeach;
                                    endif;
                                ?>
                            </select>
                            <button type="submit" class="button button-primary">Book</button>
                        </form>
                        <table class="vhs_admin_table">
                            <thead>
                                <tr>
                                    <th width="40px">ID</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Create Date</th>
                                    <th>Booking Days</th>
                                    <th>Spent DAYS</th>
                                    <th>Member ID</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(!empty($bookings)):?>
                                <?php foreach($bookings as $booking):?>
                                <tr>
                                    <td><?php echo $booking->id;?></td>                      
                                    <td><?php echo date('M j, Y', strtotime($booking->booking_start));?></td>                      
                                    <td><?php echo date('M j, Y', strtotime($booking->booking_end));?></td>                      
                                    <td><?php echo date('M j, Y | g:iA', strtotime($booking->booking_create));?></td>                      
                                    <td><?php echo $booking->booking_days;?> days</td>                      
                                    <td><?php echo $booking->spent_pts;?></td>                      
                                    <td><?php echo get_user_by('id', $booking->user_id)->data->user_login;?></td> 
                                    <td align="center" style="color: red; cursor: pointer ;">
                                        <span class="admin_del_booking" data-id="<?php echo $booking->id;?>">Remove</span>                         
                                    </td>                     
                                </tr>
                                <?php endforeach ;?>
                                <?php endif;?>
                            </tbody>
                        </table>
                </div>
            <?php
            
        }


     }
?>