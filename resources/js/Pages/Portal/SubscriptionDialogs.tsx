import ConfirmDialog from "../../Components/ConfirmDialog";
import {
  cancellationChoiceMessage,
  cancellationMessage,
  pauseMessage,
  prorationNotice,
  resumeFromPauseMessage,
} from "../../lib/billingCopy";
import { t, tRich } from "../../lib/i18n";
import type {
  BillingInterval,
  CancellationTiming,
  PausePolicy,
  Plan,
  PortalState,
  ProrationBehavior,
  Trial,
} from "../../types/portal";

/** What the open confirmation dialog is asking the customer about. */
export type Confirmation =
  | { kind: "cancel" }
  | { kind: "pause" }
  | { kind: "resume" }
  | { kind: "change"; plan: Plan };

interface SubscriptionDialogsProps {
  /** The question being asked now, or null once the dialog is closing. */
  confirming: Confirmation | null;
  /**
   * The last question asked. A dialog is closed by taking its subject away,
   * but it is still on screen while it fades, so it keeps showing this.
   */
  shown: Confirmation | null | undefined;
  state: PortalState;
  trial: Trial;
  pausing: PausePolicy;
  proration: ProrationBehavior;
  interval: BillingInterval;
  cancellationTimings: CancellationTiming[];
  busy: string | null;
  onCancel: (timing: CancellationTiming | undefined) => void;
  onPause: () => void;
  onResume: () => void;
  onChangePlan: (plan: Plan) => void;
  onClose: () => void;
}

/**
 * The confirmations that stand between the customer and a change that
 * costs them money or access.
 */
export default function SubscriptionDialogs({
  confirming,
  shown,
  state,
  trial,
  pausing,
  proration,
  interval,
  cancellationTimings,
  busy,
  onCancel,
  onPause,
  onResume,
  onChangePlan,
  onClose,
}: SubscriptionDialogsProps) {
  const offersCancellationChoice = cancellationTimings.length > 1;

  return (
    <>
      <ConfirmDialog
        open={confirming?.kind === "cancel"}
        title={t(state === "trialing" ? "dialogs.cancel.title_trial" : "dialogs.cancel.title")}
        confirmLabel={t("dialogs.cancel.confirm")}
        variant="danger"
        busy={busy === "cancel"}
        actions={
          offersCancellationChoice
            ? [
                {
                  label: t("dialogs.cancel.at_period_end"),
                  variant: "secondary",
                  onClick: () => onCancel("end_of_period"),
                },
                {
                  label: t("dialogs.cancel.now"),
                  variant: "danger",
                  onClick: () => onCancel("immediately"),
                },
              ]
            : null
        }
        onConfirm={() => onCancel(cancellationTimings[0])}
        onClose={onClose}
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
        title={t("dialogs.pause.title")}
        confirmLabel={t("dialogs.pause.confirm")}
        cancelLabel={t("dialogs.pause.keep")}
        busy={busy === "pause"}
        onConfirm={onPause}
        onClose={onClose}
      >
        <p>{pauseMessage({ state, timing: pausing })}</p>
      </ConfirmDialog>

      <ConfirmDialog
        open={confirming?.kind === "resume"}
        title={t("dialogs.resume.title")}
        confirmLabel={t("dialogs.resume.confirm")}
        cancelLabel={t("dialogs.resume.keep")}
        busy={busy === "resume"}
        onConfirm={onResume}
        onClose={onClose}
      >
        <p>{resumeFromPauseMessage()}</p>
      </ConfirmDialog>

      <ConfirmDialog
        open={confirming?.kind === "change"}
        title={t("dialogs.change.title")}
        confirmLabel={t("dialogs.change.confirm")}
        busy={busy?.startsWith("plan:")}
        onConfirm={() => {
          if (shown?.kind === "change") {
            onChangePlan(shown.plan);
          }
        }}
        onClose={onClose}
      >
        <p>{prorationNotice(proration)}</p>
        <p>
          {tRich("dialogs.change.new_plan", {
            plan: (
              <span className="font-semibold text-gray-900 dark:text-gray-100">
                {shown?.kind === "change" ? shown.plan.name : null}
              </span>
            ),
            interval: t(`interval_names.${interval}`),
          })}
        </p>
      </ConfirmDialog>
    </>
  );
}
