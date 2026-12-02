// Contact page. Messages are saved in the messages table of the database.

const form = document.getElementById("contact-form");
const alertBox = document.getElementById("form-alert");

const rules = {
  name: [required("Tell us your name"), minLength(2, "Name is too short")],
  email: [required("We need an email to reply"), isEmail()],
  topic: [required("Choose what your message is about")],
  message: [
    required("Write your message"),
    minLength(20, "Please write a bit more — at least 20 characters"),
    maxLength(1000)
  ]
};

// logged in users don't have to type their name and email again
async function fillInUserDetails() {
  const user = await getCurrentUser();
  if (!user) return;
  form.elements.name.value = `${user.firstName} ${user.lastName}`;
  form.elements.email.value = user.email;
}

async function handleSubmit(event) {
  event.preventDefault();
  hideAlert(alertBox);

  if (!validateForm(form, rules)) {
    showAlert(alertBox, "Please check the form and try again.");
    return;
  }

  setFormBusy(form, true);
  try {
    await api.sendMessage({
      name: form.elements.name.value.trim(),
      email: form.elements.email.value.trim(),
      topic: form.elements.topic.value,
      message: form.elements.message.value.trim()
    });
    form.reset();
    showAlert(alertBox, "Thanks! Your message was sent. We usually reply within one working day.", "success");
    alertBox.scrollIntoView({ behavior: "smooth", block: "center" });
  } catch (error) {
    showServerError(form, alertBox, error);
  }
  setFormBusy(form, false);
}

/* ---------- start ---------- */

fillInUserDetails();
enableLiveValidation(form, rules);
form.addEventListener("submit", handleSubmit);
