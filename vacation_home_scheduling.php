<?php

/**
 * Plugin Name: Vaction Home Scheduling
 * Description: Schedule your desired time for the vaction home
 * Author: Mahim Zaman
 * Author URI: www.mahimzaman.com
 * Text Domain: vhc_text 
 */

if (!defined('ABSPATH')) {
    return;
}

include_once ABSPATH . 'wp-admin/includes/plugin.php';

if (is_plugin_inactive('woocommerce/woocommerce.php')) {
    add_action('admin_notices', function () {
        printf('<div class="notice notice-error"><p>Install and activate <code>WooCommerce</code> to use <code>Vacation Home Scheduling</code>.</p></div>');
    });
    return;
}

define('vhs_url', trailingslashit(plugin_dir_url(__FILE__)));
define('vhs_path', trailingslashit(plugin_dir_path(__FILE__)));

include(vhs_path . 'includes/class-admin-settings.php');

class VHS
{
    private $user_array;
    private $color_array;
    private $get_bookings;

    function __construct()
    {
        $this->user_array =  array();
        $this->color_array = array();
        global $wpdb;
        $table = $wpdb->prefix . 'vhs_bookings';
        $this->get_bookings = $wpdb->get_results("SELECT * FROM $table");


        add_action('wp_enqueue_scripts', [$this, 'vhs_public_script']);
        add_filter('gettext', [$this, 'vhs_replace_text']);
        add_filter('woocommerce_locate_template', [$this, 'vhs_override_woo_templates'], 10, 3);
        add_action('plugins_loaded', [$this, 'vhs_set_user_variables']);
        add_action('init', [$this, 'vhs_database_table']);

        // Account tabs
        add_filter('woocommerce_account_menu_items', [$this, 'vhs_account_menu_items']);
        add_action('woocommerce_edit_account_form', [$this, 'vhs_add_field_edit_account_form']);
        add_action('woocommerce_save_account_details', [$this, 'vhs_save_account_details']);
        add_action('woocommerce_edit_account_form_start', [$this, 'vhs_account_id']);
        add_action('init', [$this, 'vhs_add_entries_endpoint']);
        add_filter('query_vars', [$this, 'vhs_entries_query_vars'], 0);
        add_action('woocommerce_account_vhs_entries_endpoint', [$this, 'vhs_entries_content']);
        add_action('woocommerce_account_vhs_contacts_endpoint', [$this, 'vhs_contacts_content']);
        add_action('woocommerce_account_vhs_entries_old_endpoint', [$this, 'vhs_entries_old_content']);
        add_action('woocommerce_account_old_rez_endpoint', [$this, 'old_rez_content']);
        add_action('woocommerce_account_vhs_contacts_endpoint', [$this, 'vhs_contacts_content']);
        add_filter('woocommerce_save_account_details_required_fields', [$this, 'vhs_remove_fields']);

        // Loader 
        add_action('wp_body_open', [$this, 'vhs_loader']);

        // Ajax handlers 
        add_action('wp_ajax_vhs_book_vacation', [$this, 'vhs_book_vacation']);
        add_action('wp_ajax_nopriv_vhs_book_vacation', [$this, 'vhs_book_vacation']);
        add_action('wp_ajax_vhs_show_rez', [$this, 'vhs_show_rez']);
        add_action('wp_ajax_nopriv_vhs_show_rez', [$this, 'vhs_show_rez']);
        add_action('wp_ajax_vhs_cancel_booking', [$this, 'vhs_cancel_booking']);
        add_action('wp_ajax_nopriv_vhs_cancel_booking', [$this, 'vhs_cancel_booking']);
        add_action('wp_ajax_vhs_update_booking', [$this, 'vhs_update_booking']);
        add_action('wp_ajax_nopriv_vhs_update_booking', [$this, 'vhs_update_booking']);

        // Class init 
        add_action('init', [$this, 'vhs_classes']);
        add_action('init', [$this, 'vhs_update_pts_balance']);
    }

