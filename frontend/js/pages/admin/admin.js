// Admin panel: switches between the sections (#dashboard, #users, #adventures,
// #bookings, #messages, #reports, #settings) and starts them.
//
// Only administrators may open this page: requirePageAdmin() (js/core/auth.js) sends guests
// to the login page and normal users to the home page, and the server checks the role
// again on every API request. Each section has its own file in this folder;
// this file is loaded last and starts them all.

const DEFAULT_SECTION = "dashboard";

/* ---------- shared by the sections ---------- */

function statusBadge(status) {
  return `<span class="badge badge-${status.toLowerCase()}">${status}</span>`;
}

/* ---------- switching sections ---------- */

function showSectionFromUrl() {
  const sections = [...document.querySelectorAll(".admin-section")];
  const wanted = window.location.hash.slice(1);
  const current = sections.some((section) => section.id === wanted) ? wanted : DEFAULT_SECTION;

  for (const section of sections) {
    section.hidden = section.id !== current;
  }

  for (const link of document.querySelectorAll(".admin-side a[href^='#']")) {
    const isActive = link.getAttribute("href") === `#${current}`;
    link.classList.toggle("active", isActive);
    if (isActive) {
      link.setAttribute("aria-current", "page");
    } else {
      link.removeAttribute("aria-current");
    }
  }

  window.scrollTo(0, 0);
}

/* ---------- settings ---------- */

async function handleResetData() {
  const question = "Put back all the original adventures, users, bookings and reviews?\n\nEvery change made while testing will be lost.";
  if (!confirm(question)) return;

  const button = document.getElementById("reset-data");
  button.disabled = true;
  try {
    await api.resetDemoData();
    showToast("Demo data restored");
    window.location.reload();
  } catch (error) {
    showToast(error.message);
    button.disabled = false;
  }
}

/* ---------- start ---------- */

async function startAdminPage() {
  await requirePageAdmin();   // nothing is loaded for anyone else

  showSectionFromUrl();
  window.addEventListener("hashchange", showSectionFromUrl);
  document.getElementById("reset-data").addEventListener("click", handleResetData);

  // the sections load their data from the server at the same time
  showDashboard();
  setUpUsersSection();
  setUpAdventuresSection();
  setUpBookingsSection();
  setUpMessagesSection();
  setUpReportsSection();
}

startAdminPage();
