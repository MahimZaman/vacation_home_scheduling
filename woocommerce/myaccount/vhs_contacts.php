<?php
$users = get_users([]);



?>

<section class="members">
    <?php if (!empty($users)) : ?>
        <?php foreach ($users as $user) :
            $user_id = $user->ID;
            // echo '<pre>';
            // print_r(get_user_meta($user_id));
            // echo '<pre>';
        ?>
            <div class="member_card">
                <span class="user_id">
                    <?php $fullname = get_user_meta($user_id, 'first_name', true) . ' ' . get_user_meta($user_id, 'last_name', true) ;
                    echo $fullname != ' ' ? $fullname : 'N/A' ; ?>
                </span>
                <ul class="member_profile">
                    <li>
                        <span class="heading">
                            Email:
                        </span>
                        <a href="mailto:<?php echo get_user_meta($user_id, 'billing_email', true);?>" class="data">
                            <?php echo get_user_meta($user_id, 'billing_email', true) ? get_user_meta($user_id, 'billing_email', true) : 'N/A'; ?>
                        </a>
                    </li>
                    <li>
                        <span class="heading">
                            User Code:
                        </span>
                        <span class="data">
                            <?php echo get_user_meta($user_id, 'vhs_user_code', true) ? get_user_meta($user_id, 'vhs_user_code', true) : 'N/A'; ?>
                        </span>
                    </li>
                    <li>
                        <span class="heading">
                            Color Code:
                        </span>
                        <span class="data">
                            <?php echo get_user_meta($user_id, 'vhs_color_code', true) ? get_user_meta($user_id, 'vhs_color_code', true) : 'N/A'; ?>
                        </span>
                    </li>
                    <li>
                        <span class="heading">
                            Group
                        </span>
                        <span class="data">
                            <?php echo get_user_meta($user_id, 'vhs_user_group', true) ? get_user_meta($user_id, 'vhs_user_group', true) : 'N/A'; ?>
                        </span>
                    </li>
                    <li>
                        <span class="heading">
                            Address:
                        </span>
                        <span class="data">
                            <?php echo get_user_meta($user_id, 'vhs_address', true) ? get_user_meta($user_id, 'vhs_address', true) : 'N/A'; ?>
                        </span>
                    </li>
                    <li style="flex-direction: column; gap: 5px">
                        <span class="heading">
                            Other Info:
                        </span>
                        <span class="data">
                            <?php echo get_user_meta($user_id, 'vhs_additional_member', true) ? get_user_meta($user_id, 'vhs_additional_member', true) : 'N/A'; ?>
                        </span>
                    </li>
                </ul>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>