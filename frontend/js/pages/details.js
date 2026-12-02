// Details page (pages/details.html?id=5). The page is static: this script loads the adventure
// (GET /api/adventures/5) and the similar trips (GET /api/adventures/5/similar), draws the page,
// and then adds two things that work WITHOUT reloading the page (AJAX):
//   1. the "Save" (♥) button    → POST / DELETE /api/favorites/{id}
//   2. the reviews              → GET / POST /api/adventures/{id}/reviews,
//                                  PUT / DELETE /api/reviews/{id}

const REVIEW_MIN_LENGTH = 10;
const REVIEW_MAX_LENGTH = 1000;

const main = document.getElementById("main");

// these exist only after the page is drawn (see bindPageElements)
let adventureId = 0;
let summaryBox = null;
let formBox = null;
let reviewsList = null;
let favoriteButton = null; // only for logged in users

const reviewRules = {
  rating: [atLeastOneChecked("Choose from 1 to 5 stars")],
  comment: [
    required("Write a few words about the trip"),
    minLength(REVIEW_MIN_LENGTH, `Please write at least ${REVIEW_MIN_LENGTH} characters`),
    maxLength(REVIEW_MAX_LENGTH)
  ]
};

let reviewsData = null;     // the last answer of GET /api/adventures/{id}/reviews
let editingReviewId = null; // null = the form adds a new review

/* ---------- saved trips (♥) ---------- */

async function handleFavoriteClick() {
  const isSaved = favoriteButton.getAttribute("aria-pressed") === "true";
  favoriteButton.disabled = true;

  try {
    const result = isSaved ? await api.removeFavorite(adventureId) : await api.addFavorite(adventureId);
    favoriteButton.setAttribute("aria-pressed", String(result.isFavorite));
    favoriteButton.querySelector(".favorite-label").textContent = result.isFavorite ? "Saved" : "Save";
    showToast(result.isFavorite ? "Saved — find it in your profile" : "Removed from saved trips");
  } catch (error) {
    showToast(error.message);
  }
  favoriteButton.disabled = false;
}

/* ---------- reviews: loading and showing ---------- */

async function loadReviews() {
  showLoading(reviewsList, "Loading reviews…");
  try {
    reviewsData = await api.getReviews(adventureId);
    renderSummary();
    renderReviewForm();
    renderReviewList();
  } catch {
    showError(reviewsList, "Couldn't load the reviews.", loadReviews);
  }
}

function renderSummary() {
  const { summary } = reviewsData;
  if (summary.total === 0) {
    summaryBox.innerHTML = "";
    return;
  }

  const bars = [5, 4, 3, 2, 1].map((stars) => {
    const count = summary.byStars[stars];
    const percent = Math.round((count / summary.total) * 100);
    return `
      <li>
        <span>${stars} ★</span>
        <span class="bar"><span style="width: ${percent}%"></span></span>
        <span>${count}</span>
      </li>`;
  });

  summaryBox.innerHTML = `
    <div class="rating-summary">
      <div class="rating-big">
        <strong>${summary.average.toFixed(1)}</strong>
        <span class="stars" aria-hidden="true">${formatStars(summary.average)}</span>
        <span class="muted small">${summary.total} ${summary.total === 1 ? "review" : "reviews"}</span>
      </div>
      <ul class="rating-bars" aria-label="Reviews by number of stars">${bars.join("")}</ul>
    </div>`;
}

function renderReviewList() {
  doneLoading(reviewsList);
  if (reviewsData.reviews.length === 0) {
    showEmpty(reviewsList, "No reviews yet. People who went on this trip can write the first one.");
    return;
  }
  reviewsList.innerHTML = `<ul class="review-list">${reviewsData.reviews.map(reviewHtml).join("")}</ul>`;
}

