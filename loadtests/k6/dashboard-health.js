import http from "k6/http";
import { check, sleep } from "k6";

export const options = {
  scenarios: {
    dashboard_board: {
      executor: "ramping-vus",
      startVUs: 0,
      stages: [
        { duration: "10s", target: 25 },
        { duration: "20s", target: 50 },
        { duration: "10s", target: 0 },
      ],
      gracefulRampDown: "5s",
    },
  },
  thresholds: {
    http_req_duration: ["p(95)<500"],
    http_req_failed: ["rate<0.01"],
    checks: ["rate>0.99"],
  },
};

const API_BASE = __ENV.API_BASE || "http://127.0.0.1:8000/api/v1";
const APP_BASE = __ENV.APP_BASE || "http://127.0.0.1:8000";
const EMAIL = __ENV.E2E_EMAIL || "demo@werkstatt.local";
const PASSWORD = __ENV.E2E_PASSWORD || "Password123!";

export function setup() {
  const jar = http.cookieJar();

  const csrf = http.get(`${APP_BASE}/sanctum/csrf-cookie`, { jar });
  check(csrf, { "csrf cookie": (response) => response.status === 204 || response.status === 200 });

  const login = http.post(
    `${API_BASE}/auth/login`,
    JSON.stringify({ email: EMAIL, password: PASSWORD }),
    {
      jar,
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
    },
  );

  check(login, { "login ok": (response) => response.status === 200 });

  const cookies = jar.cookiesForURL(APP_BASE);
  const cookieHeader = Object.entries(cookies)
    .flatMap(([name, values]) => values.map((value) => `${name}=${value.value}`))
    .join("; ");

  return { cookieHeader };
}

export default function dashboardBoardLoad(data) {
  const headers = {
    Accept: "application/json",
    Cookie: data.cookieHeader,
  };

  const dashboard = http.get(`${API_BASE}/dashboard`, { headers });
  check(dashboard, {
    "dashboard 200": (response) => response.status === 200,
    "dashboard has data": (response) => {
      try {
        return JSON.parse(response.body).data !== undefined;
      } catch {
        return false;
      }
    },
  });

  const board = http.get(`${API_BASE}/work-orders?limit=20`, { headers });
  check(board, {
    "work-order board 200": (response) => response.status === 200,
  });

  sleep(0.2);
}
