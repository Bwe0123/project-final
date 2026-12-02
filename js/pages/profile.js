// Profile page: personal details, edit form, saved quiz answers, saved trips and bookings.
// profile.php lets only logged in users in; all data comes from the API.

const PROFILE_PHOTO_SIZE = 300; // px
const EMPTY_AVATAR = "images/ui/avatar-empty.svg";
const FREE_CANCELLATION_DAYS = 2; // the same rule as on the server (BookingService)
const BOOKING_COLUMNS = 7;

const editPanel = document.getElementById("edit-panel");
const form = document.getElementById("edit-form");
const alertBox = document.getElementById("form-alert");
const photoPreview = document.getElementById("photo-preview");
const bookingsTable = document.getElementById("bookings-body");
const savedList = document.getElementById("saved-list");

let currentUser = null;
let removePhoto = false;

// whether a new email is free is checked by the server
const rules = {
  firstName: [required("First name can't be empty"), maxLength(40)],
  lastName: [required("Last name can't be empty"), maxLength(40)],
  email: [required("Email can't be empty"), isEmail()],
  phone: [isPhone()],
  birthDate: [isBirthDate()],
  photo: [isImageFile()],
  // the new password is optional: empty means "keep the old one"
  password: [isStrongPassword()],
  confirmPassword: [
    (value) => (form.elements.password.value && !value ? "Repeat the new password" : ""),
    matchesField("password")
  ]
};

/* ---------- profile card and preferences ---------- */

function showProfileCard() {
  const memberSince = new Date(currentUser.createdAt).toLocaleDateString("en-GB", { month: "long", year: "numeric" });
  const notAdded = `<span class="muted">not added</span>`;
  const adminBadge = currentUser.role === "admin" ? ` · <span class="badge badge-admin">Admin</span>` : "";

  document.getElementById("profile-card").innerHTML = `
    ${avatarHtml(currentUser)}
    <h2>${escapeHtml(currentUser.firstName)} ${escapeHtml(currentUser.lastName)}</h2>
    <p class="muted small">Member since ${memberSince}${adminBadge}</p>
    <dl class="info-list">
      <div><dt>Email</dt><dd>${escapeHtml(currentUser.email)}</dd></div>
      <div><dt>Phone</dt><dd>${currentUser.phone ? escapeHtml(currentUser.phone) : notAdded}</dd></div>
      <div><dt>Date of birth</dt><dd>${currentUser.birthDate ? formatDate(currentUser.birthDate) : notAdded}</dd></div>
    </dl>
    <button type="button" class="btn btn-dark btn-block" id="edit-button">Edit profile</button>
    <button type="button" class="btn btn-ghost btn-block" id="logout-button">Log out</button>`;

  document.getElementById("edit-button").addEventListener("click", openEditForm);
  document.getElementById("logout-button").addEventListener("click", logOut);
}

function showPreferences() {
  const box = document.getElementById("prefs");
  const answers = currentUser.preferences;

  if (!answers) {
    box.innerHTML = `
      <p class="muted">You haven't told us what you like yet. It takes about a minute.</p>
      <a class="btn btn-primary btn-sm" href="${ROOT}pages/recommend.php">Find my trip</a>`;
    return;
  }

  const tags = [
    ...answers.interests.map((interest) => CATEGORIES[interest]),
    `${DIFFICULTY[answers.level]} level`,
    `up to ${formatPrice(answers.budget)}`,
    TRIP_LENGTHS[answers.length].label,
    MONTHS_FULL[answers.month - 1],
    GROUP_TYPES[answers.company]
  ];
  box.innerHTML = `<div class="pref-tags">${tags.map((tag) => `<span>${escapeHtml(tag)}</span>`).join("")}</div>`;
}

/* ---------- saved trips ---------- */

async function showSavedTrips() {
  showLoading(savedList, "Loading saved trips…");
  try {
    const trips = await api.getFavorites();
    renderSavedTrips(trips);
  } catch {
    showError(savedList, "Couldn't load your saved trips.", showSavedTrips);
  }
}

