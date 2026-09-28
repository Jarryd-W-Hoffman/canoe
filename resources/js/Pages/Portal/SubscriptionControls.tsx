import Button from "../../Components/Button";
import type { PausePolicy, Plan, PortalState } from "../../types/portal";

interface SubscriptionControlsProps {
  state: PortalState;
  currentPlan: Plan | null;
  pausing: PausePolicy;
  resuming: boolean;
  onPause: () => void;
  onCancel: () => void;
  onResume: () => void;
}

/**
 * Pause, cancel or resume: whichever the subscription's state allows.
 */
export default function SubscriptionControls({
  state,
  currentPlan,
  pausing,
  resuming,
  onPause,
  onCancel,
  onResume,
}: SubscriptionControlsProps) {
  const paused = state === "paused";

  // Only a running, paid-up subscription can pause, and only if the
  // application offers it.
  const canPause =
    Boolean(currentPlan) &&
    Boolean(pausing) &&
    pausing !== "off" &&
    (state === "active" || state === "trialing");

  return (
    <>
      {canPause && (
        <Button variant="secondary" onClick={onPause}>
          Pause subscription
        </Button>
      )}

      {/* A customer whose payment failed can still walk away. */}
      {currentPlan && (state === "active" || state === "trialing" || state === "past_due") && (
        <Button variant="outlineDanger" onClick={onCancel}>
          Cancel subscription
        </Button>
      )}

      {currentPlan && (state === "onGracePeriod" || state === "onPausedGracePeriod" || paused) && (
        <Button
          variant={paused ? "primary" : "secondary"}
          busy={resuming}
          onClick={onResume}
        >
          Resume subscription
        </Button>
      )}
    </>
  );
}