function reviewHtml(review) {
  const isMine = review.userId === reviewsData.currentUserId;
  const canDelete = isMine || reviewsData.isAdmin;
  const author = { photo: review.authorPhoto, firstName: review.authorName, lastName: "" };

  return `
    <li class="review">
      <div class="review-head">
        ${avatarHtml(author)}
        <div>
          <strong>${escapeHtml(review.authorName)}</strong>${isMine ? ' <span class="badge badge-user">You</span>' : ""}
          <p class="muted small no-margin">${formatDate(review.createdAt)}${review.updatedAt ? " · edited" : ""}</p>
        </div>
        <span class="stars" role="img" aria-label="${review.rating} out of 5 stars">${formatStars(review.rating)}</span>
      </div>
      <p>${escapeHtml(review.comment)}</p>
      <div class="review-actions">
        ${isMine ? `<button type="button" class="btn btn-ghost btn-sm" data-edit-review="${review.id}">Edit</button>` : ""}
        ${canDelete ? `<button type="button" class="btn btn-danger btn-sm" data-delete-review="${review.id}">Delete</button>` : ""}
      </div>
    </li>`;
}

/* ---------- reviews: the form ---------- */

function findMyReview() {
  return reviewsData.reviews.find((review) => review.userId === reviewsData.currentUserId) ?? null;
}

function renderReviewForm() {
  const isEditing = editingReviewId !== null;
  if (!reviewsData.canReview && !isEditing) {
    formBox.innerHTML = reviewHintHtml();
    return;
  }

  const review = isEditing ? findMyReview() : null;
  formBox.innerHTML = reviewFormHtml(review);

  const form = document.getElementById("review-form");
  enableLiveValidation(form, reviewRules);
  updateCommentCounter(form);
  form.elements.comment.addEventListener("input", () => updateCommentCounter(form));
  form.addEventListener("change", () => validateField(form, "rating", reviewRules.rating));
  form.addEventListener("submit", (event) => handleReviewSubmit(event, form));
  document.getElementById("cancel-review-edit")?.addEventListener("click", stopEditing);
}

// why there is no form: a guest, the user already wrote a review, or hasn't been on the trip
function reviewHintHtml() {
  if (reviewsData.currentUserId === null) {
    const loginLink = `${ROOT}login.html?next=${encodeURIComponent(`pages/details.html?id=${adventureId}#reviews`)}`;
    return `<p class="muted small"><a href="${loginLink}">Log in</a> to write a review after your trip.</p>`;
  }
  if (findMyReview()) {
    return "";
  }
  return `<p class="muted small">You can write a review after you complete this trip.</p>`;
}

// the stars are radio buttons in reverse order (5 → 1), so CSS can colour "this star and all before it"
function reviewFormHtml(review) {
  const stars = [5, 4, 3, 2, 1].map((value) => `
    <input type="radio" id="stars-${value}" name="rating" value="${value}" ${review?.rating === value ? "checked" : ""}>
    <label for="stars-${value}" title="${value} of 5">★<span class="visually-hidden">${value} of 5 stars</span></label>`);

  return `
    <form class="review-form" id="review-form" novalidate>
      <h3>${review ? "Edit your review" : "How was the trip?"}</h3>
      <div class="alert alert-error" id="review-alert" role="alert" hidden></div>
      <fieldset class="field">
        <legend class="field-label">Your rating</legend>
        <div class="star-picker">${stars.join("")}</div>
        <p class="field-error"></p>
      </fieldset>
      <div class="field">
        <label for="comment">Your review</label>
        <textarea id="comment" name="comment" maxlength="${REVIEW_MAX_LENGTH}"
          placeholder="What did you like? Anything others should know?">${escapeHtml(review?.comment ?? "")}</textarea>
        <p class="field-hint" id="comment-count"></p>
        <p class="field-error"></p>
      </div>
      <button type="submit" class="btn btn-primary">${review ? "Save changes" : "Publish review"}</button>
      ${review ? `<button type="button" class="btn btn-ghost" id="cancel-review-edit">Cancel</button>` : ""}
    </form>`;
}

function updateCommentCounter(form) {
  document.getElementById("comment-count").textContent = `${form.elements.comment.value.length} / ${REVIEW_MAX_LENGTH}`;
}

