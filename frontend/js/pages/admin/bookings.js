// Admin panel → Bookings: all bookings with a status filter and a search
// (both done by the server in SQL), and changing the status.

const BOOKING_ADMIN_COLUMNS = 7;
const BOOKING_SEARCH_DELAY = 300;

// The select offers only the statuses a booking can move to.
// The server has the same rule (BookingService) and refuses anything else.
const NEXT_STATUSES = {
  Pending: ["Confirmed", "Cancelled"],
  Confirmed: ["Completed", "Cancelled"],
  Completed: [],
  Cancelled: []
};

const statusFilter = document.getElementById("status-filter");
const bookingSearch = document.getElementById("booking-search");
const bookingsTable = document.getElementById("bookings-body");

function statusControlHtml(booking) {
  const choices = [booking.status, ...NEXT_STATUSES[booking.status]];
  if (choices.length === 1) {
    return statusBadge(booking.status); // a finished booking can't change any more
  }

  const options = choices.map((status) => `<option ${status === booking.status ? "selected" : ""}>${status}</option>`);
  return `
    <select class="status-select" data-booking-id="${booking.id}" data-old-status="${booking.status}"
            aria-label="Status of booking ${booking.id}">
      ${options.join("")}
    </select>`;
}

function bookingAdminRowHtml(booking) {
  const extras = [booking.gear && "gear", booking.pickup && "pickup"].filter(Boolean).join(", ");
  const notes = booking.notes ? `<br><span class="muted small">“${escapeHtml(booking.notes)}”</span>` : "";

  return `
    <tr>
      <td><a href="${ROOT}pages/confirmation.html?id=${booking.id}">#${booking.id}</a></td>
      <td>${escapeHtml(booking.title)}${notes}</td>
      <td>${escapeHtml(booking.customerName)}<br><span class="muted small">${escapeHtml(booking.phone)}</span></td>
      <td>${formatDate(booking.date)}</td>
      <td>${booking.people}${extras ? `<br><span class="muted small">${extras}</span>` : ""}</td>
      <td>${formatPrice(booking.total)}</td>
      <td>${statusControlHtml(booking)}</td>
    </tr>`;
}

async function loadBookings() {
  showTableLoading(bookingsTable, BOOKING_ADMIN_COLUMNS);
  try {
    const bookings = await api.getAllBookings({ status: statusFilter.value, q: bookingSearch.value.trim() });
    if (bookings.length === 0) {
      showTableMessage(bookingsTable, BOOKING_ADMIN_COLUMNS, "No bookings match these filters");
      return;
    }
    bookingsTable.innerHTML = bookings.map(bookingAdminRowHtml).join("");
  } catch (error) {
    showTableError(bookingsTable, BOOKING_ADMIN_COLUMNS, error.message, loadBookings);
  }
}

async function handleStatusChange(event) {
  const select = event.target.closest("[data-booking-id]");
  if (!select) return;

  const bookingId = Number(select.dataset.bookingId);
  const newStatus = select.value;
  if (newStatus === "Cancelled" && !confirm(`Cancel booking #${bookingId}? This can't be undone.`)) {
    select.value = select.dataset.oldStatus;
    return;
  }

  select.disabled = true;
  try {
    await api.setBookingStatus(bookingId, newStatus);
    showToast(`Booking #${bookingId} is now ${newStatus.toLowerCase()}`);
  } catch (error) {
    showToast(error.message); // e.g. "The trip hasn't happened yet, so it can't be completed"
  }
  await Promise.all([loadBookings(), showDashboard()]);
}

function setUpBookingsSection() {
  loadBookings();

  let searchTimer = null;
  bookingSearch.addEventListener("input", () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadBookings, BOOKING_SEARCH_DELAY);
  });
  statusFilter.addEventListener("change", loadBookings);
  bookingsTable.addEventListener("change", handleStatusChange);
}