    function vhs_update_booking()
    {
        global $wpdb;
        $id = $_POST['id']; // Get booking id to be changed 
        $days = intval($_POST['days']); // Get new days
        $edit_from = $_POST['editFrom']; // Edit booking from
        $table = $wpdb->prefix . 'vhs_bookings'; // MySQL table 

        $old_entry = $wpdb->get_results("SELECT * FROM $table WHERE id = '$id'"); // Old entry for the booking id 
        $old_day_count = intval($old_entry[0]->booking_days); // Old - booking days
        $book_date = new DateTime($old_entry[0]->booking_create); // Old - booking creating days
        $db_start = new DateTime($old_entry[0]->booking_start);
        $db_end = new DateTime($old_entry[0]->booking_end);
        $update_start = $db_start->format('Y-m-d');
        $update_end = $db_end->format('Y-m-d');
        if ($edit_from == 'start') {
            $db_start->modify("+$days days");
            $update_start = $db_start->format('Y-m-d');
        } else {
            $db_end->modify("-$days days");
            $update_end = $db_end->format('Y-m-d');
        }

        $user_id = $old_entry[0]->user_id; //  Booking user ID 

        $day_gap = $old_day_count - $days; // Saved days

        $today = new DateTime();

        $diff_day = $today->diff($db_start);
        $diff_day = intval($diff_day->format('%a'));
        $user_refund = floatval(get_user_meta($user_id, 'vhs_user_refund', true));
        $user_canceled = floatval(get_user_meta($user_id, 'vhs_user_canceled', true));
        update_user_meta($user_id, 'vhs_user_canceled', $user_canceled + $days);

        // Convert new date into string 
        $today_string = $today->format('Y-m-d H:i:s');

        if ($book_date->format('Y-m-d') == $today->format('Y-m-d')) {
            update_user_meta($user_id, 'vhs_user_refund', $user_refund + $days);
        } elseif ($diff_day >= 30) {
            update_user_meta($user_id, 'vhs_user_refund', $user_refund + ($days / 2));
        }

        if ($day_gap == 0) {
            wc_add_notice('You cannot reduce the total booking, cancel the booking instead', 'error');
        } else {
            
            $update = ("UPDATE $table SET booking_days = '$day_gap', booking_start = '$update_start', booking_end = '$update_end', spent_pts = '$day_gap' WHERE id = '$id'");
            $wpdb->query($update);
            wc_add_notice('Update Succesfull', 'success');
        }

        wp_die();
    }

    function vhs_cancel_booking()
    {
        $id = $_POST['id'];
        global $wpdb;
        $table = $wpdb->prefix . 'vhs_bookings';
        $booking = $wpdb->get_results("SELECT * FROM $table WHERE id = '$id'");
        $user_id = $booking[0]->user_id;
        $today = new DateTime();

        $book_date = new DateTime($booking[0]->booking_create);
        $start = new DateTime($booking[0]->booking_start);
        $spent_pts = floatval($booking[0]->booking_days);

        $difference = $today->diff($start);
        $diff_day = $difference->format('%a');
        $user_refund = get_user_meta($user_id, 'vhs_user_refund', true);
        $user_refund = floatval($user_refund);
        $user_canceled = floatval(get_user_meta($user_id, 'vhs_user_canceled', true));
        update_user_meta($user_id, 'vhs_user_canceled', $user_canceled + $spent_pts);

        if ($book_date->format('Y-m-d') == $today->format('Y-m-d')) {
            update_user_meta($user_id, 'vhs_user_refund', $user_refund + $spent_pts);
        } elseif (intval($diff_day) >= 30) {
            update_user_meta($user_id, 'vhs_user_refund', $user_refund + ($spent_pts / 2));
        }

        $delete = "DELETE FROM $table WHERE id = '$id'";
        $wpdb->query($delete);
        wc_add_notice('Booking cancelled successfully!', 'success');
        wp_die();
    }

    function vhs_classes()
    {
        if (class_exists('VHS_Admin_Settings')) {
            new VHS_Admin_Settings();
        }
    }

    function vhs_remove_fields($required_fields)
    {
        unset($required_fields['account_display_name']);
        return $required_fields;
    }

    function vhs_show_rez()
    {
        $user_id = $_POST['user_id'];
        $bookings = $this->get_bookings;
        $year = $_POST['year'];
        $events = [];
        if (!empty($bookings)) {
            foreach ($bookings as $booking) {
                if ($booking->user_id == $user_id) {
                    $user_code = get_user_meta($booking->user_id, 'vhs_user_code', true);
                    $color_code = get_user_meta($booking->user_id, 'vhs_color_code', true);
                    $title = $user_code ? $user_code : 'N/A';
                    $booking_end = new DateTime($booking->booking_end);
                    $booking_end = $booking_end->modify('+1 days');
                    $booking_end = $booking_end->format('Y-m-d');
                    $events[] = array(
                        'title' => $title,
                        'start' => $booking->booking_start,
                        'end' => $booking_end,
                        'color' => $color_code ? '#' . $color_code : '#000000'
                    );
                }
            }
        }

        wp_send_json(array(
            'events' => $events,
            'name' => get_user_by('id', $user_id)->data->display_name,
            'group' => get_user_meta($user_id, 'vhs_user_group', true),
            'year' => $year
        ));
        wp_die();
    }

