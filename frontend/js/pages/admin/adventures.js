// Admin panel → Adventures: the table and add / edit / delete (CRUD).
// Adding and editing use the same form in a <dialog> window.
// The lists in the form: regions and activities are loaded from the server (GET /api/lookups),
// months, groups and difficulty are fixed lists from the HTML.

const ADVENTURE_PHOTO_SIZE = 1000; // px
const ADVENTURE_COLUMNS = 8;

const adventureDialog = document.getElementById("adventure-dialog");
const adventureForm = document.getElementById("adventure-form");
const adventureAlert = document.getElementById("adventure-alert");
const adventureImagePreview = document.getElementById("image-preview");
const adventuresTable = document.getElementById("adventures-body");

let allAdventures = [];    // loaded from the server
let editingId = null;      // null = adding a new adventure
let uploadedImage = "";    // a photo that was uploaded as a file earlier

// the same checks and messages as on the server (AdventureController::readAdventureForm)
const adventureRules = {
  title: [required("Enter a title"), minLength(4, "Title is too short"), maxLength(60)],
  location: [required("Enter where it is")],
  regionId: [required("Choose a region")],
  category: [required("Choose a category")],
  difficulty: [required("Choose the difficulty")],
  days: [required("How many days?"), isWholeNumber(1, 14, "Days must be a whole number from 1 to 14")],
  price: [
    required("Enter the price"),
    isWholeNumber(1000, 1000000, "Price should be a whole number between 1 000 and 1 000 000 ₸")
  ],
  groupMax: [required("How many places per date?"), isWholeNumber(1, 40, "Group size must be from 1 to 40")],
  months: [atLeastOneChecked("Tick at least one month")],
  groupTypes: [atLeastOneChecked("Tick at least one type of group")],
  short: [required("Write a short description for the card"), maxLength(160)],
  description: [required("Write the full description"), minLength(40, "The description should be at least 40 characters")],
  image: [hasPhoto]
};

// a photo is needed: a link, a new file, or the photo the adventure already has
function hasPhoto(value) {
  const file = adventureForm.elements.imageFile.files[0];
  if (file && !file.type.startsWith("image/")) return "The file must be an image";
  if (!value.trim() && !file && !uploadedImage) return "Add a photo: paste a link or upload a file";
  return "";
}

/* ---------- table ---------- */

function adventureRowHtml(adventure) {
  const rating = adventure.rating === null ? "—" : `${adventure.rating.toFixed(1)} ★ <span class="muted small">(${adventure.reviewsCount})</span>`;
  return `
    <tr>
      <td><img class="thumb" src="${escapeHtml(imageSrc(adventure.image))}" alt=""></td>
      <td><strong>${escapeHtml(adventure.title)}</strong><br><span class="muted small">${escapeHtml(adventure.region)}</span></td>
      <td>${escapeHtml(adventure.categoryName)}</td>
      <td><span class="diff diff-${adventure.difficulty}">${DIFFICULTY[adventure.difficulty]}</span></td>
      <td>${formatDuration(adventure.days)}</td>
      <td>${formatPrice(adventure.price)}</td>
      <td>${rating}</td>
      <td class="actions">
        <a class="btn btn-ghost btn-sm" href="${ROOT}pages/details.html?id=${adventure.id}">View</a>
        <button type="button" class="btn btn-outline btn-sm" data-edit="${adventure.id}">Edit</button>
        <button type="button" class="btn btn-danger btn-sm" data-delete="${adventure.id}">Delete</button>
      </td>
    </tr>`;
}

function findLoadedAdventure(id) {
  return allAdventures.find((adventure) => adventure.id === id);
}

async function loadAdventures() {
  showTableLoading(adventuresTable, ADVENTURE_COLUMNS);
  try {
    allAdventures = await api.getAdventures();
    if (allAdventures.length === 0) {
      showTableMessage(adventuresTable, ADVENTURE_COLUMNS, "No adventures. Add the first one.");
      return;
    }
    adventuresTable.innerHTML = allAdventures.map(adventureRowHtml).join("");
  } catch (error) {
    showTableError(adventuresTable, ADVENTURE_COLUMNS, error.message, loadAdventures);
  }
}

/* ---------- form ---------- */

// fills the "Region" and "Activity" lists from the database
async function loadFormLists() {
  try {
    const { categories, regions } = await api.getLookups();
    adventureForm.elements.regionId.insertAdjacentHTML("beforeend", regions
      .map((region) => `<option value="${region.id}">${escapeHtml(region.name)}</option>`).join(""));
    adventureForm.elements.category.insertAdjacentHTML("beforeend", categories
      .map((category) => `<option value="${escapeHtml(category.code)}">${escapeHtml(category.name)}</option>`).join(""));
  } catch (error) {
    showToast(error.message);
  }
}

function setCheckedValues(name, values) {
  adventureForm.querySelectorAll(`[name="${name}"]`).forEach((checkbox) => {
    checkbox.checked = values.includes(checkbox.value);
  });
}

function getCheckedValues(name) {
  return [...adventureForm.querySelectorAll(`[name="${name}"]:checked`)].map((checkbox) => checkbox.value);
}

