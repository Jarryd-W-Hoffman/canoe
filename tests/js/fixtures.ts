import { execFileSync } from "node:child_process";
import { vi } from "vitest";
import type { Mock } from "vitest";

import type { Lines } from "../../resources/js/lib/i18n";
import type {
  InvoiceRow,
  Paginator,
  Plan,
  PortalRoutes,
  Seat,
  UpcomingInvoiceRow,
} from "../../resources/js/types/portal";

/**
 * What the portal says in English: lang/en/portal.php, read from the file
 * itself so there is one copy of the English.
 */
export const english: Lines = JSON.parse(
  execFileSync("php", ["-r", "echo json_encode(require 'lang/en/portal.php');"], {
    encoding: "utf8",
  })
);

/**
 * Props shaped the way the server sends them, for tests to override only
 * what they are about.
 */

export const plan = (overrides: Partial<Plan> = {}): Plan => ({
  name: "Pro",
  interval: "monthly",
  shortDescription: null,
  features: [],
  unavailableFeatures: [],
  incentive: null,
  trial: null,
  options: [],
  price: "$29.00",
  rawTotal: null,
  currency: null,
  ...overrides,
});

export const seat = (overrides: Partial<Seat> = {}): Seat => ({
  enabled: false,
  count: 1,
  label: "seat",
  plural: "seats",
  max: 100,
  ...overrides,
});

export const routes = (overrides: Partial<PortalRoutes> = {}): PortalRoutes => ({
  status: "/billing/user/1/status",
  subscribe: "/billing/user/1/subscription",
  changePlan: "/billing/user/1/subscription",
  cancel: "/billing/user/1/subscription/cancel",
  pause: "/billing/user/1/subscription/pause",
  resume: "/billing/user/1/subscription/resume",
  paymentMethod: "/billing/user/1/subscription/payment-method",
  pendingCheckout: "/billing/user/1/pending-checkout",
  ...overrides,
});

export const paginator = <T = InvoiceRow | UpcomingInvoiceRow>(
  overrides: Partial<Paginator<T>> = {}
): Paginator<T> => ({
  data: [],
  current_page: 1,
  last_page: 1,
  total: 0,
  from: null,
  to: null,
  path: "http://localhost/billing",
  ...overrides,
});

/**
 * Answer every fetch with the given JSON body, and hand back the mock so a
 * test can see what was asked for. Vitest puts the real fetch back after
 * each test (unstubGlobals in vitest.config.ts).
 */
export function stubFetch(body: unknown = { status: "ok" }): Mock<typeof fetch> {
  const fetchMock = vi.fn<typeof fetch>(() =>
    Promise.resolve({ ok: true, json: () => Promise.resolve(body) } as Response)
  );

  vi.stubGlobal("fetch", fetchMock);

  return fetchMock;
}

/** The JSON body a stubbed fetch was sent to the given url. */
export function sentTo(fetchMock: Mock<typeof fetch>, url: string): Record<string, unknown> {
  const call = fetchMock.mock.calls.find(([input]) => input === url);

  if (!call) {
    throw new Error(`Nothing was sent to [${url}].`);
  }

  const body = call[1]?.body;

  if (typeof body !== "string") {
    throw new Error(`What was sent to [${url}] is not a JSON string.`);
  }

  return JSON.parse(body) as Record<string, unknown>;
}
