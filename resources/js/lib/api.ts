import type { PaddleGlobal } from "../types/paddle";

type Method = "GET" | "POST" | "PUT";

interface RequestOptions {
  method?: Method;
  body?: unknown;
}

const csrfToken = (): string =>
  document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? "";

/**
 * Call one of BillKit's JSON endpoints.
 *
 * The portal page itself is an Inertia response, but these endpoints
 * answer with data the frontend needs in hand — a Paddle checkout
 * configuration, or the current sync status — rather than a new page.
 *
 * The response is not checked against TResponse: the caller names the
 * shape its endpoint is known to answer with.
 */
export async function request<TResponse = unknown>(
  url: string,
  { method = "GET", body }: RequestOptions = {}
): Promise<TResponse> {
  const response = await fetch(url, {
    method,
    credentials: "same-origin",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      "X-Requested-With": "XMLHttpRequest",
      "X-CSRF-TOKEN": csrfToken(),
    },
    body: body === undefined ? undefined : JSON.stringify(body),
  });

  const payload: unknown = await response.json().catch(() => ({}));

  if (!response.ok) {
    throw new Error(errorMessage(payload) || "Something went wrong.");
  }

  return payload as TResponse;
}

/** The message Laravel puts on a failed JSON response, if there is one. */
function errorMessage(payload: unknown): string | null {
  if (typeof payload === "object" && payload !== null && "message" in payload) {
    return typeof payload.message === "string" ? payload.message : null;
  }

  return null;
}

export const sleep = (ms: number): Promise<void> =>
  new Promise((resolve) => setTimeout(resolve, ms));

/**
 * Resolve once Paddle.js has finished loading.
 */
export async function waitForPaddle(timeout = 10000): Promise<PaddleGlobal> {
  const started = Date.now();

  while (!window.Paddle?.Checkout) {
    if (Date.now() - started > timeout) {
      throw new Error("Checkout is taking longer than expected to load.");
    }

    await sleep(100);
  }

  return window.Paddle;
}