    function vhs_book_vacation()
    {
        $user_id = $_POST['user_id'];
        $start = new DateTime($_POST['start']);
        $end = new DateTime($_POST['end']);
        global $wpdb;
        $table = $wpdb->prefix . 'vhs_bookings';
        $bookings = $wpdb->get_results("SELECT * FROM $table");
        $difference = $start->diff($end);
        $days = $difference->format('%a');
        $days = $days + 1;
        $spent_days = floatval($days);
        $current = date('Y-m-d H:i:s');
        $error = '';
        $spent_pts = 0;
        $pts = floatval(get_user_meta($user_id, 'vhs_user_pts', true));
        $refunds = floatval(get_user_meta($user_id, 'vhs_user_refund', true));
        $user_canceled = floatval(get_user_meta($user_id, 'vhs_user_canceled', true));
        $query = $wpdb->get_results("SELECT spent_pts, booking_start FROM $table WHERE user_id = '$user_id'");
        if(!empty($query)){
            foreach($query as $item){
                $year_now = intval(date('Y'));
                $booking_start = intval(date('Y', strtotime($item->booking_start)));
                if($year_now == $booking_start){
                    $spent_pts += floatval($item->spent_pts);
                }
            }
        }

        $user_balance = $pts + $refunds - $spent_pts - $user_canceled  ;


        if (floatval($user_balance) >= $spent_days) {
            if (!empty($bookings)) {
                foreach ($bookings as $booking) {
                    $booking_start = new DateTime($booking->booking_start);
                    $booking_end = new DateTime($booking->booking_end);
                    $user_name = get_user_by('id', $booking->user_id)->display_name;
                    if ($start >= $booking_start && $start <= $booking_end) {
                        $error = 'Slot already booked by ' . $user_name;
                    }
                }
            }
        } else {
            $error = 'Insufficient balance';
        }


        if ($error) {
            wc_add_notice($error, 'error');
        } else {
            $start = date_format($start, 'Y-m-d');
            $end = date_format($end, 'Y-m-d');
            $insert = "INSERT INTO $table (id, booking_start, booking_end, booking_days, spent_pts, booking_create, user_id) VALUES (NULL, '$start', '$end', '$days', '$days', '$current', '$user_id')";
            $wpdb->query($insert);
            wc_add_notice('Booking successful from ' . date('M j, Y', strtotime($start)) . ' - ' . date('M j, Y', strtotime($end)) . ' for ' . $days . ' DAYS', 'success');
        }

        wp_die();
    }

    function vhs_loader()
    {
        echo '<div class="vhs_loader_container"><span class="vhs_loader"></span><span>Loading...</span></div>';
    }

    function vhs_database_table()
    {
        global $wpdb;
        $table = $wpdb->prefix . 'vhs_bookings';
        $create = "CREATE TABLE IF NOT EXISTS $table(
                id int NOT NULL AUTO_INCREMENT,
                booking_start DATE, 
                booking_end DATE, 
                booking_days int, 
                spent_pts float(100, 2),
                booking_create DATETIME,
                user_id int,
                PRIMARY KEY(id)
            )";

