import { postJSON } from "../request.js";
const params = new URLSearchParams(location.search);
const campaign = params.get("campaign");
const key = (() => {
  let value = localStorage.getItem("phishdefense-participant-key");
  if (!value) { value = crypto.randomUUID(); localStorage.setItem("phishdefense-participant-key", value); }
  return value;
})();
const status = document.querySelector("#lessonStatus");
async function record(type, message) {
  if (!campaign) { status.textContent = "This lesson is not linked to a campaign."; return; }
  try {
    const { response, data } = await postJSON("../api/activity.php", { campaign_id: Number(campaign), participant_key: key, event_type: type });
    status.textContent = response.ok && data?.ok ? message : "Could not record this activity. Please contact your instructor.";
  } catch { status.textContent = "Could not reach the activity service."; }
}
document.querySelector("#completeLesson").addEventListener("click", () => record("lesson_completed", "Lesson completion recorded. Thank you."));
document.querySelector("#reportExercise").addEventListener("click", () => record("reported", "Report recorded for this awareness exercise."));
