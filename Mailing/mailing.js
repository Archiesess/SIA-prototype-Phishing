import { requestJSON } from "../request.js";

const get = id => document.getElementById(id);
const menu = get("menu");
const sidebar = get("sidebar");
const closeMenu = get("closeMenu");
const mainArea = document.querySelector(".main-area");
const mobile = matchMedia("(max-width: 950px)");

function setMenu(open, returnFocus = false) {
  sidebar.classList.toggle("is-open", open);
  menu.setAttribute("aria-expanded", String(open));
  mainArea.inert = open;
  document.body.classList.toggle("drawer-open", open);
  if (open) closeMenu.focus();
  else if (returnFocus && mobile.matches) menu.focus();
}
menu.addEventListener("click", () => setMenu(true));
closeMenu.addEventListener("click", () => setMenu(false, true));
mobile.addEventListener("change", () => {
  if (menu.getAttribute("aria-expanded") === "true") {
    setMenu(false);
    document.querySelector(".nav-item.active").focus();
  }
});
document.addEventListener("keydown", event => {
  if (menu.getAttribute("aria-expanded") !== "true") return;
  if (event.key === "Escape") setMenu(false, true);
  if (event.key !== "Tab") return;
  const last = get("logout");
  if (event.shiftKey && document.activeElement === closeMenu) {
    event.preventDefault();
    last.focus();
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault();
    closeMenu.focus();
  }
});

const links = [...document.querySelectorAll(".nav-item")];
function showSection(moveFocus = false) {
  const link = links.find(item => item.hash === location.hash) ?? links[0];
  for (const item of links) {
    const active = item === link;
    item.classList.toggle("active", active);
    if (active) item.setAttribute("aria-current", "page");
    else item.removeAttribute("aria-current");
    get(item.hash.slice(1)).hidden = !active;
  }
  get("sectionTitle").textContent = link.textContent;
  setMenu(false);
  if (moveFocus) get("sectionTitle").focus();
}
window.addEventListener("hashchange", () => showSection(true));
links.forEach(link => link.addEventListener("click", () => {
  if (link.classList.contains("active")) showSection(true);
}));



const kinds = {
  campaigns: { title: "Title", organization: "Organization", scenario_type: "Scenario type", template_id: "Template", status: "Status" },
  templates: { name: "Template name", organization: "Organization", subject: "Subject", body_preview: "Training message", red_flags_json: "Warning signs (one per line)" },
  members: { full_name: "Full name", email: "Email", organization: "Organization", department: "Department" }
};
let records = { campaigns: [], templates: [], members: [] };
const editor = get("editor");
let editing;
let loading = false;
let pendingRefresh = false;
let toastTimer;

function element(tag, text = "", className = "") {
  const node = document.createElement(tag);
  node.textContent = text;
  node.className = className;
  return node;
}

function action(label, handler, primary = false) {
  const button = element("button", label, primary ? "button" : "button secondary");
  button.type = "button";
  button.onclick = handler;
  return button;
}

function notify(message, error = false) {
  clearTimeout(toastTimer);
  get("toast").className = error ? "status is-error" : "status is-success";
  get("toast").textContent = message;
  if (!error) toastTimer = setTimeout(() => get("toast").textContent = "", 4000);
}

function busy(button, value) {
  button.disabled = value;
  button.toggleAttribute("data-loading", value);
}

function checkSession(response) {
  if (response.status === 401) {
    document.querySelector(".dashboard-shell").hidden = true;
    location.replace("../login/login.html?reason=session_expired");
    throw new Error("Session expired.");
  }
}

async function api(path, method, data) {
  const { response, data: result } = await requestJSON("../api/" + path, method, data);
  checkSession(response);
  if (!response.ok || !result?.ok) {
    throw new Error(response.status < 500 && result?.message || "Request failed. Please try again.");
  }
  return result;
}

function options(select, choices, placeholder) {
  const previous = select.value;
  const items = choices.map(([value, label]) => new Option(label, value));
  if (placeholder) items.unshift(new Option(placeholder, ""));
  select.replaceChildren(...items);
  if (items.some(item => item.value === previous)) select.value = previous;
}

function selected(kind, id) {
  return records[kind].find(item => String(item.id) === get(id).value);
}

function preview(useLinked = false) {
  const campaign = selected("campaigns", "scenario");
  if (useLinked) get("template").value = campaign?.template_id ?? "";
  const template = selected("templates", "template");
  const member = selected("members", "participant");
  get("recipient").textContent = member ? "To · " + member.email : "General audience";
  get("subject").textContent = template?.subject || campaign?.title || "Select a campaign or template";
  get("body").textContent = template?.body_preview || "Practice identifying unexpected requests and checking links.";
  get("flags").replaceChildren(...(template?.red_flags_json || []).map(flag => element("li", flag)));
  const active = campaign?.status === "active";
  get("copy").disabled = !active;
  get("practice").hidden = !active;
  if (active) get("practice").href = campaign.url;
  get("linkStatus").textContent = active ? "The exercise uses the template saved with the campaign."
    : "Activate a campaign to share its exercise.";
}