function renderSavedTrips(trips) {
  doneLoading(savedList);
  document.getElementById("saved-count").textContent = trips.length ? `(${trips.length})` : "";

  if (trips.length === 0) {
    showEmpty(savedList, "No saved trips yet. Press ♥ Save on any adventure to keep it here.");
    return;
  }
  savedList.innerHTML = `<ul class="saved-list">${trips.map(savedTripHtml).join("")}</ul>`;
}

function savedTripHtml(trip) {
  const link = `${ROOT}pages/details.php?id=${trip.id}`;
  return `
    <li class="saved-item" data-saved-id="${trip.id}">
      <img class="thumb" src="${escapeHtml(imageSrc(trip.image))}" alt="">
      <div>
        <a href="${link}"><strong>${escapeHtml(trip.title)}</strong></a>
        <p class="muted small no-margin">${escapeHtml(trip.region)} · ${formatDuration(trip.days)} · ${formatPrice(trip.price)}</p>
      </div>
      <button type="button" class="btn btn-ghost btn-sm" data-unsave="${trip.id}" aria-label="Remove ${escapeHtml(trip.title)} from saved trips">Remove</button>
    </li>`;
}

// removes the item from the page right away (DOM), without reloading the list
async function handleSavedListClick(event) {
  const button = event.target.closest("[data-unsave]");
  if (!button) return;

  button.disabled = true;
  try {
    await api.removeFavorite(Number(button.dataset.unsave));
    button.closest(".saved-item").remove();
    const remaining = savedList.querySelectorAll(".saved-item").length;
    document.getElementById("saved-count").textContent = remaining ? `(${remaining})` : "";
    if (remaining === 0) showEmpty(savedList, "No saved trips yet. Press ♥ Save on any adventure to keep it here.");
    showToast("Removed from saved trips");
  } catch (error) {
    button.disabled = false;
    showToast(error.message);
  }
}

/* ---------- bookings ---------- */

// active bookings can be cancelled online up to 48 hours before the trip
function canCancel(booking) {
  const lastDay = new Date();
  lastDay.setDate(lastDay.getDate() + FREE_CANCELLATION_DAYS);
  const isActive = booking.status === "Pending" || booking.status === "Confirmed";
  return isActive && booking.date >= toInputDate(lastDay);
}

function canReview(booking) {
  return booking.status === "Completed" && !booking.hasReview && booking.adventureId !== null;
}

function bookingActionsHtml(booking) {
  if (canCancel(booking)) {
    return `<button type="button" class="btn btn-danger btn-sm" data-cancel="${booking.id}">Cancel</button>`;
  }
  if (canReview(booking)) {
    return `<a class="btn btn-outline btn-sm" href="${ROOT}pages/details.php?id=${booking.adventureId}#reviews">Write a review</a>`;
  }
  return "";
}

function bookingRowHtml(booking) {
  // the trip may have been deleted by the admin, then there is nothing to link to
  const title = booking.adventureId
    ? `<a href="${ROOT}pages/details.php?id=${booking.adventureId}">${escapeHtml(booking.title)}</a>`
    : escapeHtml(booking.title);

  return `
    <tr>
      <td><a href="${ROOT}pages/confirmation.php?id=${booking.id}">#${booking.id}</a></td>
      <td>${title}</td>
      <td>${formatDate(booking.date)}</td>
      <td>${booking.people}</td>
      <td>${formatPrice(booking.total)}</td>
      <td><span class="badge badge-${booking.status.toLowerCase()}">${booking.status}</span></td>
      <td class="actions">${bookingActionsHtml(booking)}</td>
    </tr>`;
}

async function showBookings() {
  showTableLoading(bookingsTable, BOOKING_COLUMNS);
  try {
    const bookings = await api.getMyBookings();
    document.getElementById("bookings-count").textContent = bookings.length ? `(${bookings.length})` : "";

    if (bookings.length === 0) {
      bookingsTable.innerHTML = `
        <tr><td colspan="${BOOKING_COLUMNS}" class="empty-cell">
          No bookings yet. <a href="${ROOT}pages/adventures.php">Browse adventures</a>
        </td></tr>`;
      return;
    }
    bookingsTable.innerHTML = bookings.map(bookingRowHtml).join("");
  } catch {
    showTableError(bookingsTable, BOOKING_COLUMNS, "Couldn't load your bookings.", showBookings);
  }
}