async function handleReviewSubmit(event, form) {
  event.preventDefault();
  const alertBox = document.getElementById("review-alert");
  hideAlert(alertBox);

  if (!validateForm(form, reviewRules)) {
    showAlert(alertBox, "Please choose the stars and write a few words.");
    return;
  }

  const review = {
    rating: Number(form.elements.rating.value),
    comment: form.elements.comment.value.trim()
  };

  setFormBusy(form, true);
  try {
    if (editingReviewId !== null) {
      await api.updateReview(editingReviewId, review);
      showToast("Your review was updated");
    } else {
      await api.addReview(adventureId, review);
      showToast("Thank you! Your review is published");
    }
    editingReviewId = null;
    await loadReviews(); // the list and the average change without reloading the page
  } catch (error) {
    showServerError(form, alertBox, error);
    setFormBusy(form, false);
  }
}

function startEditing(reviewId) {
  editingReviewId = reviewId;
  renderReviewForm();
  formBox.scrollIntoView({ behavior: "smooth", block: "center" });
}

function stopEditing() {
  editingReviewId = null;
  renderReviewForm();
}

async function deleteReview(reviewId) {
  if (!confirm("Delete this review? This can't be undone.")) return;

  try {
    await api.deleteReview(reviewId);
    showToast("Review deleted");
    editingReviewId = null;
    await loadReviews();
  } catch (error) {
    showToast(error.message);
  }
}

// one listener for every Edit / Delete button in the list
function handleReviewListClick(event) {
  const editButton = event.target.closest("[data-edit-review]");
  const deleteButton = event.target.closest("[data-delete-review]");

  if (editButton) startEditing(Number(editButton.dataset.editReview));
  if (deleteButton) deleteReview(Number(deleteButton.dataset.deleteReview));
}

/* ---------- drawing the page ---------- */

function detailsHtml(adventure, similar, user, isFavorite) {
  const isGuest = user === null;
  const bookingPage = `pages/booking.html?id=${adventure.id}`;
  const bookingLink = isGuest ? `${ROOT}login.html?next=${encodeURIComponent(bookingPage)}` : `${ROOT}${bookingPage}`;
  const goodFor = adventure.groupTypes.map((type) => GROUP_TYPES[type]).join(", ");
  const season = formatSeason(adventure.months);

  const favoriteButtonHtml = isGuest ? "" : `
            <button type="button" class="favorite-btn" id="favorite-button" aria-pressed="${isFavorite}">
              <span class="heart" aria-hidden="true">♥</span>
              <span class="favorite-label">${isFavorite ? "Saved" : "Save"}</span>
            </button>`;

  const ratingHtml = adventure.rating !== null
    ? `<span class="stars" aria-hidden="true">${formatStars(adventure.rating)}</span>
            ${adventure.rating.toFixed(1)}
            (<a href="#reviews">${adventure.reviewsCount} ${adventure.reviewsCount === 1 ? "review" : "reviews"}</a>)`
    : "no reviews yet";

  const includesHtml = adventure.includes.length === 0 ? "" : `
          <h2>What's included</h2>
          <ul class="check-list">${adventure.includes.map((item) => `<li>${escapeHtml(item)}</li>`).join("")}</ul>`;

  const monthBar = MONTHS
    .map((month, index) => `<span${adventure.months.includes(index + 1) ? ' class="on"' : ""}>${month}</span>`)
    .join("");

  const similarHtml = similar.length === 0 ? "" : `
    <section class="section">
      <div class="container">
        <div class="section-head">
          <div>
            <span class="eyebrow">You might also like</span>
            <h2>Similar adventures</h2>
          </div>
        </div>
        <div class="card-grid">${similar.map((trip) => adventureCard(trip)).join("")}</div>
      </div>
    </section>`;

  return `
    <div class="details-hero">
      <img src="${escapeHtml(imageSrc(adventure.image))}" alt="${escapeHtml(adventure.title)}">
    </div>

    <div class="container">
      <div class="details-layout">
        <article class="details-main">
          <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="${ROOT}index.html">Home</a> / <a href="${ROOT}pages/adventures.html">Adventures</a> / ${escapeHtml(adventure.title)}
          </nav>
          <span class="eyebrow">${escapeHtml(adventure.categoryName)} · ${escapeHtml(adventure.region)}</span>

          <div class="title-row">
            <h1>${escapeHtml(adventure.title)}</h1>${favoriteButtonHtml}
          </div>

          <p class="muted">
            ${escapeHtml(adventure.location)} ·
            ${ratingHtml}
          </p>

          <dl class="facts">
            <div><dt>Duration</dt><dd>${formatDuration(adventure.days)}</dd></div>
            <div><dt>Difficulty</dt><dd><span class="diff diff-${escapeHtml(adventure.difficulty)}">${escapeHtml(DIFFICULTY[adventure.difficulty])}</span></dd></div>
            <div><dt>Group</dt><dd>up to ${adventure.groupMax} people</dd></div>
            <div><dt>Season</dt><dd>${escapeHtml(season)}</dd></div>
          </dl>

          <p><strong>${escapeHtml(adventure.short)}</strong></p>
          <p>${escapeHtml(adventure.description)}</p>
${includesHtml}
          <h2>When it runs</h2>
          <div class="month-bar" aria-hidden="true">${monthBar}</div>
          <p class="muted small">Season: ${escapeHtml(season)}. Good for: ${escapeHtml(goodFor)}.</p>

          <section class="reviews" id="reviews" aria-labelledby="reviews-title" data-adventure-id="${adventure.id}">
            <h2 id="reviews-title">Reviews</h2>
            <div id="reviews-summary"></div>
            <div id="review-form-box"></div>
            <div id="reviews-list" aria-live="polite"></div>
          </section>
        </article>

        <aside class="side-card">
          <p class="muted small no-margin">Price per person</p>
          <p class="price">${formatPrice(adventure.price)}</p>
          <a class="btn btn-primary btn-block" href="${escapeHtml(bookingLink)}">Book now</a>
          <ul>
            <li>You pay the guide on the day, nothing online</li>
            <li>Free cancellation up to 48 hours before</li>
            <li>Gear rental and hotel pickup can be added</li>
          </ul>
          ${isGuest ? '<p class="small muted">You will need to log in to book.</p>' : ""}
        </aside>
      </div>
    </div>
${similarHtml}`;
}

