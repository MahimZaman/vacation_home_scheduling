$ = jQuery ;

$(document).ready(function(){
    $('#vhs_start_booking, #vhs_end_booking').datepicker();

    $('.admin_del_booking').click(function(){
        $(this).html('Removing...');
        $('.admin_del_booking').css('color', '#666');
        $('.admin_del_booking').css('pointer-events', 'none');
        const id = $(this).data('id');
        $.ajax({
            url: vhs_admin.ajax, 
            type: 'POST',
            data: {
                action: 'vhs_delete_booking_admin',
                id: id, 
            },
            success: function(res){
                location.reload();
            },
            error: function(err){
                console.log(err.responseText);
            }
        })
    })

    $('.vhs_update_user').click(function(){
        $('.vhs_update_user').addClass('disabled');
        const user_id = $(this).data('id');
        const group = $(`#vhs_user_group_${user_id}`).val();
        const inputPTS = $(`#vhs_pts_input_${user_id}`).val();
        $.ajax({
            url: vhs_admin.ajax, 
            type: 'POST',
            data: {
                action: 'vhs_update_user',
                user_id: user_id, 
                group: group,
                inputPTS: inputPTS
            },
            success: function(res){
                $('.vhs_update_user').removeClass('disabled');
            },
            error: function(err){
                console.log(err.responseText);
            }
        })
    })
})