async function handleCancelClick(event) {
  const button = event.target.closest("[data-cancel]");
  if (!button) return;

  const bookingId = Number(button.dataset.cancel);
  if (!confirm(`Cancel booking #${bookingId}? This can't be undone.`)) return;

  try {
    await api.cancelBooking(bookingId);
    await showBookings();
    showToast(`Booking #${bookingId} was cancelled`);
  } catch (error) {
    showToast(error.message);
  }
}

/* ---------- edit form ---------- */

function openEditForm() {
  const fields = form.elements;
  fields.firstName.value = currentUser.firstName;
  fields.lastName.value = currentUser.lastName;
  fields.email.value = currentUser.email;
  fields.phone.value = currentUser.phone;
  fields.birthDate.value = currentUser.birthDate;
  fields.password.value = "";
  fields.confirmPassword.value = "";
  fields.photo.value = "";

  removePhoto = false;
  photoPreview.src = currentUser.photo || ROOT + EMPTY_AVATAR;
  hideAlert(alertBox);
  clearFormErrors(form);

  editPanel.hidden = false;
  editPanel.scrollIntoView({ behavior: "smooth", block: "start" });
  fields.firstName.focus({ preventScroll: true });
}

function closeEditForm() {
  editPanel.hidden = true;
}

function handlePhotoChange() {
  const file = form.elements.photo.files[0];
  if (file && file.type.startsWith("image/")) {
    photoPreview.src = URL.createObjectURL(file);
    removePhoto = false;
  }
  validateField(form, "photo", rules.photo);
}

function handleRemovePhoto() {
  removePhoto = true;
  form.elements.photo.value = "";
  photoPreview.src = ROOT + EMPTY_AVATAR;
}

// photo: not sent = keep the old one, "" = remove it, "data:..." = new photo
async function readChanges() {
  const fields = form.elements;
  const changes = {
    firstName: fields.firstName.value.trim(),
    lastName: fields.lastName.value.trim(),
    email: fields.email.value.trim(),
    phone: fields.phone.value.trim(),
    birthDate: fields.birthDate.value,
    password: fields.password.value
  };

  const newPhoto = fields.photo.files[0];
  if (newPhoto) {
    changes.photo = await resizePhoto(newPhoto, PROFILE_PHOTO_SIZE) ?? currentUser.photo;
  } else if (removePhoto) {
    changes.photo = "";
  }

  return changes;
}

async function handleEditSubmit(event) {
  event.preventDefault();
  hideAlert(alertBox);

  if (!validateForm(form, rules)) {
    showAlert(alertBox, "Please fix the highlighted fields.");
    return;
  }

  setFormBusy(form, true);
  try {
    currentUser = await api.updateMe(await readChanges());
    forgetCurrentUser();
    showProfileCard();
    closeEditForm();
    document.querySelectorAll("[data-user-name]").forEach((element) => {
      element.textContent = currentUser.firstName;
    });
    showToast("Profile updated");
  } catch (error) {
    showServerError(form, alertBox, error);
  }
  setFormBusy(form, false);
}

/* ---------- start ---------- */

async function startProfilePage() {
  currentUser = await getCurrentUser();
  if (!currentUser) return; // the session has just expired; profile.php will ask to log in again

  showProfileCard();
  showPreferences();
  showSavedTrips();
  showBookings();

  enableLiveValidation(form, rules);
  form.addEventListener("submit", handleEditSubmit);
  form.elements.photo.addEventListener("change", handlePhotoChange);
  document.getElementById("remove-photo").addEventListener("click", handleRemovePhoto);
  document.getElementById("cancel-edit").addEventListener("click", closeEditForm);
  bookingsTable.addEventListener("click", handleCancelClick);
  savedList.addEventListener("click", handleSavedListClick);
}

startProfilePage();
