// Adventure card for lists that change without reloading the page:
// the catalog, the quiz results and the personal picks on the home page.
// (Every page builds its cards here: the pages are static HTML and the data comes from the API.)

function adventureCard(adventure, match = null) {
  const link = `${ROOT}pages/details.html?id=${adventure.id}`;

  return `
    <article class="card">
      <a class="card-media" href="${link}">
        <img src="${escapeHtml(imageSrc(adventure.image))}" alt="${escapeHtml(adventure.title)}" loading="lazy">
        <span class="card-tag">${escapeHtml(adventure.categoryName)}</span>
        ${match ? `<span class="card-match">${match.percent}% match</span>` : ""}
      </a>
      <div class="card-body">
        <p class="card-loc">${escapeHtml(adventure.region)} · ${formatDuration(adventure.days)}</p>
        <h3 class="card-title"><a href="${link}">${escapeHtml(adventure.title)}</a></h3>
        <div class="card-meta">
          ${ratingHtml(adventure)}
          <span class="diff diff-${adventure.difficulty}">${DIFFICULTY[adventure.difficulty]}</span>
        </div>
        ${match ? reasonsList(match.reasons) : ""}
        <div class="card-foot">
          <span class="price">${formatPrice(adventure.price)} <small>/ person</small></span>
          <a class="btn btn-outline btn-sm" href="${link}">View details</a>
        </div>
      </div>
    </article>`;
}

// the rating is the average of the reviews; a new trip has none yet
function ratingHtml(adventure) {
  if (adventure.rating === null) {
    return `<span class="muted">New — no reviews yet</span>`;
  }
  return `
    <span>
      <span class="stars" aria-hidden="true">${formatStars(adventure.rating)}</span>
      ${adventure.rating.toFixed(1)} <span class="muted">(${adventure.reviewsCount})</span>
    </span>`;
}

// "why it fits" list: ✓ good, ~ ok, ✕ bad (the icons come from CSS)
function reasonsList(reasons) {
  const items = reasons.map((reason) => `<li class="${reason.type}">${escapeHtml(reason.text)}</li>`);
  return `<ul class="reasons">${items.join("")}</ul>`;
}

function renderCards(container, adventures) {
  container.innerHTML = adventures.map((adventure) => adventureCard(adventure)).join("");
}

function renderMatchCards(container, matches) {
  container.innerHTML = matches.map((match) => adventureCard(match.adventure, match)).join("");
}
