// Fixed lists and values used all over the site.
// The server has the same lists (backend/app/Core/Labels.php, the categories table)
// and checks every value again — these copies only make the pages fast.

const CATEGORIES = {
  hiking: "Hiking",
  water: "Water",
  snow: "Snow",
  horse: "Horse riding",
  cycling: "Cycling",
  camping: "Camping",
  roadtrip: "Road trip"
};

const DIFFICULTY = {
  easy: "Easy",
  moderate: "Moderate",
  hard: "Hard"
};

// from the easiest to the hardest, used to compare levels
const DIFFICULTY_ORDER = ["easy", "moderate", "hard"];

const GROUP_TYPES = {
  solo: "Solo",
  couple: "Couple",
  friends: "Friends",
  family: "Family with kids"
};

// answers to "How long?" in the quiz
const TRIP_LENGTHS = {
  day: { label: "One day", minDays: 1, maxDays: 1 },
  weekend: { label: "Weekend", minDays: 2, maxDays: 3 },
  long: { label: "3+ days", minDays: 3, maxDays: 30 }
};

const MONTHS = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
const MONTHS_FULL = [
  "January", "February", "March", "April", "May", "June",
  "July", "August", "September", "October", "November", "December"
];

const BOOKING_STATUSES = ["Pending", "Confirmed", "Completed", "Cancelled"];

// extras on the booking form, in tenge (the server counts the real total: BookingService)
const GEAR_PRICE_PER_PERSON = 4000;
const PICKUP_PRICE_PER_GROUP = 6000;
