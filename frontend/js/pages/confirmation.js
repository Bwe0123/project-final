// One booking: its details and the history of its status
// (pages/confirmation.html?id=10042, plus &new=1 right after booking).
// The page is static: this script loads the booking (GET /api/bookings/10042) and draws it.
//
// Only the owner of the booking (or an admin) can open it. Someone else's booking gives the
// same "not found" answer as a booking that doesn't exist, so nobody can find out which
// booking numbers are real.

const main = document.getElementById("main");

function bookingStatusBadge(status) {
  return `<span class="badge badge-${escapeHtml(status.toLowerCase())}">${escapeHtml(status)}</span>`;
}

function bookingHtml(booking, isNew) {
  const extras = [booking.gear ? "gear rental" : "", booking.pickup ? "hotel pickup" : ""].filter(Boolean);

  const heading = isNew
    ? `<div class="confirm-icon" aria-hidden="true">✓</div>
          <h1>Booking received</h1>
          <p class="muted">Your request went to the guide. The status changes to <strong>Confirmed</strong> once they approve it — usually within a day.</p>`
    : `<h1>Booking #${booking.id}</h1>`;

  const adventure = booking.adventureId !== null
    ? `<a href="${ROOT}pages/details.html?id=${booking.adventureId}">${escapeHtml(booking.title)}</a>`
    : `${escapeHtml(booking.title)} <span class="muted small">(no longer offered)</span>`;

  const history = booking.history.map((change) => `
            <li>
              ${bookingStatusBadge(change.newStatus)}
              <span class="muted small">${formatDateTime(change.changedAt)} · ${change.changedByRole === "admin" ? "by Tropa" : `by ${escapeHtml(change.changedBy)}`}</span>
            </li>`).join("");

  return `
    <section class="section">
      <div class="container">
        <div class="confirm-box">
          ${heading}

          <dl class="confirm-details">
            <div><dt>Booking ID</dt><dd>#${booking.id}</dd></div>
            <div><dt>Adventure</dt><dd>${adventure}</dd></div>
            <div><dt>Date</dt><dd>${formatDate(booking.date)}</dd></div>
            <div><dt>People</dt><dd>${booking.people}</dd></div>
            <div><dt>Extras</dt><dd>${extras.length === 0 ? "none" : escapeHtml(extras.join(", "))}</dd></div>
            <div><dt>Total</dt><dd>${formatPrice(booking.total)}</dd></div>
            <div><dt>Status</dt><dd>${bookingStatusBadge(booking.status)}</dd></div>
          </dl>

          <h2 class="history-title">Status history</h2>
          <ol class="status-history">${history}
          </ol>

          <a class="btn btn-primary" href="${ROOT}profile.html#bookings">View my bookings</a>
          <a class="btn btn-ghost" href="${ROOT}pages/adventures.html">Back to adventures</a>
        </div>
      </div>
    </section>`;
}

async function startConfirmationPage() {
  await requirePageUser();

  const id = Number(getParam("id"));   // a missing or wrong id ("abc") is not a whole number
  if (!Number.isInteger(id) || id < 1) {
    showPageError(404, "We couldn't find this booking.");
    return;
  }

  showLoading(main, "Loading the booking…");
  try {
    const booking = await api.getBooking(id);
    document.title = `Booking #${booking.id} — Tropa`;
    main.removeAttribute("aria-busy");
    main.innerHTML = bookingHtml(booking, getParam("new") !== null);
  } catch (error) {
    if (error.status === 404) {
      showPageError(404, "We couldn't find this booking.");
    } else {
      showError(main, error.message, startConfirmationPage);
    }
  }
}

startConfirmationPage();
