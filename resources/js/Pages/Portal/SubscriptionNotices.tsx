import Banner from "../../Components/Banner";
import { formatDate } from "../../lib/format";
import type { CustomerSchedule, PortalState, Trial } from "../../types/portal";

interface SubscriptionNoticesProps {
  state: PortalState;
  trial: Trial;
  customer: CustomerSchedule;
}

/**
 * What the customer needs to know about where their subscription stands:
 * a trial, a failed payment, a pause, or a cancellation to come.
 */
export default function SubscriptionNotices({ state, trial, customer }: SubscriptionNoticesProps) {
  return (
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

      {state === "past_due" && (
        <Banner tone="red">
          <p>
            Your most recent payment failed. Update your payment method
            to avoid losing access.
          </p>
        </Banner>
      )}

      {state === "paused" && (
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
  );
}
