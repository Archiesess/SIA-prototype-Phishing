import { postJSON } from "../request.js";

const form = document.querySelector("#loginForm");
const email = form.elements.email;
const password = form.elements.password;
const submit = document.querySelector("#submitBtn");
const status = document.querySelector("#statusMessage");
const toggle = document.querySelector("#togglePassword");

toggle.addEventListener("click", () => {
  const visible = password.type === "password";
  password.type = visible ? "text" : "password";
  toggle.textContent = visible ? "Hide" : "Show";
  toggle.setAttribute("aria-label", visible ? "Hide password" : "Show password");
});

function validate(field) {
  const message = field.validity.valid ? "" : field === email
    ? "Enter a valid email address." : "Enter your password.";
  document.querySelector("#" + field.id + "Error").textContent = message;
  field.setAttribute("aria-invalid", String(Boolean(message)));
  return !message;
}

for (const field of [email, password]) {
  field.addEventListener("blur", () => validate(field));
  field.addEventListener("input", () => {
    if (field.getAttribute("aria-invalid") === "true") validate(field);
  });
}

window.addEventListener("pageshow", event => {
  if (event.persisted) {
    submit.disabled = false;
    delete submit.dataset.loading;
    status.textContent = "";
  }
});

form.addEventListener("submit", async event => {
  event.preventDefault();
  if (submit.disabled) return;
  const invalid = [email, password].filter(field => !validate(field));
  if (invalid.length) {
    invalid[0].focus();
    return;
  }
  submit.disabled = true;
  submit.dataset.loading = "";
  status.className = "status";
  status.textContent = "Signing in…";
  let redirecting = false;
  try {
    const { response, data } = await postJSON("login.php", {
      email: email.value.trim(), password: password.value
    });
    if (response.ok && data?.ok === true) {
      status.classList.add("is-success");
      status.textContent = "Signed in. Opening the workspace…";
      redirecting = true;
      location.assign("../Mailing/mailing.html");
      return;
    }
    status.textContent = response.status === 401 ? "Invalid email or password."
      : "Sign-in is unavailable. Please try again.";
  } catch {
    status.textContent = "Could not connect to the sign-in service.";
  } finally {
    if (!redirecting) {
      submit.disabled = false;
      delete submit.dataset.loading;
      status.classList.add("is-error");
    }
  }
});


if (new URLSearchParams(location.search).get("reason") === "session_expired") {
  status.className = "status is-warning";
  status.textContent = "Session expired — please sign in again.";
}
