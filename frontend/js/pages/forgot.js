// Forgot password page, in two steps:
// 1) the user enters their email, the server creates a one-time link valid for 1 hour.
//    A real website would email it. This project has no mail server, so the link is
//    written to the server log, and in development mode the page shows it too;
// 2) the link opens this page with ?token=..., and the user sets a new password.

const emailForm = document.getElementById("forgot-form");
const passwordForm = document.getElementById("reset-form");
const alertBox = document.getElementById("form-alert");
// The token is 64 letters/digits (a-f, 0-9). If the link was copied with something extra at
// the end (a space, a piece of the log line), keep only the real 64 characters.
const resetToken = (getParam("token") ?? "").trim().match(/^[a-f0-9]{64}/i)?.[0] ?? getParam("token");

const emailRules = {
  email: [required("Enter the email you registered with"), isEmail()]
};

const passwordRules = {
  password: [required("Enter a new password"), isStrongPassword()],
  confirmPassword: [required("Repeat the new password"), matchesField("password")]
};

async function handleEmailSubmit(event) {
  event.preventDefault();
  hideAlert(alertBox);
  if (!validateForm(emailForm, emailRules)) return;

  setFormBusy(emailForm, true);
  try {
    const result = await api.requestPasswordReset(emailForm.elements.email.value.trim());
    emailForm.hidden = true;
    showAlert(alertBox, "If this email is registered, we've sent a link to reset the password.", "success");
    if (result.demoResetLink) showDemoLink(result.demoResetLink);
  } catch (error) {
    showServerError(emailForm, alertBox, error);
    setFormBusy(emailForm, false);
  }
}

// development only: there is no mail server, so the "email" is shown on the page
function showDemoLink(link) {
  const note = document.createElement("p");
  note.className = "alert alert-info";
  note.innerHTML = `Demo mode (no mail server): <a href="${escapeHtml(link)}">open your reset link</a>.`;
  alertBox.after(note);
}

async function handlePasswordSubmit(event) {
  event.preventDefault();
  hideAlert(alertBox);
  if (!validateForm(passwordForm, passwordRules)) return;

  setFormBusy(passwordForm, true);
  try {
    const { email } = await api.setNewPassword(resetToken, passwordForm.elements.password.value);
    window.location.href = `${ROOT}login.html?reset=${encodeURIComponent(email)}`;
  } catch (error) {
    showServerError(passwordForm, alertBox, error);
    setFormBusy(passwordForm, false);
  }
}

/* ---------- start ---------- */

if (resetToken) {
  emailForm.hidden = true;
  passwordForm.hidden = false;
}

enableLiveValidation(emailForm, emailRules);
enableLiveValidation(passwordForm, passwordRules);
emailForm.addEventListener("submit", handleEmailSubmit);
passwordForm.addEventListener("submit", handlePasswordSubmit);
