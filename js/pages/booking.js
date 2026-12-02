// Booking form. The trip summary is rendered by PHP (pages/booking.php). This script:
//   - checks the form before sending (date in the season, people, phone, terms);
//   - counts the price live while you change people and extras. It is only a
//     preview — the server counts the real total again (BookingService::calculateTotal);
//   - asks the server how many places are left on the chosen date (AJAX);
//   - sends the booking with fetch and opens the confirmation page.

const NOTES_MAX_LENGTH = 300;
const FEW_PLACES = 3; // "only N places left" is shown as a warning from this number

const form = document.getElementById("booking-form");
const alertBox = document.getElementById("form-alert");
const availabilityHint = document.getElementById("availability-hint");
const trip = JSON.parse(document.getElementById("trip-data").textContent); // { id, price, months, groupMax }

let placesLeft = trip.groupMax; // updated when a date is chosen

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

const rules = {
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
    window.location.href = `${ROOT}pages/confirmation.php?id=${booking.id}&new=1`;
  } catch (error) {
    showServerError(form, alertBox, error);
    if (error.status === 409) checkAvailability(); // someone else took the places meanwhile
    setFormBusy(form, false);
  }
}

/* ---------- start ---------- */

updatePriceSummary();
updateNotesCounter();
enableLiveValidation(form, rules);

form.addEventListener("input", updatePriceSummary);
form.addEventListener("change", updatePriceSummary);
form.elements.date.addEventListener("change", checkAvailability);
form.elements.notes.addEventListener("input", updateNotesCounter);
form.addEventListener("submit", handleSubmit);
