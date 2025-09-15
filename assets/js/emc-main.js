document.addEventListener('DOMContentLoaded', function () {
    var calendarEl = document.getElementById('emc-calendar');
    if (!calendarEl) return;

    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        events: emc_vars.rest_url
    });

    calendar.render();
});
