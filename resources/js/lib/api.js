const csrfToken = () =>
  document.querySelector('meta[name="csrf-token"]')?.content ?? "";

/**
 * Call one of Payable's JSON endpoints.
 *
 * The portal page itself is an Inertia response, but these endpoints
 * answer with data the frontend needs in hand — a Paddle checkout
 * configuration, or the current sync status — rather than a new page.
 */
export async function request(url, { method = "GET", body } = {}) {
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

  const payload = await response.json().catch(() => ({}));

  if (!response.ok) {
    throw new Error(payload.message || "Something went wrong.");
  }

  return payload;
}

export const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/**
 * Resolve once Paddle.js has finished loading.
 */
export async function waitForPaddle(timeout = 10000) {
  const started = Date.now();

  while (!window.Paddle?.Checkout) {
    if (Date.now() - started > timeout) {
      throw new Error("Checkout is taking longer than expected to load.");
    }

    await sleep(100);
  }

  return window.Paddle;
}
