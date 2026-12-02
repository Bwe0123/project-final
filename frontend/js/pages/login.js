// Login page. The form is sent with fetch to POST /api/login (AccountController::logIn).
// A user who is already logged in never sees this page: they are sent on to ?next= or the home page.

const form = document.getElementById("login-form");
const alertBox = document.getElementById("form-alert");

const rules = {
  email: [required("Enter your email"), isEmail()],
  password: [required("Enter your password")]
};

// message on top of the form depending on how the user got here
function showWelcomeMessage() {
  const registeredEmail = getParam("registered");
  const resetEmail = getParam("reset");

  if (registeredEmail) {
    form.elements.email.value = registeredEmail;
    showAlert(alertBox, "Your account has been created. Log in with your new password.", "success");
  } else if (resetEmail) {
    form.elements.email.value = resetEmail;
    showAlert(alertBox, "Password changed. You can log in now.", "success");
  } else if (getParam("next")) {
    showAlert(alertBox, "Please log in to continue.", "info");
  }
}

async function handleSubmit(event) {
  event.preventDefault();
  hideAlert(alertBox);

  if (!validateForm(form, rules)) {
    showAlert(alertBox, "Please fill in both fields correctly.");
    return;
  }

  setFormBusy(form, true);
  try {
    // the server checks that the account exists and the password is right
    await api.logIn(form.elements.email.value, form.elements.password.value);
    window.location.href = getPageAfterLogin();
  } catch (error) {
    if (error.field === "password") form.elements.password.value = "";
    showServerError(form, alertBox, error);
    setFormBusy(form, false);
  }
}

/* ---------- start ---------- */

redirectIfLoggedIn(getPageAfterLogin());
showWelcomeMessage();
enableLiveValidation(form, rules);
form.addEventListener("submit", handleSubmit);
