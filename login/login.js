const loginForm = document.getElementById("loginForm");
const emailInput = document.getElementById("email");
const passwordInput = document.getElementById("password");
const statusMessage = document.getElementById("statusMessage");
const submitBtn = document.getElementById("submitBtn");

function setStatus(text, type = "") {
  statusMessage.textContent = text;
  statusMessage.className = "status-message";
  if (type) {
    statusMessage.classList.add(type);
  }
}

loginForm.addEventListener("submit", async (event) => {
  event.preventDefault();

  const email = emailInput.value.trim();
  const password = passwordInput.value;

  if (!email || !password) {
    setStatus("Please enter both email and password.", "is-error");
    return;
  }

  submitBtn.disabled = true;
  setStatus("Signing in...");

  try {
    const response = await fetch("login.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "Accept": "application/json"
      },
      body: JSON.stringify({ email, password })
    });

    const data = await response.json();

    if (response.ok && data.ok) {
      setStatus(`Signed in as ${data.email}. Redirecting to Mailing...`, "is-success");
      const targetUrl = data.redirect || "../Mailing/Mailing.html";
      setTimeout(() => {
        window.location.href = targetUrl;
      }, 400);
    } else {
      setStatus(data.message || "Invalid email or password.", "is-error");
    }
  } catch (error) {
    setStatus("Could not connect to login.php.", "is-error");
  } finally {
    submitBtn.disabled = false;
  }
});
