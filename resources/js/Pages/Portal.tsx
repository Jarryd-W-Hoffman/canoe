import { Deferred, router, usePage } from "@inertiajs/react";
import { useCallback, useMemo, useState } from "react";

import Banner from "../Components/Banner";
import Button from "../Components/Button";
import ConfirmDialog from "../Components/ConfirmDialog";
import { ArrowLeftIcon } from "../Components/Icons";
import IntervalToggle from "../Components/IntervalToggle";
import InvoiceTable from "../Components/InvoiceTable";
import PlanCard from "../Components/PlanCard";
import SeatManager from "../Components/SeatManager";
import SeatStepper from "../Components/SeatStepper";
import Skeleton from "../Components/Skeleton";
import Toast from "../Components/Toast";
import { request } from "../lib/api";
import {
  accountCreditAmount,
  accountCreditNote,
  cancellationChoiceMessage,
  cancellationMessage,
  creditNote,
  pauseMessage,
  prorationNotice,
  resumeFromPauseMessage,
  prorationSummary,
} from "../lib/billingCopy";
import { formatDate, plural } from "../lib/format";
import { usePaddleCheckout } from "../lib/usePaddleCheckout";
import { useRetainedValue } from "../lib/useMountTransition";
import type { PaddleCheckoutOptions } from "../types/paddle";
import type {
  BillingInterval,
  CancellationTiming,
  Plan,
  PortalProps,
} from "../types/portal";

/** What the open confirmation dialog is asking the customer about. */
type Confirmation =
  | { kind: "cancel" }
  | { kind: "pause" }
  | { kind: "resume" }
  | { kind: "change"; plan: Plan };

