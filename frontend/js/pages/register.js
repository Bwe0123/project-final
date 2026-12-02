// Register page: creates a new account and sends the user to the login page.
// A user who is already logged in is sent to their profile.

const PROFILE_PHOTO_SIZE = 300; // px
const REQUIRED_FIELDS = ["firstName", "lastName", "email", "password", "confirmPassword"];

const form = document.getElementById("register-form");
const alertBox = document.getElementById("form-alert");
const photoPreview = document.getElementById("photo-preview");

// whether the email is free is checked by the server when the form is sent
const rules = {
  firstName: [required("Enter your first name"), maxLength(40)],
  lastName: [required("Enter your last name"), maxLength(40)],
  email: [required("Enter your email"), isEmail()],
  phone: [isPhone()],
  birthDate: [isBirthDate()],
  photo: [isImageFile()],
  password: [required("Create a password"), isStrongPassword()],
  confirmPassword: [required("Repeat the password"), matchesField("password")]
};

function isFormEmpty() {
  return REQUIRED_FIELDS.every((fieldName) => form.elements[fieldName].value.trim() === "");
}

function showPhotoPreview() {
  const file = form.elements.photo.files[0];
  if (file && file.type.startsWith("image/")) {
    photoPreview.src = URL.createObjectURL(file);
  }
  validateField(form, "photo", rules.photo);
}

async function readForm() {
  const fields = form.elements;
  const photoFile = fields.photo.files[0];
  const photo = photoFile ? await resizePhoto(photoFile, PROFILE_PHOTO_SIZE) : null;

  return {
    firstName: fields.firstName.value.trim(),
    lastName: fields.lastName.value.trim(),
    email: fields.email.value.trim(),
    password: fields.password.value,
    phone: fields.phone.value.trim(),
    birthDate: fields.birthDate.value,
    photo: photo ?? ""
  };
}

async function handleSubmit(event) {
  event.preventDefault();
  hideAlert(alertBox);

  if (!validateForm(form, rules)) {
    const message = isFormEmpty()
      ? "The form is empty. Fill in the fields marked below."
      : "Please fix the highlighted fields.";
    showAlert(alertBox, message);
    return;
  }

  setFormBusy(form, true);
  try {
    const user = await api.register(await readForm());
    window.location.href = `${ROOT}login.html?registered=${encodeURIComponent(user.email)}`;
  } catch (error) {
    showServerError(form, alertBox, error);
    setFormBusy(form, false);
  }
}

/* ---------- start ---------- */

redirectIfLoggedIn(`${ROOT}profile.html`);
enableLiveValidation(form, rules);
form.elements.photo.addEventListener("change", showPhotoPreview);
form.addEventListener("submit", handleSubmit);