async function copyLink(url) {
  try {
    await navigator.clipboard.writeText(url);
    notify("Exercise link copied.");
  } catch {
    window.prompt("Copy this exercise link", url);
  }
}

get("copy").onclick = () => copyLink(selected("campaigns", "scenario").url);
get("scenario").onchange = () => preview(true);
get("template").onchange = get("participant").onchange = () => preview();

function edit(kind, row = {}, remove = false) {
  editing = { kind, row, remove };
  const noun = kind.slice(0, -1);
  get("dialogTitle").textContent = (remove ? "Delete " : row.id ? "Edit " : "New ") + noun;
  get("problem").textContent = "";
  get("save").textContent = remove ? "Delete" : "Save";
  const fields = get("fields");
  fields.replaceChildren();
  if (remove) {
    const note = kind === "campaigns" ? " Submissions will become unassigned."
      : kind === "templates" ? " Linked campaigns will lose this template." : "";
    fields.append(element("p", "Delete “" + (row.title || row.name || row.full_name) + "”?" + note));
  } else {
    for (const [key, label] of Object.entries(kinds[kind])) {
      const wrapper = element("label", label, "field");
      const multiline = ["body_preview", "red_flags_json"].includes(key);
      const select = ["template_id", "status"].includes(key);
      const input = element(select ? "select" : multiline ? "textarea" : "input");
      input.name = key;
      input.required = !["department", "template_id", "red_flags_json"].includes(key);
      if (key === "template_id") options(input, records.templates.map(t => [t.id, t.name]), "No template");
      if (key === "status") options(input, ["draft", "active", "archived"].map(s => [s, s]));
      if (key === "email") input.type = "email";
      if (multiline) input.rows = 4;
      if (row[key] != null) input.value = Array.isArray(row[key]) ? row[key].join("\n") : row[key];
      wrapper.append(input);
      fields.append(wrapper);
    }
  }
  editor.showModal();
}

get("cancel").onclick = () => editor.close();
editor.oncancel = event => {
  if (get("save").disabled) event.preventDefault();
};
get("editForm").onsubmit = async event => {
  event.preventDefault();
  const { kind, row, remove } = editing;
  const data = Object.fromEntries(new FormData(event.target));
  if (row.id) data.id = row.id;
  if (kind === "templates" && !remove) {
    data.red_flags_json = data.red_flags_json.split("\n").map(line => line.trim()).filter(Boolean);
  }
  busy(get("save"), true);
  get("cancel").disabled = true;
  try {
    await api(kind + ".php", remove ? "DELETE" : row.id ? "PUT" : "POST", data);
    editor.close();
    notify(remove ? "Record deleted." : "Changes saved.");
    await refresh();
    get("sectionTitle").focus();
  } catch (error) {
    get("problem").textContent = error.message;
  } finally {
    busy(get("save"), false);
    get("cancel").disabled = false;
  }
};

function renderRecords(kind) {
  const list = get(kind + "List");
  let rows = records[kind];
  if (kind === "members") {
    const term = get("search").value.toLowerCase().trim();
    const org = get("memberOrg").value;
    rows = rows.filter(row => (!org || org === row.organization) &&
      [row.full_name, row.email, row.department].some(value => value.toLowerCase().includes(term)));
  }
  list.replaceChildren();
  if (!rows.length) list.append(element("p", records[kind].length ? "No matches. Try another filter." : "Add your first " + kind.slice(0,-1) + " to get started."));
  for (const row of rows) {
    const card = element("article", "", "panel");
    card.append(element("h2", row.title || row.name || row.full_name),
      element("p", [row.organization, row.scenario_type, row.status, row.email, row.department, row.subject].filter(Boolean).join(" · ")));
    const buttons = element("div", "", "actions");
    buttons.append(action("Edit", () => edit(kind, row)), action("Delete", () => edit(kind, row, true)));
    if (kind === "templates") {
      const details = element("details");
      details.append(element("summary", "Preview training message"), element("p", row.body_preview, "description"));
      const flags = element("ul");
      flags.append(...row.red_flags_json.map(flag => element("li", flag)));
      details.append(flags);
      card.append(details);
    }
    if (row.status === "active") buttons.append(action("Copy exercise link", () => copyLink(row.url)));
    card.append(buttons);
    list.append(card);
  }
}

for (const kind of Object.keys(kinds)) {
  const list = element("div", "", "record-list");
  list.id = kind + "List";
  get(kind).append(action("New " + kind.slice(0,-1), () => edit(kind), true), list);
}
get("search").oninput = get("memberOrg").onchange = () => renderRecords("members");

