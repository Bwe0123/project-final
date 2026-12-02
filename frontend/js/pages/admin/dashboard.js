// Admin panel → Dashboard: the numbers, upcoming departures, latest bookings
// and bookings by status. All the counting is done by the server in SQL
// (ReportRepository) and comes from GET /api/admin/stats.

const UPCOMING_COLUMNS = 5;
const LATEST_COLUMNS = 5;
const FEW_PLACES_LEFT = 2;

function showTotals(totals, byStatus) {
  document.getElementById("stat-users").textContent = totals.users;
  document.getElementById("stat-adventures").textContent = totals.adventures;
  document.getElementById("stat-bookings").textContent = totals.bookings;
  document.getElementById("stat-revenue").textContent = formatPrice(totals.revenue);

  const pending = byStatus.find((item) => item.status === "Pending")?.count ?? 0;
  document.getElementById("pending-note").textContent = pending === 0
    ? "No bookings waiting for confirmation."
    : `${pending} ${pending === 1 ? "booking is" : "bookings are"} waiting for confirmation.`;

  updateUnreadCount(totals.unreadMessages);
}

function showUpcomingDepartures(departures) {
  const tableBody = document.getElementById("upcoming-body");
  if (departures.length === 0) {
    showTableMessage(tableBody, UPCOMING_COLUMNS, "No departures in the next 60 days");
    return;
  }

  tableBody.innerHTML = departures.map((departure) => `
    <tr>
      <td>${formatDate(departure.date)}</td>
      <td>${escapeHtml(departure.title)}</td>
      <td>${departure.bookings}</td>
      <td>${departure.people} / ${departure.groupMax}</td>
      <td class="${departure.placesLeft <= FEW_PLACES_LEFT ? "places-few" : ""}">${departure.placesLeft}</td>
    </tr>`).join("");
}

function showLatestBookings(bookings) {
  const tableBody = document.getElementById("recent-body");
  if (bookings.length === 0) {
    showTableMessage(tableBody, LATEST_COLUMNS, "No bookings yet");
    return;
  }

  tableBody.innerHTML = bookings.map((booking) => `
    <tr>
      <td><a href="${ROOT}pages/confirmation.html?id=${booking.id}">#${booking.id}</a></td>
      <td>${escapeHtml(booking.title)}</td>
      <td>${escapeHtml(booking.customerName)}</td>
      <td>${formatDate(booking.date)}</td>
      <td>${statusBadge(booking.status)}</td>
    </tr>`).join("");
}

function showStatusBars(byStatus, totalBookings) {
  const bars = BOOKING_STATUSES.map((status) => {
    const count = byStatus.find((item) => item.status === status)?.count ?? 0;
    const percent = totalBookings ? Math.round((count / totalBookings) * 100) : 0;
    return `
      <li>
        ${status} — <strong>${count}</strong>
        <div class="bar"><span style="width: ${percent}%"></span></div>
      </li>`;
  });
  document.getElementById("status-bars").innerHTML = bars.join("");
}

async function showDashboard() {
  const upcomingBody = document.getElementById("upcoming-body");
  const latestBody = document.getElementById("recent-body");
  showTableLoading(upcomingBody, UPCOMING_COLUMNS);
  showTableLoading(latestBody, LATEST_COLUMNS);

  try {
    const stats = await api.getStats();
    showTotals(stats.totals, stats.byStatus);
    showUpcomingDepartures(stats.upcoming);
    showLatestBookings(stats.latest);
    showStatusBars(stats.byStatus, stats.totals.bookings);
  } catch (error) {
    showTableError(upcomingBody, UPCOMING_COLUMNS, error.message, showDashboard);
    showTableMessage(latestBody, LATEST_COLUMNS, "—");
  }
}
