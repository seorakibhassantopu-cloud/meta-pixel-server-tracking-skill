// Site Meta Conversions API forwarder (Cloudflare Worker)
// Replace ALLOWED_ORIGIN with your site URL before deploying.
// Secrets (Worker Settings > Variables and Secrets):
//   META_PIXEL_ID       = __PIXEL_ID__
//   META_ACCESS_TOKEN   = <CAPI access token from Events Manager>
//   WEBHOOK_SECRET      = <secret shared with the WordPress snippet>
//   TEST_EVENT_CODE     = <optional, only while testing in Test Events>

const GRAPH_VERSION = "v21.0";
const ALLOWED_ORIGIN = "https://site.com";

async function sha256(value) {
  const data = new TextEncoder().encode(value);
  const hash = await crypto.subtle.digest("SHA-256", data);
  return [...new Uint8Array(hash)].map(b => b.toString(16).padStart(2, "0")).join("");
}

function normalizePhone(phone) {
  let digits = String(phone || "").replace(/\D/g, "");
  if (digits.startsWith("01")) digits = "88" + digits;
  return digits;
}

async function buildUserData(input, request) {
  const user = {};
  const hashFields = {
    em: input.em ? String(input.em).trim().toLowerCase() : "",
    ph: normalizePhone(input.ph),
    fn: input.fn ? String(input.fn).trim().toLowerCase() : "",
    ln: input.ln ? String(input.ln).trim().toLowerCase() : "",
    ct: input.ct ? String(input.ct).trim().toLowerCase().replace(/\s+/g, "") : "",
    st: input.st ? String(input.st).trim().toLowerCase().replace(/\s+/g, "") : "",
    zp: input.zp ? String(input.zp).trim().toLowerCase() : "",
    country: (input.country || "bd").trim().toLowerCase(),
    external_id: input.external_id ? String(input.external_id).trim().toLowerCase() : ""
  };
  for (const [key, value] of Object.entries(hashFields)) {
    if (value) user[key] = [await sha256(value)];
  }
  if (input.fbp) user.fbp = input.fbp;
  if (input.fbc) user.fbc = input.fbc;
  user.client_ip_address = input.client_ip_address || request.headers.get("CF-Connecting-IP") || "";
  user.client_user_agent = input.client_user_agent || request.headers.get("User-Agent") || "";
  return user;
}

export default {
  async fetch(request, env) {
    const cors = {
      "Access-Control-Allow-Origin": ALLOWED_ORIGIN,
      "Access-Control-Allow-Methods": "POST, OPTIONS",
      "Access-Control-Allow-Headers": "Content-Type"
    };
    if (request.method === "OPTIONS") return new Response(null, { headers: cors });
    if (request.method !== "POST") return new Response("Method not allowed", { status: 405, headers: cors });

    let body;
    try { body = await request.json(); }
    catch { return new Response(JSON.stringify({ error: "invalid json" }), { status: 400, headers: { ...cors, "Content-Type": "application/json" } }); }

    const isOrder = new URL(request.url).pathname === "/order-completed";
    if (isOrder && (!env.WEBHOOK_SECRET || request.headers.get("X-Site-Secret") !== env.WEBHOOK_SECRET)) {
      return new Response(JSON.stringify({ error: "unauthorized" }), { status: 401, headers: { ...cors, "Content-Type": "application/json" } });
    }
    const event = {
      event_name: isOrder ? "Purchase" : body.event_name,
      event_time: Math.floor(Date.now() / 1000),
      event_id: body.event_id,
      event_source_url: body.event_source_url || ALLOWED_ORIGIN,
      action_source: "website",
      user_data: await buildUserData(body.user_data || {}, request),
      custom_data: body.custom_data || {}
    };

    const payload = { data: [event] };
    if (env.TEST_EVENT_CODE) payload.test_event_code = env.TEST_EVENT_CODE;

    const url = `https://graph.facebook.com/${GRAPH_VERSION}/${env.META_PIXEL_ID}/events?access_token=${env.META_ACCESS_TOKEN}`;
    const res = await fetch(url, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload)
    });
    const result = await res.text();
    return new Response(result, { status: res.status, headers: { ...cors, "Content-Type": "application/json" } });
  }
};
