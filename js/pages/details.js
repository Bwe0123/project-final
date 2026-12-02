// Details page. The adventure itself is rendered by PHP (pages/details.php).
// This script adds two things that work WITHOUT reloading the page (AJAX):
//   1. the "Save" (♥) button    → POST / DELETE /api/favorites/{id}
//   2. the reviews              → GET / POST /api/adventures/{id}/reviews,
//                                  PUT / DELETE /api/reviews/{id}

const REVIEW_MIN_LENGTH = 10;
const REVIEW_MAX_LENGTH = 1000;

const reviewsSection = document.getElementById("reviews");
const adventureId = Number(reviewsSection.dataset.adventureId);
const summaryBox = document.getElementById("reviews-summary");
const formBox = document.getElementById("review-form-box");
const reviewsList = document.getElementById("reviews-list");
const favoriteButton = document.getElementById("favorite-button"); // only for logged in users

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
    const loginLink = `${ROOT}login.php?next=${encodeURIComponent(`pages/details.php?id=${adventureId}#reviews`)}`;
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

/* ---------- start ---------- */

favoriteButton?.addEventListener("click", handleFavoriteClick);
reviewsList.addEventListener("click", handleReviewListClick);
loadReviews();
