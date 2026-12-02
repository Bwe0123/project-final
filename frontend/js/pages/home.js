// Home page. The numbers, the categories and the popular trips come from GET /api/home
// and are shown by this script. For a logged in user it also adds:
//   - a greeting with their next trip;
//   - "Picked for you" — if they did the quiz, the best matches are scored
//     in the browser by js/services/recommendation.js.

const PICKS_COUNT = 3;

// the nearest future booking that is still active
function getNextTrip(bookings) {
  const today = toInputDate(new Date());
  return bookings
    .filter((booking) => booking.date >= today)
    .filter((booking) => booking.status === "Pending" || booking.status === "Confirmed")
    .sort((a, b) => a.date.localeCompare(b.date))[0];
}

function showWelcome(user, bookings) {
  const nextTrip = getNextTrip(bookings);
  const message = nextTrip
    ? `Next up: <strong>${escapeHtml(nextTrip.title)}</strong> on ${formatDate(nextTrip.date)} (${nextTrip.status.toLowerCase()}).`
    : "No trips planned yet. Answer a few questions and we'll suggest some.";

  const welcome = document.getElementById("welcome");
  welcome.innerHTML = `
    ${avatarHtml(user)}
    <div class="welcome-text">
      <h2>Hi, ${escapeHtml(user.firstName)}</h2>
      <p>${message}</p>
    </div>
    <a class="btn btn-outline btn-sm" href="${ROOT}profile.html#bookings">My bookings</a>`;
  welcome.hidden = false;
}

/* ---------- the same for everyone: numbers, categories, popular trips ---------- */

function showNumbers(numbers) {
  document.getElementById("stat-trips").textContent = numbers.trips;
  document.getElementById("stat-cheapest").textContent = formatPrice(numbers.cheapest);
}

function showCategories(categories) {
  document.getElementById("category-list").innerHTML = categories.map((category) => `
    <li>
      <a href="${ROOT}pages/adventures.html?category=${encodeURIComponent(category.code)}">
        ${escapeHtml(category.name)}<span>${escapeHtml(category.description)} · ${category.count} ${category.count === 1 ? "trip" : "trips"}</span>
      </a>
    </li>`).join("");
}

async function loadPublicBlocks() {
  const popularGrid = document.getElementById("popular-grid");
  showLoading(popularGrid, "Loading trips…");
  try {
    const home = await api.getHome();
    showNumbers(home.numbers);
    showCategories(home.categories);
    doneLoading(popularGrid);
    renderCards(popularGrid, home.popular);
  } catch (error) {
    showError(popularGrid, error.message, loadPublicBlocks);
  }
}

function showAccessDeniedMessage() {
  if (getParam("denied")) document.getElementById("denied-alert").hidden = false;
}

function showPersonalPicks(answers, adventures) {
  const picks = getRecommendations(adventures, answers).slice(0, PICKS_COUNT);
  renderMatchCards(document.getElementById("picks-grid"), picks);
  document.getElementById("picks").hidden = false;
}

/* ---------- start ---------- */

async function startHomePage() {
  showAccessDeniedMessage();
  loadPublicBlocks();

  const user = await getCurrentUser();
  if (!user) return;

  try {
    const [bookings, adventures] = await Promise.all([
      api.getMyBookings(),
      user.preferences ? api.getAdventures() : []
    ]);
    showWelcome(user, bookings);
    if (user.preferences) showPersonalPicks(user.preferences, adventures);
  } catch {
    // the rest of the page is already there, so a failed extra block is simply not shown
  }
}

startHomePage();
