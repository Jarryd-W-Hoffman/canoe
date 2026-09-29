import Banner from "../../Components/Banner";
import { formatDate } from "../../lib/format";
import { t, tRich } from "../../lib/i18n";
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
              {tRich("notices.trial_ends", {
                date: <span className="font-semibold">{formatDate(trial.endsAt)}</span>,
              })}
            </p>
          ) : (
            <p>{t("notices.on_trial")}</p>
          )}
        </Banner>
      )}

      {state === "past_due" && (
        <Banner tone="red">
          <p>{t("notices.past_due")}</p>
        </Banner>
      )}

      {state === "paused" && (
        <Banner tone="amber">
          <p>{t("notices.paused")}</p>
        </Banner>
      )}

      {state === "onPausedGracePeriod" && (
        <Banner tone="amber">
          {customer.pausedAt ? (
            <p>
              {tRich("notices.pauses_on", {
                date: <span className="font-semibold">{formatDate(customer.pausedAt)}</span>,
              })}
            </p>
          ) : (
            <p>{t("notices.set_to_pause")}</p>
          )}
        </Banner>
      )}

      {state === "onGracePeriod" && (
        <Banner tone="amber">
          {customer.cancelsAt ? (
            <p>
              {tRich("notices.ends_on", {
                date: <span className="font-semibold">{formatDate(customer.cancelsAt)}</span>,
              })}
            </p>
          ) : (
            <p>{t("notices.canceled")}</p>
          )}
        </Banner>
      )}
    </div>
  );
}
