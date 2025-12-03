$ = jQuery;

function book() {
  $(".vhs_booking_form").on("submit", function (event) {
    event.preventDefault();
    $(".vhs_loader_container").css("display", "flex");
    $.ajax({
      url: vhs.ajaxUrl,
      type: "post",
      data: {
        action: "vhs_book_vacation",
        start: $("#vhs_booking_start").val(),
        end: $("#vhs_booking_end").val(),
        user_id: $("#vhs_user_id").val(),
      },
      success: function (res) {
        location.reload();
      },
    });
  });
}

$(document).ready(function () {
  var dateObj = new Date();
  var currentYear = dateObj.getFullYear();
  var nextYear = parseInt(currentYear) + 1;
  var calendarEl = document.getElementById("vhs_calendar");
    if(calendarEl){
        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: "dayGridMonth",
            headerToolbar: {
            left: "prevYear,prev",
            center: "title",
            right: "next,nextYear",
            },
            fixedWeekCount : false, 
            validRange: {
              start: currentYear + '-01-01',
              end: nextYear + '-01-05'
            },
            events: vhs.events,
        });
        calendar.render();
    }

  var oldcalendarEl = document.getElementById("vhs_prev_calendar");
    if(oldcalendarEl){
        const oldYear = currentYear - 1;
        var calendar = new FullCalendar.Calendar(oldcalendarEl, {
            initialView: "dayGridMonth",
            headerToolbar: {
            start : 'prevYear,prev' ,
            center: "title",
            end: 'next,nextYear'
            },
            fixedWeekCount : false, 
            events: vhs.events,
            validRange: {
              start: oldYear + '-01-01',
              end: currentYear + '-01-05'
            }
        });
        calendar.render();
    }

    $('.vhs_close_popup').click(function(){
        $('.vhs_popup_container').fadeOut(100)
    })

  $(".vhs_show_rez").click(function () {
    const user_id = $(this).data("id");
    $(".vhs_loader_container").css("display", "flex");
    $.ajax({
      url: vhs.ajaxUrl,
      type: "POST",
      data: {
        action: "vhs_show_rez",
        user_id: user_id,
        year : $(this).data('year')
      },
      success: function (res) {
        $(".vhs_loader_container").css("display", "none");
        $(".vhs_popup_container").fadeIn(100);
        $(".vhs_popup_name").html(res.name);
        $(".vhs_popup_group").html(res.group);
        var popupCalendarEl = document.getElementById("vhs_popup_calendar");
        var popupCalendar = new FullCalendar.Calendar(popupCalendarEl, {
          initialView: "dayGridMonth",
          headerToolbar: {
            left: "prevYear,prev",
            center: "title",
            right: "next,nextYear",
          },
          events: res.events,
          fixedWeekCount : false, 
          validRange: {
            start : res.year  + '-01-01',
            end : (parseInt(res.year) + 1)  + '-01-05',
          }
        });
        popupCalendar.render();
      },
      error: function(err){
        console.log(err.responseText);
      }
    });
  });

  $('.vhs_cancel_booking').click(function(){
    const id = $(this).data('id');
    const confirmStr = "Are you sure you want cancel the booking?"
    if(!confirm(confirmStr)){
      return ;
    }
    $(".vhs_loader_container").css("display", "flex");
    $.ajax({
        url: vhs.ajaxUrl, 
        type: 'POST',
        data: {
            action: 'vhs_cancel_booking',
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

  book();

  $("#vhs_booking_start").datepicker({
    minDate: 0,
    maxDate: `1/4/${currentYear + 1}`,
  });

  $("#vhs_booking_start").change(function () {
    $("#vhs_booking_end").removeClass("vhs_disabled");
    const inputDate = new Date($(this).val());
    $("#vhs_booking_end").datepicker({
      minDate: inputDate,
      maxDate: `1/4/${currentYear + 1}`,
    });
  });

  $('.edit_booking_btn').click(function(){
    $('.edit_booking_dialog').css('display', 'flex');
    const id = $(this).data('id');
    $('.update_booking').attr('data-id', id);
    $('.edit_booking_dialog').find('#vhs_reduced_days').attr('max', $(this).data('days'));
    $('.edit_booking_dialog').find('#vhs_reduced_days').val($(this).data('days')).change();
  })

  $('.update_booking').click(function(){
    const id = $(this).data('id');
    const days = $('.edit_booking_dialog').find('#vhs_reduced_days').val();
    const editFrom = $('.edit_from:checked').val();
    const confirmStr = `Are you sure you want cancel booking of ${days} days from ${editFrom}?`;
    if(!confirm(confirmStr)){
      return ;
    }
    if(parseInt(days) > parseInt($('.edit_booking_dialog').find('#vhs_reduced_days').prop('max'))){
      alert('Reduced days cannot be greater than the booked days');
      return ;
    }else if(parseInt(days) == 0){
      location.reload();
    }
    $(".vhs_loader_container").css("display", "flex");
    $.ajax({
      url : vhs.ajaxUrl,
      type: 'POST',
      data : {
        action : 'vhs_update_booking',
        id : id, 
        days : days,
        editFrom : editFrom
      },
      success : function(res){
        location.reload();
      },
      error : function (err) {
        console.log(err.responseText);
      }
    })
  })

});
