// Small helpers used on many pages.

// The web address of the site root: "/" (a page may set <body data-root="..."> to change it).
// Every link and API address starts with it: `${ROOT}pages/details.html?id=5`.
const ROOT = document.body.dataset.root || "/";

function formatPrice(amount) {
  return `${Number(amount).toLocaleString("ru-RU")} ₸`;
}

// "2026-10-18" → "18.10.2026"
function formatDate(isoDate) {
  if (!isoDate) return "—";
  const [year, month, day] = isoDate.slice(0, 10).split("-");
  return `${day}.${month}.${year}`;
}

// "2026-11-18T16:05:00+05:00" → "18.11.2026 16:05"
function formatDateTime(isoDateTime) {
  const date = new Date(isoDateTime);
  const hours = String(date.getHours()).padStart(2, "0");
  const minutes = String(date.getMinutes()).padStart(2, "0");
  return `${formatDate(toInputDate(date))} ${hours}:${minutes}`;
}

// Date → "2026-10-18", the format of <input type="date">
function toInputDate(date) {
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${date.getFullYear()}-${month}-${day}`;
}

function formatDuration(days) {
  return days === 1 ? "1 day" : `${days} days`;
}

function formatStars(rating) {
  const filled = Math.round(rating);
  return "★".repeat(filled) + "☆".repeat(5 - filled);
}

// [4, 5, 6, 9, 10] → "Apr–Jun, Sep–Oct"
function formatSeason(months) {
  if (months.length === 12) return "All year";

  const sorted = [...months].sort((a, b) => a - b);
  const ranges = [];
  for (const month of sorted) {
    const lastRange = ranges[ranges.length - 1];
    if (lastRange && month === lastRange.to + 1) {
      lastRange.to = month;
    } else {
      ranges.push({ from: month, to: month });
    }
  }

  // a winter season (Dec–Mar) comes out as "Jan–Mar" + "Dec", so join them
  const first = ranges[0];
  const last = ranges[ranges.length - 1];
  if (ranges.length > 1 && first.from === 1 && last.to === 12) {
    first.from = last.from;
    ranges.pop();
  }

  return ranges
    .map((range) => range.from === range.to
      ? MONTHS[range.from - 1]
      : `${MONTHS[range.from - 1]}–${MONTHS[range.to - 1]}`)
    .join(", ");
}

// Everything typed by users goes through this before it is put into innerHTML,
// otherwise someone could add <script> to an adventure title.
function escapeHtml(text) {
  return String(text ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

function imageSrc(path) {
  if (!path) return `${ROOT}images/ui/placeholder.svg`;
  if (path.startsWith("data:") || path.startsWith("http")) return path;
  return ROOT + path;
}

function getParam(name) {
  return new URLSearchParams(window.location.search).get(name);
}

// Makes a picked photo smaller before sending it to the server: a phone photo is 3–5 MB,
// a 300px avatar is about 30 KB, so the database stays small and pages load fast.
// Returns a promise with the image as a data URL, or null if the file can't be read.
function resizePhoto(file, maxSize) {
  return new Promise((resolve) => {
    const reader = new FileReader();
    reader.onload = () => {
      const image = new Image();
      image.onload = () => {
        const scale = Math.min(1, maxSize / Math.max(image.width, image.height));
        const canvas = document.createElement("canvas");
        canvas.width = Math.round(image.width * scale);
        canvas.height = Math.round(image.height * scale);
        canvas.getContext("2d").drawImage(image, 0, 0, canvas.width, canvas.height);
        resolve(canvas.toDataURL("image/jpeg", 0.8));
      };
      image.onerror = () => resolve(null);
      image.src = reader.result;
    };
    reader.readAsDataURL(file);
  });
}
