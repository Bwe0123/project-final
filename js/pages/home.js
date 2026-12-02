// Home page. The numbers, the categories and the popular trips are rendered by PHP.
// For a logged in user this script adds:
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
    <a class="btn btn-outline btn-sm" href="${ROOT}profile.php#bookings">My bookings</a>`;
  welcome.hidden = false;
}

function showPersonalPicks(answers, adventures) {
  const picks = getRecommendations(adventures, answers).slice(0, PICKS_COUNT);
  renderMatchCards(document.getElementById("picks-grid"), picks);
  document.getElementById("picks").hidden = false;
}

/* ---------- start ---------- */

async function startHomePage() {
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