function renderOverview(data) {
  const stats = get("stats");
  stats.replaceChildren();
  for (const [key, label] of Object.entries({
    total_respondents: "Submissions", submissions_today: "Today", total_campaigns: "Campaigns",
    active_campaigns: "Active campaigns", total_members: "Members"
  })) {
    const card = element("article", "", "stat-card");
    card.append(element("div", label, "stat-label"), element("div", data.stats[key], "stat-value"));
    stats.append(card);
  }
  for (const [id, rows] of [["orgBars", data.organizations], ["campaignBars", data.campaigns]]) {
    const container = get(id);
    container.replaceChildren();
    if (!rows.length) container.append("No submissions yet.");
    for (const row of rows) {
      const bar = element("progress");
      bar.max = Number(data.stats.total_respondents) || 1;
      bar.value = row.total;
      const label = element("label", row.label + " · " + row.total);
      label.append(bar);
      container.append(label);
    }
  }
  options(get("filterOrg"), data.organizations.map(row => [row.label,row.label]), "All organizations");
}

function filters() {
  return new URLSearchParams(new FormData(get("filters")));
}

function renderResults(rows) {
  const results = get("results");
  results.replaceChildren();
  if (!rows.length) {
    results.append(element("p", "No submissions found. Check the filters or share an active exercise."));
    return;
  }
  const table = element("table");
  const header = table.createTHead().insertRow();
  for (const label of ["Practice name", "Organization", "Campaign", "Submitted · Manila"]) header.append(element("th", label));
  const body = table.createTBody();
  for (const row of rows) {
    const tr = body.insertRow();
    for (const text of [row.full_name, row.organization, row.campaign || "Unassigned", row.submitted_date + " " + row.submitted_time]) {
      tr.insertCell().textContent = text;
    }
  }
  results.append(table);
}

async function refresh() {
  if (loading) {
    pendingRefresh = true;
    return;
  }
  loading = true;
  busy(get("refresh"), true);
  try {
    const [overview, campaigns, templates, members] = await Promise.all(
      ["overview", "campaigns", "templates", "members"].map(name => api(name + ".php"))
    );
    records = { campaigns: campaigns.items, templates: templates.items, members: members.items };
    renderOverview(overview);
    const scenarios = records.campaigns.map(row => [row.id, row.title + " · " + row.status]);
    options(get("filterCampaign"), scenarios, "All campaigns");
    options(get("scenario"), scenarios);
    options(get("template"), records.templates.map(row => [row.id,row.name]), "General practice");
    options(get("participant"), records.members.map(row => [row.id,row.full_name]), "General audience");
    const orgs = [...new Set(records.members.map(row => row.organization))];
    options(get("memberOrg"), orgs.map(org => [org,org]), "All organizations");
    preview(true);
    Object.keys(kinds).forEach(renderRecords);
    const result = await api("respondents.php?" + filters());
    renderResults(result.items);
  } catch (error) {
    notify(error.message + " Use Refresh to retry.", true);
  } finally {
    loading = false;
    busy(get("refresh"), false);
    if (pendingRefresh) {
      pendingRefresh = false;
      await refresh();
    }
  }
}

get("refresh").onclick = refresh;
setInterval(() => {
  if (!document.hidden && get("guard").hidden && !get("overview").hidden && !editor.open && !loading) refresh();
}, 30000);
get("filters").onsubmit = event => {
  event.preventDefault();
  refresh();
};
get("export").onclick = async () => {
  busy(get("export"), true);
  try {
    const response = await fetch("../api/respondents.php?format=csv&" + filters(), { cache: "no-store" });
    checkSession(response);
    if (!response.ok || !response.headers.get("content-type")?.startsWith("text/csv")) throw new Error();
    const link = element("a");
    link.href = URL.createObjectURL(await response.blob());
    link.download = "exercise-results.csv";
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 10000);
  } catch {
    notify("Export failed. Please try again.", true);
  } finally {
    busy(get("export"), false);
  }
};
get("logout").onclick = async () => {
  busy(get("logout"), true);
  try {
    await api("logout.php", "POST", {});
    location.replace("../login/login.html");
  } catch {
    setMenu(false);
    notify("Sign out failed. Please try again.", true);
    busy(get("logout"), false);
  }
};

async function start() {
  try {
    const session = await api("session.php");
    get("account").textContent = session.user.email;
    get("guard").hidden = true;
    document.querySelector(".dashboard-shell").hidden = false;
    showSection();
    await refresh();
  } catch {
    get("guard").replaceChildren("Unable to verify your session. ", action("Retry", start));
  }
}
window.addEventListener("pageshow", event => {
  if (event.persisted) location.reload();
});
window.addEventListener("focus", () => {
  if (get("guard").hidden && !get("overview").hidden && !editor.open) refresh();
});
start();
