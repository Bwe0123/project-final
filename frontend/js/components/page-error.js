// A whole-page message for a page whose main thing can't be shown:
// a trip or a booking that doesn't exist, a broken link, the server being down.
//   showPageError(404, "We couldn't find this adventure. It may have been removed.");

const PAGE_ERROR_TITLES = {
  400: "Something is wrong with this link",
  403: "Access denied",
  404: "Page not found",
  503: "Temporarily unavailable"
};

function showPageError(status, message) {
  const main = document.getElementById("main");
  main.removeAttribute("aria-busy");
  main.hidden = false;
  main.innerHTML = `
    <section class="section">
      <div class="container">
        <div class="empty-state error-page">
          <p class="error-code" aria-hidden="true">${escapeHtml(status)}</p>
          <h1>${escapeHtml(PAGE_ERROR_TITLES[status] ?? "Something went wrong")}</h1>
          <p class="muted">${escapeHtml(message)}</p>
          <a class="btn btn-primary" href="${ROOT}index.html">Go to the home page</a>
          <a class="btn btn-ghost" href="${ROOT}pages/adventures.html">See all adventures</a>
        </div>
      </div>
    </section>`;
}
