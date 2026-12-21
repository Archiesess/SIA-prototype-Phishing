export async function requestJSON(url, method = "GET", payload) {
  const response = await fetch(url, {
    method, credentials: "same-origin", cache: "no-store",
    headers: { "Content-Type": "application/json", Accept: "application/json", "X-Training": "1" },
    body: JSON.stringify(payload)
  });
  const raw = await response.text();
  let data;
  try {
    data = JSON.parse(raw);
  } catch {
    data = null;
  }
  return { response, data };
}

export function postJSON(url, payload) {
  return requestJSON(url, "POST", payload);
}
