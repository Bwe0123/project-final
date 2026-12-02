// Who is logged in, and logging out.
//
// The server knows the user from the session cookie. The pages are static files, so
// the pages that need a login (profile, booking, admin...) check it here, with
// requirePageUser() / requirePageAdmin(); the API checks again on every request.

let currentUserRequest = null;

// Asks the server once per page and remembers the answer.
// Returns the user, or null for guests.
function getCurrentUser() {
  currentUserRequest ??= api.getMe().catch(() => null);
  return currentUserRequest;
}

// after the profile was changed, ask the server again next time
function forgetCurrentUser() {
  currentUserRequest = null;
}

async function logOut() {
  await api.logOut().catch(() => {});
  window.location.href = `${ROOT}index.html`;
}

// "pages/booking.html?id=3" — the current page, to come back to after logging in
function currentPagePath() {
  return `${window.location.pathname.replace(/^\//, "")}${window.location.search}`;
}

// For pages only for logged in users. Guests are sent to the login page and come back here.
// The page's <main hidden> is shown only after the check, so a guest never sees a flash of content.
// Returns the user:  const user = await requirePageUser();
async function requirePageUser() {
  const user = await getCurrentUser();
  if (!user) {
    window.location.replace(`${ROOT}login.html?next=${encodeURIComponent(currentPagePath())}`);
    return new Promise(() => {});   // the page is going away: never continue the script
  }
  document.getElementById("main").hidden = false;
  return user;
}

// For the admin panel: normal users go to the home page with a message.
async function requirePageAdmin() {
  const user = await requirePageUser();
  if (user.role !== "admin") {
    window.location.replace(`${ROOT}index.html?denied=1`);
    return new Promise(() => {});
  }
  return user;
}

// For login / register: someone who is already logged in doesn't need these pages.
async function redirectIfLoggedIn(destination) {
  if (await getCurrentUser()) window.location.replace(destination);
}

// Where to go after login. Only our own pages are allowed in ?next=,
// so nobody can make a link that logs you in and sends you to another site.
function getPageAfterLogin() {
  const next = getParam("next");
  const isOwnPage = next && !next.includes("//") && !next.includes(":") && !next.startsWith("/");
  return `${ROOT}${isOwnPage ? next : "index.html"}`;
}