/** What the subscribe and payment method endpoints answer with. */
interface CheckoutResponse {
  checkout?: PaddleCheckoutOptions;
}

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

  const { brand, appName, flash } = usePage().props;

  // The server has already fallen back to the name where there is no logo.
  const showLogo = Boolean(brand?.logo) && brand?.display !== "name";
  const showName = !showLogo || brand?.display !== "logo";

  const [interval, setInterval] = useState(defaultInterval);
  const [error, setError] = useState<string | null>(flash?.error ?? null);
  const [busy, setBusy] = useState<string | null>(null);
  const [confirming, setConfirming] = useState<Confirmation | null>(null);

  // The seats a new subscriber chooses before checking out. A subscriber
  // changes theirs with the seat manager instead.
  const [newSeats, setNewSeats] = useState(1);

  const allPlans = Object.values(plans).flat();

  // Seats are chosen for the plans billed per seat, which may be all of
  // them, some of them, or none.
  const perSeat = (plan: Plan) => plan.perSeat ?? seat.enabled;

  const somePlansPerSeat = allPlans.some(perSeat);

  const everyPlanPerSeat = allPlans.every(perSeat);

  const choosesSeats = somePlansPerSeat && !currentPlan;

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

  const availableIntervals = useMemo(
    () =>
      (Object.keys(plans) as BillingInterval[]).filter(
        (key) => plans[key].length > 0
      ),
    [plans]
  );

  const visiblePlans = plans[interval] ?? [];

  const pastDue = state === "past_due";

  // A paused subscription still belongs to the customer, but nothing can be
  // changed on it until it is running again.
  const paused = state === "paused";

  // Only a running, paid-up subscription can pause, and only if the
  // application offers it.
  const canPause =
    Boolean(currentPlan) &&
    Boolean(pausing) &&
    pausing !== "off" &&
    (state === "active" || state === "trialing");

  const cancellationTimings: CancellationTiming[] = cancellation?.timings ?? [
    "end_of_period",
  ];

  const offersCancellationChoice = cancellationTimings.length > 1;

  const isCurrent = (plan: Plan) =>
    currentPlan !== null &&
    currentPlan.name === plan.name &&
    currentInterval === plan.interval;

  /** Run a mutation, surfacing any failure as a toast. */
  const perform = async (key: string, callback: () => Promise<void>) => {
    setError(null);
    setBusy(key);

    try {
      await callback();
    } catch (thrown) {
      onError(thrown);
    } finally {
      setBusy(null);
    }
  };

  const subscribe = (plan: Plan) =>
    perform(`plan:${plan.name}`, async () => {
      const { checkout } = await request<CheckoutResponse>(routes.subscribe, {
        method: "POST",
        body: {
          plan: plan.name,
          interval,
          seats: perSeat(plan) ? seatsShown : 1,
        },
      });

      if (checkout) {
        await open(checkout);
      }
    });

  const changePlan = (plan: Plan, seats: number | null = null) =>
    perform(`plan:${plan.name}`, async () => {
      await request(routes.changePlan, {
        method: "PUT",
        body: { plan: plan.name, interval, seats },
      });

      router.reload();
    });

  const updateSeats = (seats: number) =>
    perform("seats", async () => {
      // The seat manager is only shown to a customer with a plan.
      if (!currentPlan) {
        return;
      }

      await request(routes.changePlan, {
        method: "PUT",
        body: {
          plan: currentPlan.name,
          interval: currentInterval ?? interval,
          seats,
        },
      });

      router.reload();
    });

  const cancelSubscription = (timing: CancellationTiming | undefined) =>
    perform("cancel", async () => {
      await request(routes.cancel, {
        method: "PUT",
        body: { timing },
      });

      setConfirming(null);
      router.reload();
    });

  const pauseSubscription = () =>
    perform("pause", async () => {
      await request(routes.pause, { method: "PUT" });

      setConfirming(null);
      router.reload();
    });

  const resumeSubscription = () =>
    perform("resume", async () => {
      await request(routes.resume, { method: "PUT" });

      setConfirming(null);
      router.reload();
    });

  // Calling off a scheduled cancellation or pause costs nothing, but a paused
  // subscription resumes into a new billing period that is charged at once,
  // so that is confirmed first.
  const requestResume = () =>
    paused ? setConfirming({ kind: "resume" }) : resumeSubscription();

  const updatePaymentMethod = () =>
    perform("payment-method", async () => {
      const { checkout } = await request<Required<CheckoutResponse>>(
        routes.paymentMethod,
        { method: "PUT" }
      );

      await open(checkout, { isPaymentMethodUpdate: true });
    });

  const selectPlan = (plan: Plan) => {
    if (paused || pending) {
      return;
    }

    if (pastDue) {
      return updatePaymentMethod();
    }

    if (isCurrent(plan)) {
      return;
    }

    return subscribed
      ? setConfirming({ kind: "change", plan })
      : subscribe(plan);
  };

  return (
    <div className="min-h-screen">
      <Toast message={error} onDismiss={() => setError(null)} />

      {pending && (
        <div className="border-b border-amber-200 bg-amber-50">
          <div className="mx-auto flex max-w-6xl items-center gap-3 px-4 py-4 text-sm text-amber-800 sm:px-6 lg:px-8">
            <Banner tone="amber" spinning>
              We are confirming your payment. Your subscription will appear
              here shortly.
            </Banner>
          </div>
        </div>
      )}

      <header className="border-b border-gray-200 bg-white">
        <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-5 sm:px-6 lg:px-8">
          <a
            href={dashboardUrl}
            className="flex items-center gap-3 text-base font-semibold text-gray-900"
          >
            {showLogo && (
              <img
                src={brand.logo ?? undefined}
                // Beside the name the logo is decoration; alone it is the name.
                alt={showName ? "" : appName}
                className="h-7 w-auto"
              />
            )}
            {showName && <span>{appName}</span>}
          </a>

          <a
            href={dashboardUrl}
            className="inline-flex items-center gap-2 rounded-lg py-2 text-sm font-medium text-gray-600 transition-colors hover:text-gray-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-400"
          >
            <ArrowLeftIcon className="h-4 w-4" aria-hidden="true" />
            Return to application
          </a>
        </div>
      </header>

      <main className="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <h1 className="text-2xl font-bold tracking-tight text-gray-900">
          Billing
        </h1>
        <p className="mt-2 text-sm text-gray-500">
          Manage your subscription and payment information.
        </p>

        <div className="mt-8 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
          <div className="px-6 py-6 sm:px-8">
            <div className="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
              <div>
                <p className="text-sm font-medium text-gray-500">Current plan</p>

                {currentPlan ? (
                  <div className="mt-2">
                    <span className="text-2xl font-bold text-gray-900">
                      {currentPlan.name}
                    </span>
                    <span className="ml-2 text-sm text-gray-500">
                      ({currentInterval})
                    </span>
                  </div>
                ) : (
                  <p className="mt-2 text-base text-gray-700">
                    {state === "pending"
                      ? "Your subscription is being activated."
                      : "You are not subscribed yet."}
                  </p>
                )}

                <div className="mt-4 space-y-2 text-sm text-gray-600">
                  <Deferred
                    data={["nextPayment", "lastPayment"]}
                    fallback={
                      currentPlan ? (
                        <Skeleton label="Loading your payments" lines={["w-56"]} />
                      ) : (
                        <></>
                      )
                    }
                  >
                    {nextPayment && (
                      <p>
                        Next payment:{" "}
                        <span className="font-medium text-gray-900">
                          {nextPayment.amount}
                        </span>{" "}
                        {formatDate(nextPayment.date)}
                      </p>
                    )}
                    {nextPayment?.credit && (
                      <p className="text-xs text-gray-500">{creditNote(nextPayment)}</p>
                    )}
                    {lastPayment && !nextPayment && (
                      <p>
                        Last payment:{" "}
                        <span className="font-medium text-gray-900">
                          {lastPayment.amount}
                        </span>{" "}
                        {formatDate(lastPayment.date)}
                      </p>
                    )}
                  </Deferred>
                  {/* Credit can outlive a subscription, so it shows without one. */}
                  <Deferred data="accountCredit" fallback={<></>}>
                    {accountCredit && accountCredit.length > 0 && (
                      <div>
                        <p>
                          Account credit:{" "}
                          <span className="font-medium text-gray-900">
                            {accountCreditAmount(accountCredit)}
                          </span>
                        </p>
                        <p className="text-xs text-gray-500">{accountCreditNote()}</p>
                      </div>
                    )}
                  </Deferred>
                  {seat.enabled && currentPlan && (
                    <p>
                      <span className="font-medium text-gray-900">
                        {seat.count}
                      </span>{" "}
                      {seat.label}
                      {seat.count === 1 ? "" : "s"}
                    </p>
                  )}
                </div>
              </div>

              <div className="flex flex-col items-start gap-3 sm:items-end">
                {canPause && (
                  <Button
                    variant="secondary"
                    onClick={() => setConfirming({ kind: "pause" })}
                  >
                    Pause subscription
                  </Button>
                )}

                {/* A customer whose payment failed can still walk away. */}
                {currentPlan && (state === "active" || state === "trialing" || pastDue) && (
                  <Button
                    variant="outlineDanger"
                    onClick={() => setConfirming({ kind: "cancel" })}
                  >
                    Cancel subscription
                  </Button>
                )}

                {currentPlan && (state === "onGracePeriod" || state === "onPausedGracePeriod" || paused) && (
                  <Button
                    variant={paused ? "primary" : "secondary"}
                    busy={busy === "resume"}
                    onClick={requestResume}
                  >
                    Resume subscription
                  </Button>
                )}
              </div>
            </div>

            <div className="mt-6 space-y-4 empty:mt-0">
              {trial.onTrial && (
                <Banner tone="emerald">
                  {trial.endsAt ? (
                    <p>
                      Your free trial ends on{" "}
                      <span className="font-semibold">
                        {formatDate(trial.endsAt)}
                      </span>
                      .
                    </p>
                  ) : (
                    <p>You are currently on a free trial.</p>
                  )}
                </Banner>
              )}

              {pastDue && (
                <Banner tone="red">
                  <p>
                    Your most recent payment failed. Update your payment method
                    to avoid losing access.
                  </p>
                </Banner>
              )}

              {paused && (
                <Banner tone="amber">
                  <p>
                    Your subscription is paused. Resume it to start billing
                    again and to make any changes to your plan.
                  </p>
                </Banner>
              )}

              {state === "onPausedGracePeriod" && (
                <Banner tone="amber">
                  {customer.pausedAt ? (
                    <p>
                      Your subscription will pause on{" "}
                      <span className="font-semibold">
                        {formatDate(customer.pausedAt)}
                      </span>
                      . Resume it to keep it running.
                    </p>
                  ) : (
                    <p>Your subscription is set to pause. Resume it to keep it running.</p>
                  )}
                </Banner>
              )}

              {state === "onGracePeriod" && (
                <Banner tone="amber">
                  {customer.cancelsAt ? (
                    <p>
                      Your subscription has been canceled and will end on{" "}
                      <span className="font-semibold">
                        {formatDate(customer.cancelsAt)}
                      </span>
                      .
                    </p>
                  ) : (
                    <p>Your subscription has been canceled.</p>
                  )}
                </Banner>
              )}
            </div>
          </div>
        </div>

        <section className="mt-12">
          <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <h2 className="text-lg font-semibold text-gray-900">
                Choose your plan
              </h2>
              <p className="mt-1 text-sm text-gray-500">
                {prorationSummary(proration)}
              </p>
            </div>

            <IntervalToggle
              value={interval}
              onChange={setInterval}
              available={availableIntervals}
            />
          </div>

          {choosesSeats && (
            <div className="mt-6 flex flex-wrap items-center gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
              <p className="text-sm font-medium text-gray-900">
                How many {plural(2, seat.label)}?
              </p>
              <SeatStepper
                value={newSeats}
                onChange={setNewSeats}
                label={seat.label}
                max={seat.max}
              />
              {!everyPlanPerSeat && (
                <p className="text-xs text-gray-500">
                  Only plans priced per {seat.label} are billed for each one.
                </p>
              )}
            </div>
          )}

          <div className="mt-6 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            {visiblePlans.map((plan) => (
              <PlanCard
                key={`${plan.name}-${plan.interval}`}
                plan={plan}
                seat={seat}
                seats={seatsShown}
                subscribed={subscribed}
                pastDue={pastDue}
                paused={paused}
                confirming={pending}
                isCurrent={isCurrent(plan)}
                busy={busy === `plan:${plan.name}`}
                onSelect={selectPlan}
              />
            ))}
          </div>
        </section>

        {seat.enabled && currentPlan && (
          <SeatManager
            seat={seat}
            busy={busy === "seats"}
            onUpdate={updateSeats}
          />
        )}

        {(currentPlan || pastDue) && (
          <section className="mt-12">
            <h2 className="text-lg font-semibold text-gray-900">
              Payment method
            </h2>
            <p className="mt-1 text-sm text-gray-500">
              The payment method used to bill your subscription.
            </p>

            <div className="mt-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
              {/* The children are built before Deferred decides to show them,
                  so they must cope with paymentMethod not being here yet. */}
              <Deferred
                data="paymentMethod"
                fallback={
                  <Skeleton
                    label="Loading your payment method"
                    lines={["w-72", "w-44"]}
                  />
                }
              >
                <p className="text-sm text-gray-700">
                  {paymentMethod?.hasPaymentMethod
                    ? `Your current payment method is ${paymentMethod.description}.`
                    : "You do not have a payment method on file yet. Add one to make sure future payments go through."}
                </p>

                <div className="mt-4">
                  <Button
                    busy={busy === "payment-method"}
                    onClick={updatePaymentMethod}
                  >
                    {paymentMethod?.hasPaymentMethod
                      ? "Update payment method"
                      : "Add payment method"}
                  </Button>
                </div>
              </Deferred>
            </div>
          </section>
        )}

        <section className="mt-12">
          <h2 className="text-lg font-semibold text-gray-900">Invoices</h2>
          <Deferred
            data="invoices"
            fallback={
              <div className="mt-5 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <Skeleton
                  label="Loading your invoices"
                  lines={["w-full", "w-full", "w-2/3"]}
                  className="space-y-4"
                />
              </div>
            }
          >
            {invoices && <InvoiceTable invoices={invoices} />}
          </Deferred>
        </section>

        <footer className="mt-12 flex flex-col items-start justify-between gap-2 border-t border-gray-200 py-6 text-sm text-gray-500 sm:flex-row sm:items-center">
          <span>Manage your subscription from this page at any time.</span>

          {(termsUrl || privacyUrl) && (
            <div className="flex items-center gap-2">
              {termsUrl && (
                <a href={termsUrl} className="transition-colors hover:text-gray-900">
                  Terms of Service
                </a>
              )}
              {termsUrl && privacyUrl && <span className="text-gray-300">·</span>}
              {privacyUrl && (
                <a href={privacyUrl} className="transition-colors hover:text-gray-900">
                  Privacy Policy
                </a>
              )}
            </div>
          )}
        </footer>
      </main>

      <ConfirmDialog
        open={confirming?.kind === "cancel"}
        title={state === "trialing" ? "Cancel your trial?" : "Cancel subscription?"}
        confirmLabel="Cancel subscription"
        variant="danger"
        busy={busy === "cancel"}
        actions={
          offersCancellationChoice
            ? [
                {
                  label: "At period end",
                  variant: "secondary",
                  onClick: () => cancelSubscription("end_of_period"),
                },
                {
                  label: "Cancel now",
                  variant: "danger",
                  onClick: () => cancelSubscription("immediately"),
                },
              ]
            : null
        }
        onConfirm={() => cancelSubscription(cancellationTimings[0])}
        onClose={() => setConfirming(null)}
      >
        <p>
          {offersCancellationChoice
            ? cancellationChoiceMessage({ state, trialEndsAt: trial.endsAt })
            : cancellationMessage({
                state,
                timing: cancellationTimings[0],
                trialEndsAt: trial.endsAt,
              })}
        </p>
      </ConfirmDialog>

      <ConfirmDialog
        open={confirming?.kind === "pause"}
        title="Pause subscription?"
        confirmLabel="Pause subscription"
        cancelLabel="Keep it running"
        busy={busy === "pause"}
        onConfirm={pauseSubscription}
        onClose={() => setConfirming(null)}
      >
        <p>{pauseMessage({ state, timing: pausing })}</p>
      </ConfirmDialog>

      <ConfirmDialog
        open={confirming?.kind === "resume"}
        title="Resume subscription?"
        confirmLabel="Resume and pay"
        cancelLabel="Stay paused"
        busy={busy === "resume"}
        onConfirm={resumeSubscription}
        onClose={() => setConfirming(null)}
      >
        <p>{resumeFromPauseMessage()}</p>
      </ConfirmDialog>

      <ConfirmDialog
        open={confirming?.kind === "change"}
        title="Change your plan?"
        confirmLabel="Change plan"
        busy={busy?.startsWith("plan:")}
        onConfirm={() => {
          if (dialog?.kind !== "change") {
            return;
          }

          const plan = dialog.plan;
          setConfirming(null);
          void changePlan(plan, perSeat(plan) ? seat.count : null);
        }}
        onClose={() => setConfirming(null)}
      >
        <p>{prorationNotice(proration)}</p>
        <p>
          New plan:{" "}
          <span className="font-semibold text-gray-900">
            {dialog?.kind === "change" ? dialog.plan.name : null}
          </span>{" "}
          <span className="text-gray-400">({interval})</span>
        </p>
      </ConfirmDialog>
    </div>
  );
}
