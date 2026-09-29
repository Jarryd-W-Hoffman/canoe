import IntervalToggle from "../../Components/IntervalToggle";
import PlanCard from "../../Components/PlanCard";
import SeatStepper from "../../Components/SeatStepper";
import { prorationSummary } from "../../lib/billingCopy";
import { plural } from "../../lib/format";
import type {
  BillingInterval,
  Plan,
  PortalState,
  ProrationBehavior,
  Seat,
} from "../../types/portal";

interface PlanPickerProps {
  plans: Plan[];
  interval: BillingInterval;
  availableIntervals: BillingInterval[];
  onIntervalChange: (interval: BillingInterval) => void;
  proration: ProrationBehavior;
  state: PortalState;
  subscribed: boolean;
  seat: Seat;
  /** The seats each card prices for. */
  seats: number;
  /** Whether a new subscriber chooses their seats here. */
  choosesSeats: boolean;
  /** Whether the seats apply to every plan, or only those billed per seat. */
  everyPlanPerSeat: boolean;
  onSeatsChange: (seats: number) => void;
  /** Set while a payment is confirmed, so no card offers another checkout. */
  confirming: boolean;
  isCurrent: (plan: Plan) => boolean;
  busyPlan: string | null;
  onSelect: (plan: Plan) => void;
}

/**
 * The plans on offer for the chosen interval, and for a new subscriber
 * billed per seat, how many seats to buy.
 */
export default function PlanPicker({
  plans,
  interval,
  availableIntervals,
  onIntervalChange,
  proration,
  state,
  subscribed,
  seat,
  seats,
  choosesSeats,
  everyPlanPerSeat,
  onSeatsChange,
  confirming,
  isCurrent,
  busyPlan,
  onSelect,
}: PlanPickerProps) {
  return (
    <section className="mt-12">
      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 className="text-lg font-semibold text-gray-900 dark:text-gray-100">
            Choose your plan
          </h2>
          <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
            {prorationSummary(proration)}
          </p>
        </div>

        <IntervalToggle
          value={interval}
          onChange={onIntervalChange}
          available={availableIntervals}
        />
      </div>

      {choosesSeats && (
        <div className="mt-6 flex flex-wrap items-center gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
          <p className="text-sm font-medium text-gray-900 dark:text-gray-100">
            How many {plural(2, seat.label)}?
          </p>
          <SeatStepper
            value={seats}
            onChange={onSeatsChange}
            label={seat.label}
            max={seat.max}
          />
          {!everyPlanPerSeat && (
            <p className="text-xs text-gray-500 dark:text-gray-400">
              Only plans priced per {seat.label} are billed for each one.
            </p>
          )}
        </div>
      )}

      <div className="mt-6 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
        {plans.map((plan) => (
          <PlanCard
            key={`${plan.name}-${plan.interval}`}
            plan={plan}
            seat={seat}
            seats={seats}
            subscribed={subscribed}
            pastDue={state === "past_due"}
            paused={state === "paused"}
            confirming={confirming}
            isCurrent={isCurrent(plan)}
            busy={busyPlan === plan.name}
            onSelect={onSelect}
          />
        ))}
      </div>
    </section>
  );
}
