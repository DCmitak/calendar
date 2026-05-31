// CALENDAR SETTINGS (fixed refresh)

let calendarInstance = null;

async function fetchCalendarData() {
  const res = await fetch('fetch-calendar-data.php', { cache: 'no-store' });
  const data = await res.json();

  if (data.authUrl) {
    window.location.href = data.authUrl;
    return;
  }

  const allEvents = [...data.events, ...data.tasks];

  if (calendarInstance) {
    // Hard reset sources: prevents "stuck" events
    calendarInstance.removeAllEventSources();
    calendarInstance.addEventSource(allEvents);
    return;
  }

  const calendarEl = document.getElementById('calendar');

  calendarInstance = new FullCalendar.Calendar(calendarEl, {
    initialView: 'dayGridMonth',
    locale: 'bg',
    firstDay: 1,
    headerToolbar: {
      left: 'prev,next',
      center: 'title',
      right: ''
    },
    events: allEvents,

    eventClick: function(info) {
      console.log("CLICKED EVENT DEBUG:", {
        title: info.event.title,
        calendarId: info.event.extendedProps.calendarId,
        eventId: info.event.extendedProps.eventId,
        isHoliday: info.event.extendedProps.isHoliday,
        start: info.event.startStr
      });
    },

    eventContent: function(arg) {
      if (arg.event.extendedProps.isTask) {
        const isCompleted = arg.event.extendedProps.status === 'completed';
        const statusIcon = isCompleted ? '✔️' : '📝';
        const iconStyle = isCompleted
          ? 'color: green; font-size: 2em; line-height: 1; vertical-align: middle;'
          : 'color: green;';

        return { html: `<span style="${iconStyle}">${statusIcon}</span> ${arg.event.title}` };
      }
      return { html: `${arg.event.title}` };
    },

    eventTimeFormat: {
      hour: '2-digit',
      minute: '2-digit',
      meridiem: false,
    },
    displayEventEnd: true,
  });

  calendarInstance.render();
}

document.addEventListener('DOMContentLoaded', () => {
  fetchCalendarData();
  setInterval(fetchCalendarData, 600000); // 10 min
});
