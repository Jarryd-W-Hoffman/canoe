import { router } from "@inertiajs/react";
import { useCallback, useEffect, useRef, useState } from "react";

import { request, sleep, waitForPaddle } from "./api";
import type { CompletedCheckout, PaddleCheckoutOptions } from "../types/paddle";
import type { CheckoutStatus, PortalRoutes } from "../types/portal";

const POLL_ATTEMPTS = 20;
const POLL_INTERVAL = 3000;

/**
 * The props worth refetching once a payment method has been captured.
 * Paddle confirms the rest of the subscription by webhook.
 */
const PAYMENT_METHOD_PROPS = ["paymentMethod", "state", "subscribed"];

/**
 * Events Paddle raises when a checkout goes wrong. Without these the
 * overlay closes and the page looks exactly as it did before, leaving a
 * declined card indistinguishable from a customer changing their mind.
 */
const FAILURE_EVENTS: readonly string[] = [
  "checkout.error",
  "checkout.failed",
  "checkout.payment.error",
];

/**
 * Paddle raises this when something is wrong with the data the checkout
 * was opened with, but opens the checkout anyway. It is for whoever set the
 * checkout up, not the customer, and it says nothing about whether they
 * went on to pay.
 */
const WARNING_EVENT = "checkout.warning";

/**
 * Paddle reports failures as a string on some events and an object on
 * others, so take whichever wording is there.
 */
function failureMessage(data: unknown): string {
  if (typeof data === "string" && data.trim() !== "") {
    return data;
  }

  const fields = isRecord(data) ? data : {};

  const detail =
    fields.message ?? fields.detail ?? fields.error ?? fields.reason ?? null;

  return typeof detail === "string" && detail.trim() !== ""
    ? detail
    : "Your payment could not be completed. Please try again.";
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null;
}

/**
 * Open the checkout in the appearance the portal is showing, so a customer
 * in dark mode is not handed a white overlay. The server knows nothing of
 * the customer's system, so this is the client's to add, and a theme the
 * server did set is left alone.
 */
function withTheme(checkout: PaddleCheckoutOptions): PaddleCheckoutOptions {
  const settings = isRecord(checkout.settings) ? checkout.settings : {};

  if (settings.theme !== undefined) {
    return checkout;
  }

  const dark = window.matchMedia?.("(prefers-color-scheme: dark)").matches ?? false;

  return { ...checkout, settings: { ...settings, theme: dark ? "dark" : "light" } };
}

interface UsePaddleCheckoutOptions {
  routes: Pick<PortalRoutes, "status" | "pendingCheckout">;
  initiallyPending: boolean;
  onError: (error: unknown) => void;
}

interface OpenOptions {
  isPaymentMethodUpdate?: boolean;
}

/**
 * Drives the Paddle overlay checkout and whatever has to happen after it.
 *
 * Paddle reports two events worth listening to. "checkout.completed"
 * carries the payload and says the customer paid; "checkout.closed" is
 * empty and only says the overlay went away. Waiting for the second
 * before reacting means the portal updates as the overlay disappears
 * rather than behind it.
 *
 * A completed subscription checkout does not mean the subscription
 * exists yet — Paddle confirms that by webhook — so the portal records
 * the checkout and polls until the backend has seen it. A payment method
 * update creates no subscription, so it only needs its own section back.
 *
 * The endpoints come from the server, scoped to the billable the portal is
 * showing, so a team's checkout is recorded against the team.
 */
export function usePaddleCheckout({
  routes,
  initiallyPending,
  onError,
}: UsePaddleCheckoutOptions): {
  pending: boolean;
  open: (checkout: PaddleCheckoutOptions, options?: OpenOptions) => Promise<void>;
} {
  const [pending, setPending] = useState(initiallyPending);

  const updatingPaymentMethod = useRef(false);
  const completed = useRef<CompletedCheckout | null>(null);
  const polling = useRef(false);

  const poll = useCallback(async () => {
    if (polling.current) {
      return;
    }

    polling.current = true;
    setPending(true);

    try {
      for (let attempt = 0; attempt < POLL_ATTEMPTS; attempt++) {
        await sleep(POLL_INTERVAL);

        try {
          const status = await request<CheckoutStatus>(routes.status);

          if (!status.pending && status.subscribed) {
            return;
          }
        } catch {
          // Keep polling; the checkout may not have synced yet.
        }
      }
    } finally {
      polling.current = false;

      // The banner is local state, and reloading props does not remount the
      // portal, so the wait has to be called off here or it would outlive
      // the thing it was waiting for.
      setPending(false);

      router.reload();
    }
    // routes.status is read on every attempt, so it is a real dependency;
    // dropping it would poll a stale url.
    // oxlint-disable-next-line react/memo-dependencies
  }, [routes.status]);

  const open = useCallback(
    async (
      checkout: PaddleCheckoutOptions,
      { isPaymentMethodUpdate = false }: OpenOptions = {}
    ) => {
      updatingPaymentMethod.current = isPaymentMethodUpdate;
      completed.current = null;

      const paddle = await waitForPaddle();

      paddle.Checkout.open(withTheme(checkout));
    },
    []
  );

  useEffect(() => {
    if (initiallyPending) {
      void poll();
    }
  }, [initiallyPending, poll]);

  useEffect(() => {
    const onPaddleEvent = async (event: WindowEventMap["paddle-event"]) => {
      const { name, data } = event.detail ?? {};

      if (name === WARNING_EVENT) {
        console.warn("Paddle checkout warning:", data);

        return;
      }

      if (name !== undefined && FAILURE_EVENTS.includes(name)) {
        // A failed attempt is not a completed one, whatever follows.
        completed.current = null;

        onError(new Error(failureMessage(data)));

        return;
      }

      if (name === "checkout.completed") {
        completed.current = isRecord(data) ? data : {};

        return;
      }

      if (name !== "checkout.closed") {
        return;
      }

      const payload = completed.current;

      completed.current = null;

      // Closed without completing: the customer changed their mind.
      if (!payload) {
        updatingPaymentMethod.current = false;

        return;
      }

      if (updatingPaymentMethod.current) {
        updatingPaymentMethod.current = false;

        router.reload({ only: PAYMENT_METHOD_PROPS });

        return;
      }

      const checkoutId = payload.id ?? payload.transaction_id;

      if (!checkoutId) {
        router.reload();

        return;
      }

      setPending(true);

      try {
        await request(routes.pendingCheckout, {
          method: "POST",
          body: { checkout_id: String(checkoutId) },
        });

        void poll();
      } catch (error) {
        onError(error);
      }
    };

    window.addEventListener("paddle-event", onPaddleEvent);

    return () => window.removeEventListener("paddle-event", onPaddleEvent);
  }, [routes.pendingCheckout, poll, onError]);

  return { pending, open };
}
