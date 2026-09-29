import { usePage } from "@inertiajs/react";
import { useCallback, useMemo, useState } from "react";

import SeatManager from "../Components/SeatManager";
import Toast from "../Components/Toast";
import { usePaddleCheckout } from "../lib/usePaddleCheckout";
import { useRetainedValue } from "../lib/useMountTransition";
import { useSubscriptionActions } from "../lib/useSubscriptionActions";
import type {
  BillingInterval,
  CancellationTiming,
  Plan,
  PortalProps,
} from "../types/portal";
import ConfirmingPaymentBanner from "./Portal/ConfirmingPaymentBanner";
import CurrentPlanPanel from "./Portal/CurrentPlanPanel";
import InvoicesSection from "./Portal/InvoicesSection";
import PaymentMethodSection from "./Portal/PaymentMethodSection";
import PlanPicker from "./Portal/PlanPicker";
import PortalFooter from "./Portal/PortalFooter";
import PortalHeader from "./Portal/PortalHeader";
import SubscriptionControls from "./Portal/SubscriptionControls";
import SubscriptionDialogs from "./Portal/SubscriptionDialogs";
import type { Confirmation } from "./Portal/SubscriptionDialogs";

/**
 * The billing portal.
 *
 * The page owns what the customer is doing — the interval they are looking
 * at, the seats they are choosing, the question a dialog is asking — and
 * the sections under ./Portal render it.
 */
export default function Portal(props: PortalProps) {
  const {
    state,
    subscribed,
    currentPlan,
    currentInterval,
    defaultInterval,
    plans,
    trial,
    customer,
    seat,
    invoices,
    cancellation,
    pausing,
    proration,
    paymentMethod,
    nextPayment,
    lastPayment,
    accountCredit,
    pendingCheckoutId,
    routes,
    dashboardUrl,
    termsUrl,
    privacyUrl,
  } = props;

  const { flash } = usePage().props;

  const [interval, setInterval] = useState(defaultInterval);
  const [error, setError] = useState<string | null>(flash?.error ?? null);
  const [confirming, setConfirming] = useState<Confirmation | null>(null);

  // The seats a new subscriber chooses before checking out. A subscriber
  // changes theirs with the seat manager instead.
  const [newSeats, setNewSeats] = useState(1);

  const allPlans = Object.values(plans).flat();

  // Seats are chosen for the plans billed per seat, which may be all of
  // them, some of them, or none.
  const perSeat = (plan: Plan) => plan.perSeat ?? seat.enabled;

  const choosesSeats = allPlans.some(perSeat) && !currentPlan;

  const seatsShown = choosesSeats ? newSeats : seat.count;

  // The dialog is closed by taking its subject away, but it is still on
  // screen while it fades, so it keeps rendering what it last asked about.
  const dialog = useRetainedValue(confirming);

  const onError = useCallback(
    (thrown: unknown) =>
      setError(thrown instanceof Error ? thrown.message : "Something went wrong."),
    []
  );

  const { pending, open } = usePaddleCheckout({
    routes,
    initiallyPending: Boolean(pendingCheckoutId),
    onError,
  });

  const actions = useSubscriptionActions({
    routes,
    open,
    onError,
    onStart: () => setError(null),
    closeDialog: () => setConfirming(null),
  });

  const availableIntervals = useMemo(
    () =>
      (Object.keys(plans) as BillingInterval[]).filter(
        (key) => plans[key].length > 0
      ),
    [plans]
  );

  const pastDue = state === "past_due";

  // A paused subscription still belongs to the customer, but nothing can be
  // changed on it until it is running again.
  const paused = state === "paused";

  const cancellationTimings: CancellationTiming[] = cancellation?.timings ?? [
    "end_of_period",
  ];

  const isCurrent = (plan: Plan) =>
    currentPlan !== null &&
    currentPlan.name === plan.name &&
    currentInterval === plan.interval;

  // Calling off a scheduled cancellation or pause costs nothing, but a paused
  // subscription resumes into a new billing period that is charged at once,
  // so that is confirmed first.
  const requestResume = () =>
    paused ? setConfirming({ kind: "resume" }) : void actions.resume();

  const selectPlan = (plan: Plan) => {
    if (paused || pending) {
      return;
    }

    if (pastDue) {
      void actions.updatePaymentMethod();

      return;
    }

    if (isCurrent(plan)) {
      return;
    }

    if (subscribed) {
      setConfirming({ kind: "change", plan });
    } else {
      void actions.subscribe(plan, interval, perSeat(plan) ? seatsShown : 1);
    }
  };

  const busyPlan = actions.busy?.startsWith("plan:") ? actions.busy.slice("plan:".length) : null;

  return (
    <div className="min-h-screen">
      <Toast message={error} onDismiss={() => setError(null)} />

      {pending && <ConfirmingPaymentBanner />}

      <PortalHeader dashboardUrl={dashboardUrl} />

      <main className="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <h1 className="text-2xl font-bold tracking-tight text-gray-900 dark:text-gray-100">
          Billing
        </h1>
        <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
          Manage your subscription and payment information.
        </p>

        <CurrentPlanPanel
          state={state}
          currentPlan={currentPlan}
          currentInterval={currentInterval}
          nextPayment={nextPayment}
          lastPayment={lastPayment}
          accountCredit={accountCredit}
          seat={seat}
          trial={trial}
          customer={customer}
          actions={
            <SubscriptionControls
              state={state}
              currentPlan={currentPlan}
              pausing={pausing}
              resuming={actions.busy === "resume"}
              onPause={() => setConfirming({ kind: "pause" })}
              onCancel={() => setConfirming({ kind: "cancel" })}
              onResume={requestResume}
            />
          }
        />

        <PlanPicker
          plans={plans[interval] ?? []}
          interval={interval}
          availableIntervals={availableIntervals}
          onIntervalChange={setInterval}
          proration={proration}
          state={state}
          subscribed={subscribed}
          seat={seat}
          seats={seatsShown}
          choosesSeats={choosesSeats}
          everyPlanPerSeat={allPlans.every(perSeat)}
          onSeatsChange={setNewSeats}
          confirming={pending}
          isCurrent={isCurrent}
          busyPlan={busyPlan}
          onSelect={selectPlan}
        />

        {seat.enabled && currentPlan && (
          <SeatManager
            seat={seat}
            busy={actions.busy === "seats"}
            onUpdate={(seats) =>
              void actions.changeSeats(currentPlan, currentInterval ?? interval, seats)
            }
          />
        )}

        {(currentPlan || pastDue) && (
          <PaymentMethodSection
            paymentMethod={paymentMethod}
            busy={actions.busy === "payment-method"}
            onUpdate={() => void actions.updatePaymentMethod()}
          />
        )}

        <InvoicesSection invoices={invoices} />

        <PortalFooter termsUrl={termsUrl} privacyUrl={privacyUrl} />
      </main>

      <SubscriptionDialogs
        confirming={confirming}
        shown={dialog}
        state={state}
        trial={trial}
        pausing={pausing}
        proration={proration}
        interval={interval}
        cancellationTimings={cancellationTimings}
        busy={actions.busy}
        onCancel={(timing) => void actions.cancel(timing)}
        onPause={() => void actions.pause()}
        onResume={() => void actions.resume()}
        onChangePlan={(plan) => {
          setConfirming(null);
          void actions.changePlan(plan, interval, perSeat(plan) ? seat.count : null);
        }}
        onClose={() => setConfirming(null)}
      />
    </div>
  );
}
