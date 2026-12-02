// "Find my trip" page: the quiz and the list of matching adventures.
// The scoring itself is in js/services/recommendation.js. All adventures are
// loaded once from GET /api/adventures and scored in the browser, so the
// results appear instantly. The activity chips come from GET /api/lookups. Logged in users' answers are saved with PUT /api/me/preferences.

const MAX_RESULTS = 6;
const FALLBACK_RESULTS = 3; // shown when nothing reaches MIN_MATCH_TO_SHOW

const form = document.getElementById("quiz-form");
const budgetLabel = document.getElementById("budget-value");
const resultsSection = document.getElementById("results");

const rules = {
  interests: [atLeastOneChecked("Pick at least one activity you'd like to do")],
  level: [required("Choose your fitness level")],
  month: [required("Choose a month")],
  tripLength: [required("Choose how long the trip should be")],
  company: [required("Tell us who you're going with")]
};

let adventures = [];
let currentUser = null;

/* ---------- the form ---------- */

// the activity chips (from the categories table) and the months of the "When" question
function renderQuestions(categories) {
  document.getElementById("interest-chips").innerHTML = categories.map((category) => `
    <label class="chip">
      <input type="checkbox" name="interests" value="${escapeHtml(category.code)}">
      <span>${escapeHtml(category.name)}</span>
    </label>`).join("");

  const monthOptions = MONTHS_FULL.map((month, index) => `<option value="${index + 1}">${month}</option>`);
  document.getElementById("month").insertAdjacentHTML("beforeend", monthOptions.join(""));
}

function updateBudgetLabel() {
  budgetLabel.textContent = `up to ${formatPrice(form.elements.budget.value)}`;
}

function showSaveNote() {
  const note = document.getElementById("save-note");
  if (currentUser) {
    note.textContent = "Your answers are saved to your profile, so next time the home page shows your picks.";
  } else {
    note.innerHTML = `<a href="${ROOT}login.html?next=pages/recommend.html">Log in</a> to save your answers and book trips.`;
  }
}

/* ---------- reading and filling answers ---------- */

function readAnswers() {
  const checkedInterests = form.querySelectorAll('[name="interests"]:checked');
  return {
    interests: [...checkedInterests].map((checkbox) => checkbox.value),
    level: form.elements.level.value,
    budget: Number(form.elements.budget.value),
    length: form.elements.tripLength.value,
    month: Number(form.elements.month.value),
    company: form.elements.company.value
  };
}

function fillInAnswers(answers) {
  form.querySelectorAll('[name="interests"]').forEach((checkbox) => {
    checkbox.checked = answers.interests.includes(checkbox.value);
  });
  form.elements.level.value = answers.level;
  form.elements.budget.value = answers.budget;
  form.elements.tripLength.value = answers.length;
  form.elements.month.value = answers.month;
  form.elements.company.value = answers.company;
}

function getNextMonth() {
  return (new Date().getMonth() + 1) % 12 + 1;
}

/* ---------- results ---------- */

function showResults(answers) {
  const all = getRecommendations(adventures, answers);
  const goodMatches = all.filter((match) => match.percent >= MIN_MATCH_TO_SHOW);
  const hasGoodMatches = goodMatches.length > 0;
  const shown = hasGoodMatches ? goodMatches.slice(0, MAX_RESULTS) : all.slice(0, FALLBACK_RESULTS);

  const title = document.getElementById("results-title");
  const note = document.getElementById("results-note");

  if (hasGoodMatches) {
    title.textContent = `${goodMatches.length} ${goodMatches.length === 1 ? "trip fits" : "trips fit"} what you told us`;
    note.textContent = `Sorted by match. The top one is a ${getMatchLabel(shown[0].percent).toLowerCase()}.`;
  } else {
    title.textContent = "Nothing fits perfectly";
    note.textContent = "Try a bigger budget, another month or more activity types. Here are the closest ones anyway.";
  }

  renderMatchCards(document.getElementById("results-grid"), shown);
  resultsSection.hidden = false;
  resultsSection.scrollIntoView({ behavior: "smooth" });
}

/* ---------- events ---------- */

async function handleSubmit(event) {
  event.preventDefault();

  if (!validateForm(form, rules)) {
    form.querySelector(".has-error").scrollIntoView({ behavior: "smooth", block: "center" });
    return;
  }

  const answers = readAnswers();
  showResults(answers);

  if (currentUser) {
    await api.savePreferences(answers).catch(() => showToast("Couldn't save your answers"));
  }
}

// remove the error of a question as soon as something is picked
function handleChange(event) {
  const fieldName = event.target.name;
  if (rules[fieldName]) {
    validateField(form, fieldName, rules[fieldName]);
  }
}

function handleReset() {
  // the browser resets the inputs after this event, so wait for it
  setTimeout(() => {
    clearFormErrors(form);
    updateBudgetLabel();
    resultsSection.hidden = true;
  });
}

/* ---------- start ---------- */

async function startQuizPage() {
  let lookups;
  try {
    [adventures, currentUser, lookups] = await Promise.all([api.getAdventures(), getCurrentUser(), api.getLookups()]);
  } catch (error) {
    showToast(error.message);
    return;
  }
  renderQuestions(lookups.categories);
  showSaveNote();

  if (currentUser?.preferences) {
    fillInAnswers(currentUser.preferences);
  } else {
    form.elements.month.value = getNextMonth();
  }
  updateBudgetLabel();

  form.elements.budget.addEventListener("input", updateBudgetLabel);
  form.addEventListener("change", handleChange);
  form.addEventListener("submit", handleSubmit);
  form.addEventListener("reset", handleReset);

  // "?show=1" (links from the home page and profile) shows saved results right away
  if (getParam("show") && currentUser?.preferences) {
    showResults(currentUser.preferences);
  }
}

startQuizPage();
