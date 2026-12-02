// Admin panel → Reports: the analytical SQL reports for a period (from – to).
// The server counts everything (ReportRepository) and sends it with GET /api/admin/reports;
// this file only draws the tables. The period is kept in the address:
// admin.html?from=2026-01-01&to=2026-12-31#reports

const reportForm = document.getElementById("report-form");
const reportContent = document.getElementById("report-content");
const reportAlert = document.getElementById("report-alert");

function monthName(yearMonth) {
  const [year, month] = yearMonth.split("-");
  return `${MONTHS_FULL[Number(month) - 1]} ${year}`;
}

function sumOf(rows, field) {
  return rows.reduce((total, row) => total + row[field], 0);
}

function emptyRow(columns, text) {
  return `<tr><td colspan="${columns}" class="empty-cell">${escapeHtml(text)}</td></tr>`;
}

function detailsLink(row) {
  return `<a href="${ROOT}pages/details.html?id=${row.id}">${escapeHtml(row.title)}</a>`;
}

/* ---------- tables ---------- */

function monthlyRevenuePanel(rows) {
  const body = rows.map((row) => `
    <tr>
      <td>${escapeHtml(monthName(row.month))}</td>
      <td>${row.bookings}</td>
      <td>${row.cancelled}</td>
      <td>${row.travellers}</td>
      <td>${formatPrice(row.averageBooking)}</td>
      <td><strong>${formatPrice(row.revenue)}</strong></td>
    </tr>`).join("") || emptyRow(6, "No bookings in this period");

  return `
    <div class="panel">
      <div class="panel-head">
        <h2>Revenue by month</h2>
        <span class="muted small">${sumOf(rows, "bookings")} bookings · ${formatPrice(sumOf(rows, "revenue"))} confirmed</span>
      </div>
      <div class="table-wrap">
        <table class="table-nowrap report-table">
          <thead><tr><th>Month</th><th>Bookings</th><th>Cancelled</th><th>Travellers</th><th>Average booking</th><th>Revenue</th></tr></thead>
          <tbody>${body}</tbody>
        </table>
      </div>
    </div>`;
}

function topAdventuresPanel(rows) {
  const body = rows.map((row) => `
    <tr>
      <td>${detailsLink(row)}</td>
      <td>${escapeHtml(row.category)}</td>
      <td>${row.bookings}</td>
      <td>${row.travellers}</td>
      <td>${row.rating === null ? "—" : `${row.rating.toFixed(1)} ★`}</td>
      <td><strong>${formatPrice(row.revenue)}</strong></td>
    </tr>`).join("") || emptyRow(6, "No confirmed bookings in this period");

  return `
    <div class="panel">
      <div class="panel-head"><h2>Top adventures by revenue</h2></div>
      <div class="table-wrap">
        <table class="table-nowrap report-table">
          <thead><tr><th>Trip</th><th>Activity</th><th>Bookings</th><th>Travellers</th><th>Rating</th><th>Revenue</th></tr></thead>
          <tbody>${body}</tbody>
        </table>
      </div>
    </div>`;
}

function notBookedPanel(rows) {
  const content = rows.length === 0
    ? `<p class="empty-note">Every adventure has at least one booking. 🎉</p>`
    : `<ul class="plain-list">${rows.map((row) => `
        <li>${detailsLink(row)} <span class="muted small">${escapeHtml(row.region)} · ${formatPrice(row.price)}</span></li>`).join("")}
      </ul>`;

  return `
    <div class="panel">
      <div class="panel-head"><h2>Not booked in this period</h2></div>
      ${content}
    </div>`;
}

function categoriesPanel(rows) {
  const body = rows.map((row) => `
    <tr>
      <td>${escapeHtml(row.category)}</td>
      <td>${row.adventures}</td>
      <td>${row.averagePrice === null ? "—" : formatPrice(row.averagePrice)}</td>
      <td>${row.bookings}</td>
      <td>${row.cancelRate === null ? "—" : `${row.cancelRate} %`}</td>
      <td><strong>${formatPrice(row.revenue)}</strong></td>
    </tr>`).join("");

  return `
    <div class="panel">
      <div class="panel-head"><h2>Activities</h2><span class="muted small">every category, also without bookings</span></div>
      <div class="table-wrap">
        <table class="table-nowrap report-table">
          <thead><tr><th>Activity</th><th>Adventures</th><th>Average price</th><th>Bookings</th><th>Cancelled</th><th>Revenue</th></tr></thead>
          <tbody>${body}</tbody>
        </table>
      </div>
    </div>`;
}

