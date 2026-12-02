// The three states of every block that gets its data with fetch:
//   loading  → a spinner with text          showLoading(box, "Loading reviews…")
//   empty    → a short note                  showEmpty(box, "No reviews yet")
//   error    → a message + "Try again"       showError(box, "Couldn't load", reloadFunction)
// For tables there are the same functions that fill <tbody> with one row.

function showLoading(container, text = "Loading…") {
  container.setAttribute("aria-busy", "true");
  container.innerHTML = loaderHtml(text);
}

function showEmpty(container, text) {
  container.removeAttribute("aria-busy");
  container.innerHTML = `<p class="empty-note">${escapeHtml(text)}</p>`;
}

function showError(container, text, retry) {
  container.removeAttribute("aria-busy");
  container.innerHTML = errorHtml(text);
  container.querySelector("[data-retry]").addEventListener("click", retry);
}

function doneLoading(container) {
  container.removeAttribute("aria-busy");
}

/* ---------- the same for tables ---------- */

function showTableLoading(tableBody, columnCount) {
  tableBody.innerHTML = `<tr><td colspan="${columnCount}" class="empty-cell">${loaderHtml("Loading…")}</td></tr>`;
}

function showTableMessage(tableBody, columnCount, text) {
  tableBody.innerHTML = `<tr><td colspan="${columnCount}" class="empty-cell">${escapeHtml(text)}</td></tr>`;
}

function showTableError(tableBody, columnCount, text, retry) {
  tableBody.innerHTML = `<tr><td colspan="${columnCount}" class="empty-cell">${errorHtml(text)}</td></tr>`;
  tableBody.querySelector("[data-retry]").addEventListener("click", retry);
}

/* ---------- markup ---------- */

function loaderHtml(text) {
  return `<div class="loader" role="status"><span class="spinner" aria-hidden="true"></span>${escapeHtml(text)}</div>`;
}

function errorHtml(text) {
  return `
    <div class="load-error" role="alert">
      <span>${escapeHtml(text)}</span>
      <button type="button" class="btn btn-outline btn-sm" data-retry>Try again</button>
    </div>`;
}
