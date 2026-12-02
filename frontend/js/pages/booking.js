// Booking form (pages/booking.html?id=5). The page is static: this script loads the trip
// (GET /api/adventures/5), draws the form and the trip summary, and then:
//   - checks the form before sending (date in the season, people, phone, terms);
//   - counts the price live while you change people and extras. It is only a
//     preview — the server counts the real total again (BookingService::calculateTotal);
//   - asks the server how many places are left on the chosen date (AJAX);
//   - sends the booking with fetch and opens the confirmation page.

const NOTES_MAX_LENGTH = 300;
const FEW_PLACES = 3; // "only N places left" is shown as a warning from this number

const main = document.getElementById("main");

// these exist only after the page is drawn (see startBookingPage)
let form = null;
let alertBox = null;
let availabilityHint = null;
let trip = null; // { id, price, months, groupMax }
let placesLeft = 0; // updated when a date is chosen

/* ---------- rules ---------- */

function calculateTotal(people, withGear, withPickup) {
  let total = trip.price * people;
  if (withGear) total += GEAR_PRICE_PER_PERSON * people;
  if (withPickup) total += PICKUP_PRICE_PER_GROUP;
  return total;
}

function getDateLimits() {
  const tomorrow = new Date();
  tomorrow.setDate(tomorrow.getDate() + 1);
  tomorrow.setHours(0, 0, 0, 0);

  const inOneYear = new Date();
  inOneYear.setFullYear(inOneYear.getFullYear() + 1);

  return { earliest: tomorrow, latest: inOneYear };
}

// the date must be in the future, not too far, and in the trip's season
function tripDateError(value) {
  const { earliest, latest } = getDateLimits();
  const date = new Date(`${value}T00:00:00`);
  const month = date.getMonth() + 1;

  if (Number.isNaN(date.getTime())) return "Enter a valid date";
  if (date < earliest) return "The date has to be in the future — the earliest is tomorrow";
  if (date > latest) return "We only take bookings up to one year ahead";
  if (!trip.months.includes(month)) {
    return `This trip doesn't run in ${MONTHS_FULL[month - 1]}. Season: ${formatSeason(trip.months)}`;
  }
  return "";
}

function isValidTripDate() {
  return (value) => (value === "" ? "" : tripDateError(value));
}

// uses the free places the server told us about for the chosen date
function fitsInFreePlaces() {
  return (value) => {
    const people = Number(value);
    if (!Number.isInteger(people) || people <= placesLeft) return "";
    return placesLeft === 0
      ? "This date is fully booked — please choose another day"
      : `Only ${placesLeft} ${placesLeft === 1 ? "place is" : "places are"} left on this date`;
  };
}

let rules = null;

function buildRules() {
  return {
    date: [required("Choose a date"), isValidTripDate()],
    people: [
      required("How many people are going?"),
      isWholeNumber(1, trip.groupMax, `Number of people must be from 1 to ${trip.groupMax}`),
      fitsInFreePlaces()
    ],
    phone: [required("We need a phone number to contact you before the trip"), isPhone()],
    notes: [maxLength(NOTES_MAX_LENGTH, `Please keep notes under ${NOTES_MAX_LENGTH} characters`)],
    agree: [isChecked("Please accept the cancellation rules")]
  };
}

/* ---------- free places on the chosen date (AJAX) ---------- */

async function checkAvailability() {
  const date = form.elements.date.value;
  placesLeft = trip.groupMax;
  availabilityHint.classList.remove("is-warning");

  if (date === "" || tripDateError(date) !== "") {
    availabilityHint.textContent = "";
    return;
  }

  availabilityHint.textContent = "Checking free places…";
  try {
    const availability = await api.getAvailability(trip.id, date);
    if (form.elements.date.value !== date) return; // the date was changed while we waited

    placesLeft = availability.placesLeft;
    availabilityHint.textContent = placesLeft === 0
      ? "This date is fully booked — please choose another day."
      : `${placesLeft} of ${availability.groupMax} places left on this date.`;
    availabilityHint.classList.toggle("is-warning", placesLeft <= FEW_PLACES);
    validateField(form, "people", rules.people);
  } catch {
    availabilityHint.textContent = "Couldn't check the free places now — they will be checked when you book.";
  }
}

