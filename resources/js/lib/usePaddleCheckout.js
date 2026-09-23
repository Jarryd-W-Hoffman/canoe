import { router } from "@inertiajs/react";
import { useCallback, useEffect, useRef, useState } from "react";

import { request, sleep, waitForPaddle } from "./api";

const POLL_ATTEMPTS = 20;
const POLL_INTERVAL = 3000;

/**
 * Drives the Paddle overlay checkout and the sync that follows it.
 *
 * A completed checkout does not mean the subscription exists yet: Paddle
 * confirms it by webhook. The portal records the checkout id, then polls
 * until the subscription lands, so the page never claims a plan the
 * backend has not seen.
 */
export function usePaddleCheckout({ portalPath, initiallyPending, onError }) {
  const [pending, setPending] = useState(initiallyPending);

  // A payment-method update never creates a subscription, so there is
  // nothing to sync afterwards — only a reload once Paddle has saved it.
  const updatingPaymentMethod = useRef(false);

  const polling = useRef(false);

  const poll = useCallback(async () => {
    if (polling.current) {
      return;
    }

    polling.current = true;
    setPending(true);

    for (let attempt = 0; attempt < POLL_ATTEMPTS; attempt++) {
      await sleep(POLL_INTERVAL);

      try {
        const status = await request(`/${portalPath}/status`);

        if (!status.pending && status.subscribed) {
          polling.current = false;
          router.reload();
          return;
        }
      } catch {
        // Keep polling; the checkout may not have synced yet.
      }
    }

    polling.current = false;
    router.reload();
  }, [portalPath]);

  const open = useCallback(
    async (checkout, { isPaymentMethodUpdate = false } = {}) => {
      updatingPaymentMethod.current = isPaymentMethodUpdate;

      const paddle = await waitForPaddle();

      paddle.Checkout.open(checkout);
    },
    []
  );

  useEffect(() => {
    if (initiallyPending) {
      poll();
    }
  }, [initiallyPending, poll]);

  useEffect(() => {
    const handler = async (event) => {
      const { event: name, data } = event.detail ?? {};

      if (name !== "checkout.closed" || !data) {
        return;
      }

      if (updatingPaymentMethod.current) {
        updatingPaymentMethod.current = false;

        if (data.completed) {
          router.reload();
        }

        return;
      }

      if (!data.completed) {
        return;
      }

      const checkoutId = data.checkout?.id;

      if (!checkoutId) {
        return;
      }

      setPending(true);

      try {
        await request(`/${portalPath}/pending-checkout`, {
          method: "POST",
          body: { checkout_id: checkoutId },
        });

        poll();
      } catch (error) {
        onError(error);
      }
    };

    window.addEventListener("paddle-event", handler);

    return () => window.removeEventListener("paddle-event", handler);
  }, [portalPath, poll, onError]);

  return { pending, open };
}
