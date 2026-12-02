// Who is logged in, and logging out.
//
// The PHP server knows the user from the session and protects the pages itself
// (profile.php, admin.php... send guests to the login page). Here we only ask
// the server who is logged in, when a page script needs the user's data.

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
  window.location.href = `${ROOT}index.php`;
}

// Where to go after login. Only our own pages are allowed in ?next=,
// so nobody can make a link that logs you in and sends you to another site.
function getPageAfterLogin() {
  const next = getParam("next");
  const isOwnPage = next && !next.includes("//") && !next.includes(":") && !next.startsWith("/");
  return `${ROOT}${isOwnPage ? next : "index.php"}`;
}
