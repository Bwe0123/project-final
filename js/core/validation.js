// Form validation used on every form of the site.
//
// A form gets an object of rules: field name → list of checks.
//
//   const rules = {
//     email: [required("Enter your email"), isEmail()],
//     password: [required("Enter a password"), isStrongPassword()]
//   };
//
// A check is a function (value, form, fieldName) that returns an error message,
// or "" when the value is fine. The first failing check is shown under the field.

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i;
const PHONE_PATTERN = /^(\+7|8)7\d{9}$/; // Kazakhstan mobile: +7 7xx xxx xx xx

/* ---------- checks ---------- */

function required(message = "This field is required") {
  return (value) => (value.trim() === "" ? message : "");
}

function isEmail() {
  return (value) => {
    if (value.trim() === "") return "";
    return EMAIL_PATTERN.test(value.trim()) ? "" : "Please enter a valid email, like name@mail.com";
  };
}

function minLength(length, message = `Must be at least ${length} characters`) {
  return (value) => (value !== "" && value.trim().length < length ? message : "");
}

function maxLength(length, message = `Must be ${length} characters or less`) {
  return (value) => (value.length > length ? message : "");
}

function isStrongPassword() {
  return (value) => {
    if (value === "") return "";
    if (value.length < 8) return "Password is too short — use at least 8 characters";
    if (!/[a-z]/i.test(value) || !/\d/.test(value)) return "Use both letters and numbers in the password";
    return "";
  };
}

function matchesField(otherFieldName, message = "Passwords do not match") {
  return (value, form) => (value !== "" && value !== form.elements[otherFieldName].value ? message : "");
}

function isPhone() {
  return (value) => {
    if (value.trim() === "") return "";
    const digits = value.replace(/[\s\-()]/g, "");
    return PHONE_PATTERN.test(digits) ? "" : "Phone should look like +7 701 123 45 67";
  };
}

function isWholeNumber(min, max, message = `Enter a whole number from ${min} to ${max}`) {
  return (value) => {
    if (value === "") return "";
    const number = Number(value);
    return Number.isInteger(number) && number >= min && number <= max ? "" : message;
  };
}

// for a single checkbox like "I agree"
function isChecked(message) {
  return (value, form, fieldName) => (form.elements[fieldName].checked ? "" : message);
}

// for a group of checkboxes with the same name
function atLeastOneChecked(message) {
  return (value, form, fieldName) =>
    form.querySelector(`[name="${fieldName}"]:checked`) ? "" : message;
}

function isImageFile(maxSizeMb = 5) {
  return (value, form, fieldName) => {
    const file = form.elements[fieldName].files[0];
    if (!file) return "";
    if (!file.type.startsWith("image/")) return "Please choose an image file (JPG or PNG)";
    if (file.size > maxSizeMb * 1024 * 1024) return `The photo is too big — max ${maxSizeMb} MB`;
    return "";
  };
}

function isBirthDate() {
  return (value) => {
    if (value === "") return "";
    const birthDate = new Date(value);
    const age = (Date.now() - birthDate.getTime()) / (365.25 * 24 * 60 * 60 * 1000);
    if (Number.isNaN(age)) return "Enter a valid date";
    if (age < 0) return "Date of birth can't be in the future";
    if (age < 14) return "You must be at least 14 years old to register";
    if (age > 110) return "Please check the year";
    return "";
  };
}

/* ---------- running the checks ---------- */

// Radio buttons and checkboxes with the same name come back as a list.
// For those we use the first one to know where to show the error.
function getFieldElement(form, fieldName) {
  const element = form.elements[fieldName];
  return element instanceof RadioNodeList ? element[0] : element;
}

function validateField(form, fieldName, checks) {
  const value = form.elements[fieldName].value ?? "";
  const element = getFieldElement(form, fieldName);

  for (const check of checks) {
    const error = check(value, form, fieldName);
    if (error) {
      showFieldError(element, error);
      return false;
    }
  }
  clearFieldError(element);
  return true;
}

// Checks every field, shows all errors and puts the cursor into the first wrong field.
function validateForm(form, rules) {
  const wrongFields = Object.keys(rules).filter(
    (fieldName) => !validateField(form, fieldName, rules[fieldName])
  );

  if (wrongFields.length > 0) {
    getFieldElement(form, wrongFields[0]).focus();
  }
  return wrongFields.length === 0;
}

// Check a field again when the user leaves it, and remove the error while they fix it.
function enableLiveValidation(form, rules) {
  for (const [fieldName, checks] of Object.entries(rules)) {
    const element = form.elements[fieldName];
    const inputs = element instanceof RadioNodeList ? [...element] : [element];

    for (const input of inputs) {
      input.addEventListener("blur", () => {
        if (input.value !== "" || hasError(input)) validateField(form, fieldName, checks);
      });
      input.addEventListener("input", () => {
        if (hasError(input)) validateField(form, fieldName, checks);
      });
    }
  }
}

/* ---------- showing errors ---------- */

// the block around an input that holds its label and error text
function getFieldBox(input) {
  return input.closest(".field, fieldset");
}

function hasError(input) {
  return getFieldBox(input).classList.contains("has-error");
}

function showFieldError(input, message) {
  const box = getFieldBox(input);
  let errorText = box.querySelector(".field-error");
  if (!errorText) {
    errorText = document.createElement("p");
    errorText.className = "field-error";
    box.append(errorText);
  }
  errorText.textContent = message;
  box.classList.add("has-error");
  input.setAttribute("aria-invalid", "true");
}

function clearFieldError(input) {
  getFieldBox(input).classList.remove("has-error");
  input.removeAttribute("aria-invalid");
}

function clearFormErrors(form) {
  form.querySelectorAll(".has-error").forEach((box) => box.classList.remove("has-error"));
}

// the message box on top of a form; type is "error", "success" or "info"
function showAlert(box, message, type = "error") {
  box.textContent = message;
  box.className = `alert alert-${type}`;
  box.hidden = false;
}

function hideAlert(box) {
  box.hidden = true;
}

// An error that came back from the server (see ApiError in api.js).
// If the server named a field, the message goes under that field, otherwise on top of the form.
function showServerError(form, alertBox, error) {
  const element = error.field ? getFieldElement(form, error.field) : null;
  if (element) {
    showFieldError(element, error.message);
    element.focus();
    showAlert(alertBox, "Please check the highlighted field.");
  } else {
    showAlert(alertBox, error.message);
  }
}

// disables the submit button while the request is on its way, so it isn't sent twice
function setFormBusy(form, isBusy) {
  form.querySelectorAll('[type="submit"]').forEach((button) => {
    button.disabled = isBusy;
  });
}
