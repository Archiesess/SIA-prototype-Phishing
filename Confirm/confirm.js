import { postJSON, requestJSON } from "../request.js";

const form = document.querySelector("#confirmForm");
const submit = document.querySelector("#submitBtn");
const status = document.querySelector("#formStatus");
const modal = document.querySelector("#noticeModal");
const notice = document.querySelector("#noticeText");
const timestamp = document.querySelector("#submittedTime");
const campaign = new URLSearchParams(location.search).get("campaign");
const approvedOrganizations = ["IbITS","Microsoft","AWS","GDG","CISCO","AsCII","ARK"];
form.elements.organization.replaceChildren(...approvedOrganizations.map(code => new Option(code, code)));
const participantKey = (() => {
  let key = localStorage.getItem("phishdefense-participant-key");
  if (!key) { key = crypto.randomUUID(); localStorage.setItem("phishdefense-participant-key", key); }
  return key;
})();
function recordActivity(eventType) {
  if (!campaign) return;
  postJSON("../api/activity.php", { campaign_id: Number(campaign), participant_key: participantKey, event_type: eventType }).catch(() => {});
}
const fields = [
  { input: form.elements.name, error: "nameError", count: "nameCount", message: "Enter a fictional full name." },
  { input: form.elements.organization, error: "orgError", count: "orgCount", message: "Enter a fictional organization." },
  { input: form.elements.agreement, error: "agreementError", message: "Accept the agreement to save this practice entry." }
];

function updateCounters() {
  for (const { input, count } of fields) {
    if (count) document.getElementById(count).textContent = input.value.length + " / " + input.maxLength;
  }
}

function validate({ input, error, count, message }) {
  const valid = count ? Boolean(input.value.trim()) && input.value.length <= input.maxLength : input.checked;
  input.setAttribute("aria-invalid", String(!valid));
  document.getElementById(error).textContent = valid ? "" : message;
  return valid;
}

form.addEventListener("input", event => {
  updateCounters();
  const field = fields.find(item => item.input === event.target);
  if (field?.input.getAttribute("aria-invalid") === "true") validate(field);
});
window.addEventListener("pageshow", updateCounters);
document.querySelector("#closeModalBtn").addEventListener("click", () => modal.close());
document.querySelector("#reportExercise").addEventListener("click", () => { recordActivity("reported"); setStatus("Report recorded for this awareness exercise.", "is-success"); });
document.querySelector("#lessonLink").addEventListener("click", () => recordActivity("clicked"));
if (campaign) document.querySelector("#lessonLink").href = "lesson.html?campaign=" + encodeURIComponent(campaign);
submit.addEventListener("click", () => recordActivity("clicked"), { once: true });
modal.addEventListener("close", () => submit.focus());

function setStatus(message, type = "") {
  status.className = ["status", type].filter(Boolean).join(" ");
  status.textContent = message;
}

form.addEventListener("submit", async event => {
  event.preventDefault();
  if (submit.disabled) return;
  setStatus("");
  const invalid = fields.filter(field => !validate(field));
  if (invalid.length) {
    invalid[0].input.focus();
    return;
  }

  const payload = {
    ...(campaign ? { campaign_id: campaign } : {}),
    name: form.elements.name.value.trim(),
    organization: form.elements.organization.value.trim(),
    agreement: form.elements.agreement.checked,
    participant_key: participantKey
  };
  submit.disabled = true;
  submit.dataset.loading = "";
  setStatus("Saving your practice entry…");
  let saved = false;
  try {
    const { response, data } = await postJSON("confirm.php", payload);
    if (response.ok && data?.ok === true) {
      form.reset();
      if (data.red_flags?.length && Array.isArray(data.red_flags)) {
        modal.querySelector("ul").replaceChildren(...data.red_flags.map(flag => {
          const item = document.createElement("li");
          item.textContent = flag;
          return item;
        }));
      }
      updateCounters();
      setStatus("Practice entry saved.", "is-success");
      notice.textContent = typeof data.notice === "string" && data.notice.trim()
        ? data.notice : "This session was part of the PhishDefense awareness exercise.";
      timestamp.textContent = data.submitted_date && data.submitted_time
        ? "Recorded " + data.submitted_date + " at " + data.submitted_time + " (Manila time)." : "";
      saved = true;
    } else {
      setStatus(response.status === 404 ? "This exercise is no longer active." : response.status === 422 ? "Check your entries and agreement, then try again."
        : "The practice entry could not be saved. Please try again.", "is-error");
    }
  } catch {
    setStatus("Could not reach the practice service. Please try again.", "is-error");
  } finally {
    submit.disabled = false;
    delete submit.dataset.loading;
  }
  if (saved) {
    submit.focus();
    modal.showModal();
  }
});


if (campaign !== null) {
  submit.disabled = true;
  submit.dataset.loading = "";
  setStatus("Loading exercise…");
  try {
    const { response, data } = await requestJSON("../api/campaign_public.php?id=" + encodeURIComponent(campaign));
    if (!response.ok || !data?.ok) throw new Error();
    document.querySelector("h1").textContent = data.title;
    const codes = data.organization.split(",").map(value => value.trim()).filter(code => approvedOrganizations.includes(code));
    form.elements.organization.replaceChildren(...codes.map(code => new Option(code, code)));
    updateCounters();
    setStatus("");
    recordActivity("opened_estimated");
    submit.disabled = false;
  } catch {
    setStatus("Exercise unavailable. Reload the page or ask your instructor for an active link.", "is-error");
  } finally {
    delete submit.dataset.loading;
  }
}