/* ---------- live price ---------- */

function updatePriceSummary() {
  const people = Number(form.elements.people.value);
  const isValidPeople = Number.isInteger(people) && people >= 1 && people <= trip.groupMax;
  const count = isValidPeople ? people : 0;
  const withGear = form.elements.gear.checked;
  const withPickup = form.elements.pickup.checked;

  const rows = [[`${formatPrice(trip.price)} × ${count || "–"}`, trip.price * count]];
  if (withGear) rows.push([`Gear rental × ${count || "–"}`, GEAR_PRICE_PER_PERSON * count]);
  if (withPickup) rows.push(["Pickup from your hotel", PICKUP_PRICE_PER_GROUP]);

  const total = count ? calculateTotal(count, withGear, withPickup) : 0;

  document.getElementById("summary-rows").innerHTML = `
    ${rows.map(([label, amount]) => `<li><span>${label}</span><span>${formatPrice(amount)}</span></li>`).join("")}
    <li class="total"><span>Total</span><span>${formatPrice(total)}</span></li>`;
}

function updateNotesCounter() {
  document.getElementById("notes-count").textContent = `${form.elements.notes.value.length} / ${NOTES_MAX_LENGTH}`;
}

/* ---------- sending ---------- */

function readBooking() {
  const fields = form.elements;
  return {
    adventureId: trip.id,
    date: fields.date.value,
    people: Number(fields.people.value),
    gear: fields.gear.checked,
    pickup: fields.pickup.checked,
    phone: fields.phone.value.trim(),
    notes: fields.notes.value.trim(),
    agree: fields.agree.checked
  };
}

async function handleSubmit(event) {
  event.preventDefault();
  hideAlert(alertBox);

  if (!validateForm(form, rules)) {
    showAlert(alertBox, "Some details are missing or wrong — see the fields below.");
    return;
  }

  setFormBusy(form, true);
  try {
    const booking = await api.createBooking(readBooking());
    window.location.href = `${ROOT}pages/confirmation.html?id=${booking.id}&new=1`;
  } catch (error) {
    showServerError(form, alertBox, error);
    if (error.status === 409) checkAvailability(); // someone else took the places meanwhile
    setFormBusy(form, false);
  }
}

/* ---------- drawing the page ---------- */

