import { useId } from "react";

import Button from "./Button";
import { CheckIcon, CrossIcon } from "./Icons";
import { formatMoney, intervalNoun, plural } from "../lib/format";
import type { Plan, Seat } from "../types/portal";

function Feature({ label, available }: { label: string; available: boolean }) {
  const Icon = available ? CheckIcon : CrossIcon;

  return (
    <div
      className={`flex items-start gap-2 text-sm ${
        available ? "text-gray-700 dark:text-gray-300" : "text-gray-500 dark:text-gray-500"
      }`}
    >
      <Icon
        className={`mt-0.5 h-4 w-4 shrink-0 ${
          available ? "text-[color:var(--billkit-brand)]" : "text-gray-300 dark:text-gray-600"
        }`}
      />
      <span className={available ? "" : "line-through"}>
        {/* The strike and the cross are all that say a feature is missing,
            and neither reaches a screen reader. */}
        {!available && <span className="sr-only">Not included: </span>}
        {label}
      </span>
    </div>
  );
}

interface PlanCardProps {
  plan: Plan;
  isCurrent: boolean;
  subscribed: boolean;
  pastDue: boolean;
  paused?: boolean;
  /** Set while a payment is confirmed, so no card offers another checkout. */
  confirming?: boolean;
  seat: Seat;
  seats?: number;
  busy: boolean;
  onSelect: (plan: Plan) => void;
}

export default function PlanCard({
  plan,
  isCurrent,
  subscribed,
  pastDue,
  paused = false,
  confirming = false,
  seat,
  seats = seat.count,
  busy,
  onSelect,
}: PlanCardProps) {
  const nameId = useId();

  const label = () => {
    if (confirming) return "Confirming payment";
    if (paused) return isCurrent ? "Current plan" : "Resume to change plan";
    if (isCurrent && !pastDue) return "Current plan";
    if (pastDue) return "Update payment method";
    return subscribed ? "Change plan" : "Subscribe";
  };

  // While a payment is being confirmed the customer is about to be
  // subscribed, so no card offers them another checkout.
  const locked = confirming || paused || (isCurrent && !pastDue);

  // A plan may be billed per seat on its own account; one that does not say
  // follows the billable. The price Paddle previews is for one of the plan,
  // so billed per seat it is one seat's price, and the total follows.
  const perSeat = plan.perSeat ?? seat.enabled;

  const perUnit = perSeat
    ? ` per ${seat.label} / ${intervalNoun(plan.interval)}`
    : ` / ${intervalNoun(plan.interval)}`;

  const total =
    perSeat && seats > 1 && plan.rawTotal != null && plan.currency
      ? `${formatMoney(Number(plan.rawTotal) * seats, plan.currency)} / ${intervalNoun(plan.interval)} for ${seats} ${plural(seats, seat.label)}`
      : null;

  return (
    <div
      className={[
        "relative flex h-full flex-col overflow-hidden rounded-2xl border bg-white p-6 dark:bg-gray-900",
        "shadow-sm transition-all duration-200 hover:shadow-md motion-reduce:transition-none",
        isCurrent
          ? "border-[color:var(--billkit-brand)] ring-2 ring-[color:var(--billkit-brand)]"
          : "border-gray-200 hover:-translate-y-0.5 motion-reduce:hover:translate-y-0 dark:border-gray-800",
      ].join(" ")}
    >
      <div className="flex items-start justify-between gap-4">
        <div>
          <h3 id={nameId} className="text-lg font-semibold text-gray-900 dark:text-gray-100">
            {plan.name}
          </h3>
          {plan.shortDescription && (
            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
              {plan.shortDescription}
            </p>
          )}
        </div>

        {isCurrent && (
          <span className="inline-flex shrink-0 items-center rounded-full bg-[color:var(--billkit-brand)]/10 px-3 py-1 text-xs font-medium text-[color:var(--billkit-brand)]">
            Current
          </span>
        )}
      </div>

      <div className="mt-6 flex items-baseline gap-1">
        {plan.price ? (
          <div>
            <span className="text-3xl font-bold tracking-tight text-gray-900 dark:text-gray-100">
              {plan.price}
            </span>
            <span className="text-sm text-gray-500 dark:text-gray-400">{perUnit}</span>
            {total && (
              <p className="mt-1 text-sm font-medium text-gray-700 dark:text-gray-300">{total}</p>
            )}
          </div>
        ) : (
          <span className="text-sm text-gray-500 dark:text-gray-400">Price unavailable</span>
        )}
      </div>

      {(plan.trial || plan.incentive) && (
        <div className="mt-3 flex flex-wrap gap-2">
          {plan.trial && (
            <span className="inline-flex w-fit items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
              {plan.trial}
            </span>
          )}
          {plan.incentive && (
            <span className="inline-flex w-fit items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
              {plan.incentive}
            </span>
          )}
        </div>
      )}

      <div className="mt-6 flex-1 space-y-3">
        {plan.features.map((feature) => (
          <Feature key={feature} label={feature} available />
        ))}
        {plan.unavailableFeatures.map((feature) => (
          <Feature key={feature} label={feature} available={false} />
        ))}
      </div>

      <div className="mt-6">
        <Button
          variant={locked ? "muted" : "primary"}
          disabled={locked}
          busy={busy}
          // Every card has this button, so it says which plan it is for.
          aria-describedby={nameId}
          onClick={() => onSelect(plan)}
          className="w-full"
        >
          {label()}
        </Button>
      </div>
    </div>
  );
}