function fillForm(adventure) {
  const fields = adventureForm.elements;
  const isUploadedPhoto = adventure.image.startsWith("data:");

  fields.title.value = adventure.title;
  fields.location.value = adventure.location;
  fields.regionId.value = adventure.regionId;
  fields.category.value = adventure.category;
  fields.difficulty.value = adventure.difficulty;
  fields.days.value = adventure.days;
  fields.price.value = adventure.price;
  fields.groupMax.value = adventure.groupMax;
  fields.short.value = adventure.short;
  fields.description.value = adventure.description;
  fields.includes.value = adventure.includes.join("\n");
  fields.image.value = isUploadedPhoto ? "" : adventure.image;
  uploadedImage = isUploadedPhoto ? adventure.image : "";

  setCheckedValues("months", adventure.months.map(String));
  setCheckedValues("groupTypes", adventure.groupTypes);

  adventureImagePreview.src = imageSrc(adventure.image);
  adventureImagePreview.hidden = false;
}

// adventure = null opens an empty form for a new adventure
function openAdventureForm(adventure) {
  adventureForm.reset();
  clearFormErrors(adventureForm);
  hideAlert(adventureAlert);

  editingId = adventure ? adventure.id : null;
  uploadedImage = "";
  adventureImagePreview.hidden = true;
  document.getElementById("dialog-title").textContent = adventure ? "Edit adventure" : "Add adventure";

  if (adventure) fillForm(adventure);

  adventureDialog.showModal();
  adventureForm.elements.title.focus();
}

function readForm() {
  const fields = adventureForm.elements;
  return {
    title: fields.title.value.trim(),
    location: fields.location.value.trim(),
    regionId: Number(fields.regionId.value),
    category: fields.category.value,
    difficulty: fields.difficulty.value,
    days: Number(fields.days.value),
    price: Number(fields.price.value),
    groupMax: Number(fields.groupMax.value),
    months: getCheckedValues("months").map(Number),
    groupTypes: getCheckedValues("groupTypes"),
    short: fields.short.value.trim(),
    description: fields.description.value.trim(),
    includes: fields.includes.value.split("\n").map((line) => line.trim()).filter(Boolean),
    image: fields.image.value.trim() || uploadedImage
  };
}

async function handleAdventureSubmit(event) {
  event.preventDefault();
  hideAlert(adventureAlert);

  if (!validateForm(adventureForm, adventureRules)) {
    showAlert(adventureAlert, "Some fields need fixing.");
    return;
  }

  const adventure = readForm();

  // an uploaded file is used only when there is no link
  const file = adventureForm.elements.imageFile.files[0];
  if (file && !adventureForm.elements.image.value.trim()) {
    adventure.image = await resizePhoto(file, ADVENTURE_PHOTO_SIZE) ?? uploadedImage;
  }

  setFormBusy(adventureForm, true);
  try {
    if (editingId) {
      await api.updateAdventure(editingId, adventure);
    } else {
      await api.createAdventure(adventure);
    }
    adventureDialog.close();
    showToast(editingId ? "Changes saved" : "Adventure added");
    await Promise.all([loadAdventures(), showDashboard()]);
  } catch (error) {
    showServerError(adventureForm, adventureAlert, error);
  }
  setFormBusy(adventureForm, false);
}

function handleImageFileChange() {
  const file = adventureForm.elements.imageFile.files[0];
  if (file && file.type.startsWith("image/")) {
    adventureImagePreview.src = URL.createObjectURL(file);
    adventureImagePreview.hidden = false;
  }
  validateField(adventureForm, "image", adventureRules.image);
}

/* ---------- delete ---------- */

async function handleDelete(adventure) {
  const question = `Delete "${adventure.title}"? This can't be undone.\n\n` +
    "Its reviews are deleted too; bookings of this trip stay in the bookings list.";
  if (!confirm(question)) return;

  try {
    await api.deleteAdventure(adventure.id);
    showToast("Adventure deleted");
    await Promise.all([loadAdventures(), showDashboard()]);
  } catch (error) {
    showToast(error.message);
  }
}

// one listener for all Edit / Delete buttons in the table
function handleTableClick(event) {
  const editButton = event.target.closest("[data-edit]");
  const deleteButton = event.target.closest("[data-delete]");

  if (editButton) openAdventureForm(findLoadedAdventure(Number(editButton.dataset.edit)));
  if (deleteButton) handleDelete(findLoadedAdventure(Number(deleteButton.dataset.delete)));
}

function setUpAdventuresSection() {
  loadAdventures();
  loadFormLists();
  enableLiveValidation(adventureForm, adventureRules);

  document.getElementById("add-adventure").addEventListener("click", () => openAdventureForm(null));
  document.querySelectorAll("[data-close-dialog]").forEach((button) => {
    button.addEventListener("click", () => adventureDialog.close());
  });

  adventuresTable.addEventListener("click", handleTableClick);
  adventureForm.addEventListener("submit", handleAdventureSubmit);
  adventureForm.elements.imageFile.addEventListener("change", handleImageFileChange);

  // checkbox groups: remove the error as soon as one is ticked
  adventureForm.addEventListener("change", (event) => {
    const fieldName = event.target.name;
    if (fieldName === "months" || fieldName === "groupTypes") {
      validateField(adventureForm, fieldName, adventureRules[fieldName]);
    }
  });
}