function bookingPageHtml(adventure, user) {
  const detailsLink = `${ROOT}pages/details.html?id=${adventure.id}`;
  const { earliest, latest } = getDateLimits();

  return `
    <section class="page-head">
      <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
          <a href="${ROOT}index.html">Home</a> / <a href="${ROOT}pages/adventures.html">Adventures</a> /
          <a href="${detailsLink}">${escapeHtml(adventure.title)}</a> / Booking
        </nav>
        <h1>Book your trip</h1>
        <p><a href="${detailsLink}">&larr; Back to the trip</a></p>
      </div>
    </section>

    <section class="section-tight">
      <div class="container">
        <div class="booking-layout">
          <div class="form-card">
            <div class="alert alert-error" id="form-alert" role="alert" hidden></div>
            <form id="booking-form" novalidate>
              <div class="field-row">
                <div class="field">
                  <label for="date">Date</label>
                  <input type="date" id="date" name="date" min="${toInputDate(earliest)}" max="${toInputDate(latest)}">
                  <p class="field-hint">Runs ${escapeHtml(formatSeason(adventure.months))}.</p>
                  <p class="field-hint" id="availability-hint" aria-live="polite"></p>
                  <p class="field-error"></p>
                </div>
                <div class="field">
                  <label for="people">Number of people</label>
                  <input type="number" id="people" name="people" min="1" max="${adventure.groupMax}" value="1" inputmode="numeric">
                  <p class="field-hint">From 1 to ${adventure.groupMax} people.</p>
                  <p class="field-error"></p>
                </div>
              </div>

              <div class="field">
                <span class="field-label">Extras</span>
                <label class="check"><input type="checkbox" name="gear"> Rent gear (backpack, poles, jacket) — ${formatPrice(GEAR_PRICE_PER_PERSON)} per person</label>
                <label class="check"><input type="checkbox" name="pickup"> Pickup from your hotel — ${formatPrice(PICKUP_PRICE_PER_GROUP)} per group</label>
              </div>

              <div class="field">
                <label for="phone">Contact phone</label>
                <input type="tel" id="phone" name="phone" value="${escapeHtml(user.phone)}" placeholder="+7 701 123 45 67" autocomplete="tel">
                <p class="field-hint">The guide will call or text you the day before.</p>
                <p class="field-error"></p>
              </div>

              <div class="field">
                <label for="notes">Anything we should know? <span class="optional">(optional)</span></label>
                <textarea id="notes" name="notes" maxlength="${NOTES_MAX_LENGTH}" placeholder="Allergies, kids' ages, shoe size for rental..."></textarea>
                <p class="field-hint" id="notes-count">0 / ${NOTES_MAX_LENGTH}</p>
                <p class="field-error"></p>
              </div>

              <div class="field">
                <label class="check"><input type="checkbox" name="agree"> I understand that cancellation is free up to 48 hours before the trip</label>
                <p class="field-error"></p>
              </div>

              <button type="submit" class="btn btn-primary">Confirm booking</button>
            </form>
          </div>

          <aside class="form-card summary">
            <img src="${escapeHtml(imageSrc(adventure.image))}" alt="${escapeHtml(adventure.title)}">
            <h2 class="summary-title">${escapeHtml(adventure.title)}</h2>
            <p class="muted small">${escapeHtml(adventure.location)} · ${formatDuration(adventure.days)}</p>
            <ul class="summary-rows" id="summary-rows" aria-live="polite"></ul>
            <p class="muted small summary-note">You pay the guide on the day of the trip.</p>
          </aside>
        </div>
      </div>
    </section>`;
}

/* ---------- start ---------- */

async function startBookingPage() {
  const user = await requirePageUser();

  const id = Number(getParam("id"));
  if (!Number.isInteger(id) || id < 1) {
    showPageError(404, "This booking link is broken or the trip was removed.");
    return;
  }

  let adventure;
  try {
    adventure = await api.getAdventure(id);
  } catch (error) {
    if (error.status === 404) {
      showPageError(404, "This booking link is broken or the trip was removed.");
    } else {
      showError(main, error.message, startBookingPage);
    }
    return;
  }

  document.title = `Book: ${adventure.title} — Tropa`;
  document.querySelector('meta[name="description"]').content = `Book ${adventure.title} with a local guide.`;
  main.removeAttribute("aria-busy");
  main.innerHTML = bookingPageHtml(adventure, user);

  trip = { id: adventure.id, price: adventure.price, months: adventure.months, groupMax: adventure.groupMax };
  placesLeft = trip.groupMax;
  form = document.getElementById("booking-form");
  alertBox = document.getElementById("form-alert");
  availabilityHint = document.getElementById("availability-hint");
  rules = buildRules();

  updatePriceSummary();
  updateNotesCounter();
  enableLiveValidation(form, rules);

  form.addEventListener("input", updatePriceSummary);
  form.addEventListener("change", updatePriceSummary);
  form.elements.date.addEventListener("change", checkAvailability);
  form.elements.notes.addEventListener("input", updateNotesCounter);
  form.addEventListener("submit", handleSubmit);
}

startBookingPage();
