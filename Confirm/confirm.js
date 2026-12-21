(() => {
  const form = document.getElementById("confirmForm");
  const nameInput = document.getElementById("fullName");
  const orgInput = document.getElementById("organization");
  const agreementInput = document.getElementById("userAgreement");
  const statusEl = document.getElementById("formStatus");
  const submitBtn = document.getElementById("submitBtn");

  const modal = document.getElementById("noticeModal");
  const noticeText = document.getElementById("noticeText");
  const closeModalBtn = document.getElementById("closeModalBtn");

  if (!form || !nameInput || !orgInput || !agreementInput || !statusEl || !submitBtn) return;

  const PROTOTYPE_MESSAGE =
    "HELLO WE ARE CCIS STUDENT AND WE CURRENTLY CONDUCTING A PROTOTYPE FOR OUR PROJECT, THANKYOU FOR YOUR TIME AND DONT WORRY ALL THE DETAILS YOU INPUT IS PROTECTED.";

  function setStatus(msg, type = "") {
    statusEl.textContent = msg;
    statusEl.className = "status-msg";
    if (type) statusEl.classList.add(type);
  }

  function openModal(message) {
    if (!modal) return;
    if (noticeText) noticeText.textContent = message || PROTOTYPE_MESSAGE;
    modal.hidden = false;
  }

  function closeModal() {
    if (!modal) return;
    modal.hidden = true;
  }

  closeModalBtn?.addEventListener("click", closeModal);
  modal?.addEventListener("click", (e) => {
    if (e.target === modal) closeModal();
  });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();

    const name = nameInput.value.trim();
    const organization = orgInput.value.trim();
    const agreed = agreementInput.checked;

    if (!name) {
      setStatus("Please enter your full name.", "is-error");
      nameInput.focus();
      return;
    }

    if (!organization) {
      setStatus("Please enter your organization.", "is-error");
      orgInput.focus();
      return;
    }

    if (!agreed) {
      setStatus("Please accept the user agreement before submitting.", "is-error");
      agreementInput.focus();
      return;
    }

    submitBtn.disabled = true;
    setStatus("Saving confirmation...");

    try {
      const response = await fetch(form.getAttribute("action") || "confirm.php", {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "Content-Type": "application/json",
          "Accept": "application/json"
        },
        body: JSON.stringify({
          name,
          organization,
          agreement: agreed
        })
      });

      const data = await response.json().catch(() => ({}));

      if (response.ok && data.ok) {
        setStatus("Confirmation recorded.", "is-success");
        form.reset();
        openModal(data.notice || PROTOTYPE_MESSAGE);
      } else {
        setStatus(data.message || "Failed to save confirmation.", "is-error");
      }
    } catch (_) {
      setStatus("Unable to reach confirm.php. Check your XAMPP server.", "is-error");
    } finally {
      submitBtn.disabled = false;
    }
  });
})();