        $wpdb->query($create);
    }

    function vhs_entries_content()
    {
        include(vhs_path . 'woocommerce/myaccount/vhs_entries.php');
    }

    function vhs_entries_old_content()
    {
        include(vhs_path . 'woocommerce/myaccount/vhs_entries_old.php');
    }

    function old_rez_content()
    {
        include(vhs_path . 'woocommerce/myaccount/old_rez.php');
    }

    function vhs_contacts_content()
    {
        include(vhs_path . 'woocommerce/myaccount/vhs_contacts.php');
    }

    function vhs_entries_query_vars($vars)
    {
        $vars[] = 'vhs_entries';
        $vars[] = 'vhs_contacts';
        $vars[] = 'vhs_entries_old';
        $vars[] = 'old_rez';
        return $vars;
    }

    function vhs_add_entries_endpoint()
    {
        add_rewrite_endpoint('vhs_entries', EP_ROOT | EP_PAGES);
        add_rewrite_endpoint('vhs_contacts', EP_ROOT | EP_PAGES);
        add_rewrite_endpoint('vhs_entries_old', EP_ROOT | EP_PAGES);
        add_rewrite_endpoint('old_rez', EP_ROOT | EP_PAGES);
        flush_rewrite_rules(true);
    }

    function vhs_set_user_variables()
    {
        $users = get_users(array(
            'role' => 'customer'
        ));

        if (!empty($users)) {
            foreach ($users as $user) {
                $user_code = get_user_meta($user->ID, 'vhs_user_code', true);
                $color_code = get_user_meta($user->ID, 'vhs_color_code', true);
                if (!empty($user_code)) {
                    $this->user_array[] = $user_code;
                }

                if (!empty($color_code)) {
                    $this->color_array[] = $color_code;
                }
            }
        }
    }

    function vhs_replace_text($text)
    {
        return $text;
    }

    public function vhs_override_woo_templates($template, $template_name, $template_path)
    {
        /**
         * Filter the cart template path to use cart.php in this plugin instead of the one in WooCommerce.
         * 
         * @param string $template          Default template file path.
         * @param string $template_name     Template file slug.
         * @param string $template_path     Template file name.
         * 
         * @return string The new Template file path.
         */

        $template_directory = vhs_path . 'woocommerce/';
        $path = $template_directory . $template_name;

        return file_exists($path) ? $path : $template;
    }

    public function vhs_public_script()
    {
        wp_enqueue_style('vhs_datepickr_styles', '//code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css', array(), null, 'all');
        wp_enqueue_style('vhs_fontawesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', array(), null, 'all');
        wp_enqueue_style('vhs_style', vhs_url . 'assets/style.css', array(), null, 'all');
        wp_enqueue_script('vhs_calendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js', array(), null, true);
        wp_enqueue_script('jquery');
        wp_enqueue_script('vhs_datepicker', 'https://code.jquery.com/ui/1.13.2/jquery-ui.js', array(), null, true);
        wp_enqueue_script('vhs_script', vhs_url . 'assets/script.js', array(), null, true);
        $bookings = $this->get_bookings;
        $event = array();
        foreach ($bookings as $booking) {
            $user_code = get_user_meta($booking->user_id, 'vhs_user_code', true);
            $color_code = get_user_meta($booking->user_id, 'vhs_color_code', true);
            $title = $user_code ? $user_code : 'N/A';
            $booking_end = new DateTime($booking->booking_end);
            $booking_end = $booking_end->modify('+1 days');
            $booking_end = $booking_end->format('Y-m-d');
            $event[] = array(
                'title' => $title,
                'start' => $booking->booking_start,
                'end' => $booking_end,
                'color' => $color_code ? '#' . $color_code : '#000000'
            );
        }
        wp_localize_script('vhs_script', 'vhs', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'events' => $event
        ));
    }

    function vhs_account_menu_items($items)
    {


        unset($items['edit-address']);
        unset($items['orders']);
        unset($items['downloads']);
        unset($items['customer-logout']);
        unset($items['edit-account']);
        unset($items['dashboard']);

        $year = new DateTime('Y');
        $old_year = $year->modify('-1 years');
        $now_year = new DateTime('Y');

        $now_month = date('m');

        if ($now_month < 2) {
            $items['old_rez'] = 'Reservations and Calendar ' . $old_year->format('Y');
            $items['vhs_entries_old'] = 'Member Standings ' . $old_year->format('Y');
        }
        $items['dashboard'] = 'Reservations and Calendar ' . $now_year->format('Y');
        $items['vhs_entries'] = 'Member Standings ' . $now_year->format('Y');
        $items['vhs_contacts'] = 'Owner Contacts';
        $items['edit-account'] = 'Profile';
        $items['customer-logout'] = 'Logout';

        return $items;
    }

    function vhs_add_field_edit_account_form()
    {
        woocommerce_form_field(
            'vhs_user_code',
            array(
                'type' => 'text',
                'required' => true,
                'label' => 'User Code',
                'maxlength' => 2,
                'class' => array('form-row-first')

            ),
            get_user_meta(get_current_user_id(), 'vhs_user_code', true)
        );
        woocommerce_form_field(
            'vhs_color_code',
            array(
                'type' => 'text',
                'required' => true,
                'label' => 'Color Code',
                'maxlength' => 6,
                'class' => array('form-row-last')

            ),
            get_user_meta(get_current_user_id(), 'vhs_color_code', true)
        );
        woocommerce_form_field(
            'vhs_address',
            array(
                'type' => 'text',
                'required' => true,
                'label' => 'Address including city, state, zip',
                'class' => 'form-row-wide'
            ),
            get_user_meta(get_current_user_id(), 'vhs_address', true)
        );
        woocommerce_form_field(
            'vhs_additional_member',
            array(
                'type' => 'textarea',
                'required' => false,
                'label' => 'Other Info including Spouse and Other Owners name, phone, email address',
                'class' => array('form-row-wide', 'vhs_textarea'),
            ),
            get_user_meta(get_current_user_id(), 'vhs_additional_member', true)
        );
    }

    public function vhs_save_account_details($user_id)
    {
        $user_uc = get_user_meta($user_id, 'vhs_user_code', true);
        $user_cc = get_user_meta($user_id, 'vhs_color_code', true);

        if (empty($_POST['vhs_user_code'])) {
            wc_add_notice('User Code is required', 'error');
        } elseif ($user_uc == $_POST['vhs_user_code']) {
            update_user_meta($user_id, 'vhs_user_code', wc_clean($_POST['vhs_user_code']));
        } elseif (in_array($_POST['vhs_user_code'], $this->user_array)) {
            wc_add_notice('The user code <b>"' . $_POST['vhs_user_code'] . '"</b> already exists. Try another', 'error');
        } else {
            update_user_meta($user_id, 'vhs_user_code', wc_clean($_POST['vhs_user_code']));
        }

        if (empty($_POST['vhs_color_code'])) {
            wc_add_notice('Color Code is required', 'error');
        } elseif ($user_cc == $_POST['vhs_color_code']) {
            update_user_meta($user_id, 'vhs_color_code', wc_clean($_POST['vhs_color_code']));
        } elseif (in_array($_POST['vhs_color_code'], $this->color_array)) {
            wc_add_notice('The color code <b>"' . $_POST['vhs_color_code'] . '"</b> already exists. Try another', 'error');
        } else {
            update_user_meta($user_id, 'vhs_color_code', wc_clean($_POST['vhs_color_code']));
        }

        update_user_meta($user_id, 'vhs_address', wc_clean($_POST['vhs_address']));
        update_user_meta($user_id, 'vhs_additional_member', $_POST['vhs_additional_member']);
    }

    function vhs_update_pts_balance()
    {
        if (is_user_logged_in()) {
            $user_id = get_current_user_id();
            $pts = get_user_meta($user_id, 'vhs_user_pts', true) ? floatval(get_user_meta($user_id, 'vhs_user_pts', true)) : 0;
            $group = get_user_meta($user_id, 'vhs_user_group', true);
            $year = intval(date('Y'));
            $month = intval(date('m'));
            $date = intval(date('d'));
            $regular = array(11, 12, 1, 2, 3, 4, 5);

            if (in_array($month, $regular)) {
                if($date >= 25){
                    if (get_user_meta($user_id, 'vhs_month_'.$year.'_' . $month, true) != 1) {
                        update_user_meta($user_id, 'vhs_month_'.$year.'_' . $month, 1);
                        if ($group == 'A') {
                            $pts += 2;
                        } elseif ($group == 'B') {
                            $pts += 4;
                        } elseif ($group == 'C') {
                            $pts += 8;
                        }
                    }
                }
                
                if($date >= 1){
                    for($prev = 1 ; $prev < $month ; $prev++){
                        if($prev == 10){
                            if (get_user_meta($user_id, 'vhs_month_'.$year.'_' . $prev, true) != 1) {
                                update_user_meta($user_id, 'vhs_month_'.$year.'_' . $prev, 1);
                                if ($group == 'A') {
                                    $pts += 8;
                                } elseif ($group == 'B') {
                                    $pts += 16;
                                } elseif ($group == 'C') {
                                    $pts += 32;
                                }
                            }
                        }else{
                            if (get_user_meta($user_id, 'vhs_month_'.$year.'_' . $prev, true) != 1) {
                                update_user_meta($user_id, 'vhs_month_'.$year.'_' . $prev, 1);
                                if ($group == 'A') {
                                    $pts += 2;
                                } elseif ($group == 'B') {
                                    $pts += 4;
                                } elseif ($group == 'C') {
                                    $pts += 8;
                                }
                            }
                        }
                    }
                }

                
            } 
            elseif ($month == 10 && $date == 31) {
                if (get_user_meta($user_id, 'vhs_month_'.$year.'_' . $month, true) != 1) {
                    update_user_meta($user_id, 'vhs_month_'.$year.'_' . $month, 1);
                    if ($group == 'A') {
                        $pts += 8;
                    } elseif ($group == 'B') {
                        $pts += 16;
                    } elseif ($group == 'C') {
                        $pts += 32;
                    }
                }
                
            }elseif($month == 6 && $date >= 1){
                if (get_user_meta($user_id, 'vhs_month_'.$year.'_5', true) != 1) {
                    update_user_meta($user_id, 'vhs_month_'.$year.'_5', 1);
                    if ($group == 'A') {
                        $pts += 2;
                    } elseif ($group == 'B') {
                        $pts += 4;
                    } elseif ($group == 'C') {
                        $pts += 8;
                    }
                }
            } elseif ($month == 6 && $date >= 25) {
                if (get_user_meta($user_id, 'vhs_month_'.$year.'_' . $month, true) != 1) {
                if ($group == 'A') {
                    $pts += 1;
                } elseif ($group == 'B') {
                    $pts += 2;
                } elseif ($group == 'C') {
                    $pts += 4;
                }
                    update_user_meta($user_id, 'vhs_month_'.$year.'_' . $month, 1);
                }
            }
            elseif($month > 6){
                if (get_user_meta($user_id, 'vhs_month_'.$year.'_6', true) != 1) {
                    if ($group == 'A') {
                        $pts += 1;
                    } elseif ($group == 'B') {
                        $pts += 2;
                    } elseif ($group == 'C') {
                        $pts += 4;
                    }
                    update_user_meta($user_id, 'vhs_month_'.$year.'_6', 1);
                }
            }
            elseif ($month == 1 && $date == 1) {
                update_user_meta($user_id, 'vhs_trash_pts', get_user_meta($user_id, 'vhs_user_pts', true));
                update_user_meta($user_id, 'vhs_trash_refunds', get_user_meta($user_id, 'vhs_user_refund', true));
                update_user_meta($user_id, 'vhs_trash_canceled', get_user_meta($user_id, 'vhs_user_canceled', true));
                $pts = 0;
                for ($i = 1; $i <= 12; $i++) {
                    update_user_meta($user_id, 'vhs_month_'.$year.'_' . $i, 0);
                }
                update_user_meta($user_id, 'vhs_user_refund', 0);
                update_user_meta($user_id, 'vhs_user_canceled', 0);
            }
            update_user_meta($user_id, 'vhs_user_pts', $pts);
        }
    }

    public function vhs_account_id()
    {
        $user_id = get_current_user_id();
        $user = get_user_by('id', $user_id);
        $pts = floatval(get_user_meta($user_id, 'vhs_user_pts', true));
        $spent_pts = 0;
        $refunds = floatval(get_user_meta($user_id, 'vhs_user_refund', true));
        global $wpdb ;
        $table = $wpdb->prefix . 'vhs_bookings' ;
        $query = $wpdb->get_results("SELECT spent_pts, booking_start FROM $table WHERE user_id = '$user_id'");
        if(!empty($query)){
            foreach($query as $item){
                $year_now = intval(date('Y'));
                $booking_start = intval(date('Y', strtotime($item->booking_start)));
                if($year_now == $booking_start){
                    $spent_pts += floatval($item->spent_pts);
                }
            }
        }
        
        if (get_user_meta($user_id, 'vhs_user_group', true) == '') {
            update_user_meta($user_id, 'vhs_user_group', 'A');
        }

        $user_canceled = floatval(get_user_meta($user->ID, 'vhs_user_canceled', true));

        $group = get_user_meta($user_id, 'vhs_user_group', true);
        echo '<div><strong>User ID : </strong>' . $user->data->user_login . '</div>';
        echo '<div><strong>Balance : </strong>' . $pts + $refunds - $spent_pts - $user_canceled . ' Days</div>';
        echo '<div><strong>Group : </strong>' . $group . '</div>';
        echo '<br>';
    }
}

new VHS();
