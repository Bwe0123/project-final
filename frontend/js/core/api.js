// All requests from the website to the backend API (/api/..., see backend/api/index.php) go through here.
// Every function returns a promise, so the pages use them with `await`:
//
//   const page = await api.searchAdventures({ q: "lake", page: 2 });
//
// Data goes both ways as JSON. Requests that change data also send the
// CSRF token (backend/app/Core/Csrf.php). The website is a static project, so it asks the
// server for the token once (GET /api/csrf-token) before the first request that changes data.

let csrfTokenRequest = null;

function getCsrfToken() {
  csrfTokenRequest ??= fetch(`${ROOT}api/csrf-token`, { credentials: "same-origin" })
    .then((response) => response.json())
    .then((result) => result.csrfToken)
    .catch((error) => {
      csrfTokenRequest = null;   // try again next time
      throw error;
    });
  return csrfTokenRequest;
}

// An error answer from the server. `field` is the name of the form field
// that was wrong, so the page can show the message under that field.
class ApiError extends Error {
  constructor(message, status, field = null) {
    super(message);
    this.status = status;
    this.field = field;
  }
}

async function request(method, path, data, isRetry = false) {
  const headers = { Accept: "application/json" };
  if (data !== undefined) headers["Content-Type"] = "application/json";

  let response;
  try {
    if (method !== "GET") headers["X-CSRF-Token"] = await getCsrfToken();
    response = await fetch(`${ROOT}api${path}`, {
      method,
      headers,
      body: data !== undefined ? JSON.stringify(data) : undefined,
      credentials: "same-origin"
    });
  } catch {
    throw new ApiError("Can't reach the server. Check your internet connection and try again.", 0);
  }

  const result = await readJson(response);

  // The token belongs to the session. After "Log out" or when the session has expired the
  // saved token is old: ask for a new one and send the request once more.
  if (response.status === 403 && method !== "GET" && !isRetry && result?.error?.includes("session has expired")) {
    csrfTokenRequest = null;
    return request(method, path, data, true);
  }

  if (!response.ok) {
    throw new ApiError(result?.error ?? "Something went wrong on the server", response.status, result?.field);
  }
  return result;
}

// a broken server can answer with an HTML error page instead of JSON
async function readJson(response) {
  try {
    return await response.json();
  } catch {
    return null;
  }
}

// { q: "lake", page: 2, month: "" } → "?q=lake&page=2" (empty values are skipped)
function toQueryString(params) {
  const filled = Object.entries(params).filter(([, value]) => value !== "" && value !== null && value !== undefined);
  return filled.length ? `?${new URLSearchParams(filled)}` : "";
}

const api = {
  // account
  register: (user) => request("POST", "/register", user),
  logIn: (email, password) => request("POST", "/login", { email, password }),
  logOut: () => request("POST", "/logout"),
  getMe: () => request("GET", "/me"),
  updateMe: (changes) => request("PATCH", "/me", changes),
  savePreferences: (answers) => request("PUT", "/me/preferences", answers),
  requestPasswordReset: (email) => request("POST", "/password-reset", { email }),
  setNewPassword: (token, password) => request("POST", "/password-reset/confirm", { token, password }),

  // adventures
  getHome: () => request("GET", "/home"),
  getLookups: () => request("GET", "/lookups"),
  getAdventures: () => request("GET", "/adventures"),
  searchAdventures: (filters) => request("GET", `/adventures/search${toQueryString(filters)}`),
  getAdventure: (id) => request("GET", `/adventures/${id}`),
  getSimilar: (id) => request("GET", `/adventures/${id}/similar`),
  getAvailability: (id, date) => request("GET", `/adventures/${id}/availability${toQueryString({ date })}`),
  createAdventure: (adventure) => request("POST", "/adventures", adventure),
  updateAdventure: (id, adventure) => request("PUT", `/adventures/${id}`, adventure),
  deleteAdventure: (id) => request("DELETE", `/adventures/${id}`),

  // reviews
  getReviews: (adventureId) => request("GET", `/adventures/${adventureId}/reviews`),
  addReview: (adventureId, review) => request("POST", `/adventures/${adventureId}/reviews`, review),
  updateReview: (id, review) => request("PUT", `/reviews/${id}`, review),
  deleteReview: (id) => request("DELETE", `/reviews/${id}`),

  // saved trips
  getFavorites: () => request("GET", "/favorites"),
  addFavorite: (adventureId) => request("POST", `/favorites/${adventureId}`),
  removeFavorite: (adventureId) => request("DELETE", `/favorites/${adventureId}`),

  // bookings
  createBooking: (booking) => request("POST", "/bookings", booking),
  getMyBookings: () => request("GET", "/bookings/mine"),
  getBooking: (id) => request("GET", `/bookings/${id}`),
  cancelBooking: (id) => request("POST", `/bookings/${id}/cancel`),
  getAllBookings: (filters = {}) => request("GET", `/bookings${toQueryString(filters)}`),
  setBookingStatus: (id, status) => request("PATCH", `/bookings/${id}/status`, { status }),

  // admin panel
  getReports: (filters = {}) => request("GET", `/admin/reports${toQueryString(filters)}`),
  getStats: () => request("GET", "/admin/stats"),
  getUsers: (search = "") => request("GET", `/admin/users${toQueryString({ q: search })}`),
  setUserRole: (id, role) => request("PATCH", `/admin/users/${id}`, { role }),
  deleteUser: (id) => request("DELETE", `/admin/users/${id}`),
  getMessages: () => request("GET", "/admin/messages"),
  setMessageRead: (id, isRead) => request("PATCH", `/admin/messages/${id}`, { isRead }),
  deleteMessage: (id) => request("DELETE", `/admin/messages/${id}`),
  resetDemoData: () => request("POST", "/admin/reset"),

  // contact form
  sendMessage: (message) => request("POST", "/messages", message)
};
