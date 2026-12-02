// The recommendation algorithm — the main feature of the project.
// No HTML here, only the logic. It is used by the quiz page and the home page.
//
// Every adventure is checked against the user's answers. Each check gives points
// and a short reason that is shown on the card:
//
//   activity type   35 points
//   difficulty      20
//   budget          20
//   trip length     10
//   season          10  (or −30 if the trip doesn't run that month)
//   who is going     5
//                  ---
//                  100

const MIN_MATCH_TO_SHOW = 45; // percent

function goodReason(text) {
  return { type: "good", text };
}

function okReason(text) {
  return { type: "ok", text };
}

function badReason(text) {
  return { type: "bad", text };
}

/* ---------- checks ---------- */

function checkActivity(adventure, answers) {
  if (answers.interests.includes(adventure.category)) {
    return { points: 35, reason: goodReason(`You're into ${adventure.categoryName.toLowerCase()}`) };
  }
  return { points: 0, reason: badReason("Not one of your picked activities") };
}

function checkDifficulty(adventure, answers) {
  const tripLevel = DIFFICULTY_ORDER.indexOf(adventure.difficulty);
  const userLevel = DIFFICULTY_ORDER.indexOf(answers.level);
  const difference = tripLevel - userLevel;

  if (difference === 0) {
    return { points: 20, reason: goodReason(`${DIFFICULTY[adventure.difficulty]} — right for your level`) };
  }
  if (difference < 0) {
    return { points: 13, reason: okReason("Easier than you can handle, a relaxed one") };
  }
  if (difference === 1) {
    return { points: 6, reason: okReason("A step harder than your usual level") };
  }
  return { points: 0, reason: badReason("Much harder than your level") };
}

function checkBudget(adventure, answers) {
  const overBudget = adventure.price - answers.budget;

  if (overBudget <= 0) {
    return { points: 20, reason: goodReason("Fits your budget") };
  }
  if (overBudget <= answers.budget * 0.15) {
    return { points: 8, reason: okReason(`${formatPrice(overBudget)} over your budget`) };
  }
  return { points: 0, reason: badReason(`Over budget by ${formatPrice(overBudget)}`) };
}

function checkTripLength(adventure, answers) {
  const { minDays, maxDays } = TRIP_LENGTHS[answers.length];
  const days = formatDuration(adventure.days);

  if (adventure.days >= minDays && adventure.days <= maxDays) {
    return { points: 10, reason: goodReason(`${days}, like you wanted`) };
  }
  if (adventure.days === minDays - 1 || adventure.days === maxDays + 1) {
    return { points: 5, reason: okReason(`${days} — a bit different from your plan`) };
  }
  return { points: 0, reason: badReason(`${days}, not what you planned`) };
}

function checkSeason(adventure, answers) {
  const month = MONTHS_FULL[answers.month - 1];

  if (adventure.months.includes(answers.month)) {
    return { points: 10, reason: goodReason(`Runs in ${month}`) };
  }
  return { points: -30, reason: badReason(`Doesn't run in ${month} (${formatSeason(adventure.months)})`) };
}

function checkGroup(adventure, answers) {
  if (adventure.groupTypes.includes(answers.company)) {
    return { points: 5, reason: null }; // nothing interesting to say here
  }
  return { points: 0, reason: badReason(`Not really made for ${GROUP_TYPES[answers.company].toLowerCase()}`) };
}

const CHECKS = [checkActivity, checkDifficulty, checkBudget, checkTripLength, checkSeason, checkGroup];
const REASON_ORDER = { good: 0, ok: 1, bad: 2 };

/* ---------- result ---------- */

// answers = { interests, level, budget, length, month, company } from the quiz
function scoreAdventure(adventure, answers) {
  const results = CHECKS.map((check) => check(adventure, answers));

  const points = results.reduce((sum, result) => sum + result.points, 0);
  const reasons = results
    .map((result) => result.reason)
    .filter((reason) => reason !== null)
    .sort((a, b) => REASON_ORDER[a.type] - REASON_ORDER[b.type]);

  return {
    adventure,
    percent: Math.max(0, Math.min(100, points)),
    reasons
  };
}

// all adventures scored, best match first (same score → higher rating first)
function getRecommendations(adventures, answers) {
  return adventures
    .map((adventure) => scoreAdventure(adventure, answers))
    .sort((a, b) => b.percent - a.percent || b.adventure.rating - a.adventure.rating);
}

function getMatchLabel(percent) {
  if (percent >= 80) return "Great match";
  if (percent >= 60) return "Good match";
  return "Worth a look";
}
