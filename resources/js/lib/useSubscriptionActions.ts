import { router } from "@inertiajs/react";
import { useState } from "react";

import { request } from "./api";
import type { PaddleCheckoutOptions } from "../types/paddle";
import type {
  BillingInterval,
  CancellationTiming,
  Plan,
  PortalRoutes,
} from "../types/portal";

/** What the subscribe and payment method endpoints answer with. */
interface CheckoutResponse {
  checkout?: PaddleCheckoutOptions;
}

interface SubscriptionActionsOptions {
  routes: PortalRoutes;
  /** Open Paddle's checkout, as usePaddleCheckout() does. */
  open: (
    checkout: PaddleCheckoutOptions,
    options?: { isPaymentMethodUpdate?: boolean }
  ) => Promise<void>;
  onError: (thrown: unknown) => void;
  /** Called as each action starts, to clear the last one's error. */
  onStart: () => void;
  /** Called once a confirmed change has gone through. */
  closeDialog: () => void;
}

/**
 * The changes a customer can make from the portal, each a call to one of
 * the endpoints the server handed the page.
 *
 * Only one runs at a time as far as the page is concerned: `busy` names the
 * one in flight, so its button can show it, and any failure is handed to
 * onError rather than thrown, for the page to show as a toast.
 */
export function useSubscriptionActions({
  routes,
  open,
  onError,
  onStart,
  closeDialog,
}: SubscriptionActionsOptions) {
  const [busy, setBusy] = useState<string | null>(null);

  /** Run a mutation, surfacing any failure through onError. */
  const perform = async (key: string, callback: () => Promise<void>) => {
    onStart();
    setBusy(key);

    try {
      await callback();
    } catch (thrown) {
      onError(thrown);
    } finally {
      setBusy(null);
    }
  };

  const subscribe = (plan: Plan, interval: BillingInterval, seats: number) =>
    perform(`plan:${plan.name}`, async () => {
      const { checkout } = await request<CheckoutResponse>(routes.subscribe, {
        method: "POST",
        body: { plan: plan.name, interval, seats },
      });

      if (checkout) {
        await open(checkout);
      }
    });

  const changePlan = (
    plan: Plan,
    interval: BillingInterval,
    seats: number | null = null
  ) =>
    perform(`plan:${plan.name}`, async () => {
      await request(routes.changePlan, {
        method: "PUT",
        body: { plan: plan.name, interval, seats },
      });

      router.reload();
    });

  const changeSeats = (plan: Plan, interval: BillingInterval, seats: number) =>
    perform("seats", async () => {
      await request(routes.changePlan, {
        method: "PUT",
        body: { plan: plan.name, interval, seats },
      });

      router.reload();
    });

  const cancel = (timing: CancellationTiming | undefined) =>
    perform("cancel", async () => {
      await request(routes.cancel, {
        method: "PUT",
        body: { timing },
      });

      closeDialog();
      router.reload();
    });

  const pause = () =>
    perform("pause", async () => {
      await request(routes.pause, { method: "PUT" });

      closeDialog();
      router.reload();
    });

  const resume = () =>
    perform("resume", async () => {
      await request(routes.resume, { method: "PUT" });

      closeDialog();
      router.reload();
    });

  const updatePaymentMethod = () =>
    perform("payment-method", async () => {
      const { checkout } = await request<Required<CheckoutResponse>>(
        routes.paymentMethod,
        { method: "PUT" }
      );

      await open(checkout, { isPaymentMethodUpdate: true });
    });

  return {
    busy,
    subscribe,
    changePlan,
    changeSeats,
    cancel,
    pause,
    resume,
    updatePaymentMethod,
  };
}