function customersPanel(rows) {
  const body = rows.map((row) => `
    <tr>
      <td>${escapeHtml(row.customer)}<br><span class="muted small">${escapeHtml(row.email)}</span></td>
      <td>${row.trips}</td>
      <td>${formatDate(row.lastTrip)}</td>
      <td><strong>${formatPrice(row.spent)}</strong></td>
    </tr>`).join("") || emptyRow(4, "Not enough bookings in this period");

  return `
    <div class="panel">
      <div class="panel-head"><h2>Best customers</h2><span class="muted small">spent more than the average customer</span></div>
      <div class="table-wrap">
        <table class="table-nowrap report-table">
          <thead><tr><th>Customer</th><th>Trips</th><th>Last trip</th><th>Spent</th></tr></thead>
          <tbody>${body}</tbody>
        </table>
      </div>
    </div>`;
}

function regionsPanel(rows) {
  const body = rows.map((row) => `
    <tr>
      <td>${escapeHtml(row.region)}</td>
      <td>${row.adventures}</td>
      <td>${row.cheapest === null ? "—" : formatPrice(row.cheapest)}</td>
      <td>${row.bookings}</td>
    </tr>`).join("");

  return `
    <div class="panel">
      <div class="panel-head"><h2>Regions</h2><span class="muted small">all time</span></div>
      <div class="table-wrap">
        <table class="table-nowrap report-table">
          <thead><tr><th>Region</th><th>Trips</th><th>From</th><th>Bookings</th></tr></thead>
          <tbody>${body}</tbody>
        </table>
      </div>
    </div>`;
}

function renderReports(reports) {
  reportContent.removeAttribute("aria-busy");
  reportContent.innerHTML = `
    ${monthlyRevenuePanel(reports.monthlyRevenue)}
    <div class="dash-grid">
      ${topAdventuresPanel(reports.topAdventures)}
      ${notBookedPanel(reports.adventuresWithoutBookings)}
    </div>
    ${categoriesPanel(reports.categoryPerformance)}
    <div class="dash-grid">
      ${customersPanel(reports.topCustomers)}
      ${regionsPanel(reports.regionSummary)}
    </div>
    <p class="muted small">How each report is counted: see docs/SQL_QUERIES.md. Revenue = confirmed and completed bookings.</p>`;
}

/* ---------- loading ---------- */

// the period from the address (?from=...&to=...); empty = the server uses the whole current year
function readPeriodFromUrl() {
  const params = new URLSearchParams(window.location.search);
  return { from: params.get("from") ?? "", to: params.get("to") ?? "" };
}

function savePeriodInUrl(period) {
  const query = toQueryString(period);
  history.replaceState(null, "", `${window.location.pathname}${query}#reports`);
}

async function loadReports(period) {
  hideAlert(reportAlert);
  showLoading(reportContent, "Loading reports…");

  try {
    const reports = await api.getReports(period);
    reportForm.elements.from.value = reports.from;
    reportForm.elements.to.value = reports.to;
    document.getElementById("report-period-note").textContent =
      `Trips from ${formatDate(reports.from)} to ${formatDate(reports.to)}`;
    renderReports(reports);
  } catch (error) {
    // a wrong period (400) shows the message and falls back to the current year
    if (error.status === 400) {
      showAlert(reportAlert, `${error.message} — showing the current year instead.`);
      const reports = await api.getReports({}).catch(() => null);
      if (reports) {
        reportForm.elements.from.value = reports.from;
        reportForm.elements.to.value = reports.to;
        document.getElementById("report-period-note").textContent =
          `Trips from ${formatDate(reports.from)} to ${formatDate(reports.to)}`;
        renderReports(reports);
        return;
      }
    }
    showError(reportContent, error.message, () => loadReports(period));
  }
}

function handleReportSubmit(event) {
  event.preventDefault();
  const period = { from: reportForm.elements.from.value, to: reportForm.elements.to.value };
  savePeriodInUrl(period);
  loadReports(period);
}

function setUpReportsSection() {
  reportForm.addEventListener("submit", handleReportSubmit);
  loadReports(readPeriodFromUrl());
}
