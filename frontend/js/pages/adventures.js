// Catalog page. The page is static HTML; the data comes from the API. Search, filters, sorting and pages are done by the SERVER in SQL
// (AdventureRepository::search); this script only sends the filters and shows
// the answer — without reloading the page:
//
//   a filter changes → fetch /api/adventures/search?q=...&page=2 → cards + page buttons
//
// The filters are also written into the address (?category=water&page=2),
// so a filtered list can be reloaded or shared. The home page links use this too.

const SEARCH_DELAY = 300; // ms to wait after the last key press before searching
const FILTER_NAMES = ["q", "category", "difficulty", "maxPrice", "month", "sort"];
const DEFAULT_SORT = "rating";

const form = document.getElementById("filter-form");
const grid = document.getElementById("adventure-grid");
const resultCount = document.getElementById("result-count");
const pagination = document.getElementById("pagination");

let currentPage = 1;
let latestRequestNumber = 0; // an answer to an older search that arrives late is ignored

/* ---------- filters and the address ---------- */

function readFilters() {
  const filters = {};
  for (const name of FILTER_NAMES) {
    filters[name] = form.elements[name].value.trim();
  }
  return filters;
}

function applyFiltersFromAddress() {
  const params = new URLSearchParams(window.location.search);
  for (const name of FILTER_NAMES) {
    if (params.has(name)) form.elements[name].value = params.get(name);
  }
  currentPage = Math.max(1, Number(params.get("page")) || 1);
}

function writeFiltersToAddress(filters) {
  const query = toQueryString({
    ...filters,
    sort: filters.sort === DEFAULT_SORT ? "" : filters.sort,
    page: currentPage > 1 ? currentPage : ""
  });
  history.replaceState(null, "", window.location.pathname + query);
}

/* ---------- loading and showing ---------- */

async function loadAdventures() {
  const filters = readFilters();
  const requestNumber = ++latestRequestNumber;

  writeFiltersToAddress(filters);
  showLoading(grid, "Looking for adventures…");
  resultCount.textContent = "Searching…";
  pagination.innerHTML = "";

  try {
    const result = await api.searchAdventures({ ...filters, page: currentPage });
    if (requestNumber === latestRequestNumber) showResults(result);
  } catch (error) {
    if (requestNumber !== latestRequestNumber) return;
    resultCount.textContent = "";
    showError(grid, error.message, loadAdventures);
  }
}

function showResults(result) {
  doneLoading(grid);
  resultCount.textContent = result.total === 1 ? "1 adventure" : `${result.total} adventures`;

  if (result.total === 0) {
    showNoResults();
    return;
  }
  if (result.items.length === 0) { // e.g. ?page=99 in the address → show the last page
    goToPage(result.pages);
    return;
  }

  renderCards(grid, result.items);
  renderPagination(result.page, result.pages);
}

function showNoResults() {
  grid.innerHTML = `
    <div class="empty-state">
      <h3>No trips match these filters</h3>
      <p class="muted">Try removing a filter or searching for something shorter, like "lake".</p>
      <button type="button" class="btn btn-outline btn-sm" id="empty-reset">Clear filters</button>
    </div>`;
  document.getElementById("empty-reset").addEventListener("click", clearFilters);
}

/* ---------- pages ---------- */

function renderPagination(page, pageCount) {
  if (pageCount <= 1) {
    pagination.innerHTML = "";
    return;
  }

  const buttons = [pageButtonHtml(page - 1, "← Previous", page === 1)];
  for (let number = 1; number <= pageCount; number++) {
    buttons.push(number === page
      ? `<span class="page-current" aria-current="page">${number}</span>`
      : pageButtonHtml(number, String(number)));
  }
  buttons.push(pageButtonHtml(page + 1, "Next →", page === pageCount));

  pagination.innerHTML = buttons.join("");
}

function pageButtonHtml(number, label, isDisabled = false) {
  const accessibleName = label === String(number) ? `Page ${number}` : label;
  return `<button type="button" class="btn btn-ghost btn-sm" data-page="${number}"
            aria-label="${accessibleName}" ${isDisabled ? "disabled" : ""}>${label}</button>`;
}

function goToPage(number) {
  currentPage = number;
  loadAdventures();
}

function handlePaginationClick(event) {
  const button = event.target.closest("[data-page]");
  if (!button || button.disabled) return;

  goToPage(Number(button.dataset.page));
  form.scrollIntoView({ behavior: "smooth" });
}

/* ---------- events ---------- */

// any change of a filter starts again from the first page
function handleFilterChange() {
  currentPage = 1;
  loadAdventures();
}

function clearFilters() {
  form.reset();
  handleFilterChange();
}

function setUpEvents() {
  let searchTimer = null;
  form.elements.q.addEventListener("input", () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(handleFilterChange, SEARCH_DELAY);
  });

  form.querySelectorAll("select").forEach((select) => select.addEventListener("change", handleFilterChange));

  form.addEventListener("submit", (event) => {
    event.preventDefault();
    clearTimeout(searchTimer);
    handleFilterChange();
  });

  document.getElementById("reset-filters").addEventListener("click", clearFilters);
  pagination.addEventListener("click", handlePaginationClick);
}

/* ---------- start ---------- */

// the activity options come from the database (GET /api/lookups); they must exist
// before the filters of the address (?category=water) are put into the form
async function fillCategoryOptions() {
  try {
    const { categories } = await api.getLookups();
    form.elements.category.insertAdjacentHTML("beforeend", categories.map((category) =>
      `<option value="${escapeHtml(category.code)}">${escapeHtml(category.name)} (${category.count})</option>`
    ).join(""));
  } catch {
    // the list can still be searched without the activity filter; the results show the error
  }
}

async function startCatalog() {
  await fillCategoryOptions();
  applyFiltersFromAddress();
  setUpEvents();
  loadAdventures();
}

startCatalog();