function bindPageElements() {
  adventureId = Number(document.getElementById("reviews").dataset.adventureId);
  summaryBox = document.getElementById("reviews-summary");
  formBox = document.getElementById("review-form-box");
  reviewsList = document.getElementById("reviews-list");
  favoriteButton = document.getElementById("favorite-button");

  favoriteButton?.addEventListener("click", handleFavoriteClick);
  reviewsList.addEventListener("click", handleReviewListClick);
}

/* ---------- start ---------- */

async function startDetailsPage() {
  const id = Number(getParam("id"));   // a missing or wrong id ("abc") is not a whole number
  if (!Number.isInteger(id) || id < 1) {
    showPageError(404, "We couldn't find this adventure. It may have been removed.");
    return;
  }

  showLoading(main, "Loading the trip…");
  main.setAttribute("aria-busy", "true");

  try {
    const [adventure, similar, user] = await Promise.all([
      api.getAdventure(id),
      api.getSimilar(id).catch(() => []),   // "similar trips" is a bonus: the page works without it
      getCurrentUser()
    ]);

    // which trips the user saved: only logged in users have the ♥ button
    const saved = user ? await api.getFavorites().catch(() => []) : [];
    const isFavorite = saved.some((trip) => trip.id === adventure.id);

    document.title = `${adventure.title} — Tropa`;
    document.querySelector('meta[name="description"]').content = adventure.short;
    main.removeAttribute("aria-busy");
    main.innerHTML = detailsHtml(adventure, similar, user, isFavorite);
  } catch (error) {
    if (error.status === 404) {
      showPageError(404, "We couldn't find this adventure. It may have been removed.");
    } else {
      showError(main, error.message, startDetailsPage);
    }
    return;
  }

  bindPageElements();
  loadReviews();
  if (window.location.hash) document.getElementById(window.location.hash.slice(1))?.scrollIntoView();   // e.g. #reviews
}

startDetailsPage();
