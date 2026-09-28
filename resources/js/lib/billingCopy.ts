import { formatDate } from "./format";
import type {
  AccountCreditBalance,
  CancellationTiming,
  CreditBreakdown,
  PausePolicy,
  PortalState,
  ProrationBehavior,
} from "../types/portal";

/**
 * What the portal tells a customer about money.
 *
 * Every sentence here makes a promise about when a customer is charged or
 * loses access, so each one is chosen from the policy the server actually
 * applies rather than assumed. A sentence that does not hold for every
 * configuration is worse than a vaguer one that does.
 */

/**
 * The line under "Choose your plan", describing how a switch is billed.
 */
export function prorationSummary(proration: ProrationBehavior): string {
  switch (proration) {
    case "prorated_next_billing_period":
      return "Switch plans at any time; the prorated difference is added to your next invoice.";
    case "full_immediately":
      return "Switch plans at any time; the new plan's full price is charged when you switch.";
    case "full_next_billing_period":
      return "Switch plans at any time; the new plan's full price is charged on your next invoice.";
    case "do_not_bill":
      return "Switch plans at any time; the new price applies from your next renewal.";
    default:
      return "Switch plans at any time; we will prorate the difference.";
  }
}

/**
 * The warning in the confirmation before a plan change.
 */
export function prorationNotice(proration: ProrationBehavior): string {
  switch (proration) {
    case "prorated_next_billing_period":
      return "The prorated difference for the rest of this billing period will be added to your next invoice.";
    case "full_immediately":
      return "You will be charged the new plan's full price immediately.";
    case "full_next_billing_period":
      return "You will be charged the new plan's full price on your next invoice.";
    case "do_not_bill":
      return "You will not be charged for the change; the new price applies from your next renewal.";
    default:
      return "You will be charged a prorated amount immediately when you change plans.";
  }
}

/**
 * What confirming a cancellation with the given timing will do.
 *
 * A trial canceled at the end of its period runs until the trial ends,
 * not until a paid period ends, and a past-due subscription has no paid
 * period to speak of — so neither may be told otherwise.
 */
export function cancellationMessage({
  state,
  timing,
  trialEndsAt,
}: {
  state: PortalState;
  timing: CancellationTiming | undefined;
  trialEndsAt?: string | null;
}): string {
  if (timing === "immediately") {
    return state === "trialing"
      ? "Your free trial will end immediately and you will not be charged."
      : "Your subscription and your access will end as soon as you confirm.";
  }

  if (state === "trialing") {
    return trialEndsAt
      ? `Your free trial will continue until ${formatDate(trialEndsAt)}, and you will not be charged when it ends.`
      : "Your free trial will continue until it ends, and you will not be charged when it does.";
  }

  if (state === "past_due") {
    return "Your subscription will be canceled at the end of the current billing period.";
  }

  return "You will keep access until the end of your current billing period, after which your subscription will be canceled.";
}

/**
 * The explanation shown when the customer chooses when to cancel.
 */
export function cancellationChoiceMessage({
  state,
  trialEndsAt,
}: {
  state: PortalState;
  trialEndsAt?: string | null;
}): string {
  if (state === "trialing") {
    return trialEndsAt
      ? `End your trial now, or keep it until ${formatDate(trialEndsAt)}. Either way, you will not be charged.`
      : "End your trial now, or keep it until it ends. Either way, you will not be charged.";
  }

  if (state === "past_due") {
    return "End your subscription now, or at the end of the current billing period.";
  }

  return "End it now and your access stops immediately, or let it run to the end of the period you have already paid for.";
}

/**
 * What confirming a pause will do, under the configured pause policy.
 *
 * It promises only what Paddle does: when the pause takes effect, that a
 * paused subscription is not billed, and that it can be resumed. Pausing
 * on the spot gives up the rest of the period already paid for — Paddle
 * credits nothing for it, and resuming bills a whole new period — so the
 * customer is told before they lose it. What a paused customer can still
 * use is the application's own business.
 */
export function pauseMessage({
  state,
  timing,
}: {
  state: PortalState;
  timing: PausePolicy;
}): string {
  const after = "You won't be billed while it's paused, and you can resume it here at any time.";

  if (timing === "immediately") {
    return `Your subscription will pause straight away, and the rest of the period you have already paid for is not carried over. ${after}`;
  }

  if (state === "trialing") {
    return `Your subscription will pause when your free trial ends. ${after}`;
  }

  return `Your subscription will pause at the end of your current billing period, which you have already paid for. ${after}`;
}

/**
 * How account credit pays a renewal, if it pays any of it.
 *
 * Paddle spends a customer's credit balance — from a prorated downgrade,
 * say — on their renewals before charging them, so the amount due can be
 * less than the plan's price, or nothing at all. Shown alone, that reads as
 * a cheaper or free plan, so the price and the credit are spelled out.
 */
export function creditNote({ total, credit, coveredByCredit }: CreditBreakdown): string | null {
  if (!credit) {
    return null;
  }

  return coveredByCredit
    ? `Your ${total} renewal is covered by your account credit.`
    : `${total} renewal, less ${credit} account credit.`;
}

/**
 * What account credit is for.
 *
 * Paddle spends it on renewals and plan changes before charging the card,
 * and does not spend it on a new checkout, so it promises no more.
 */
export function accountCreditNote(): string {
  return "Used toward your renewals and plan changes before your card is charged.";
}

/**
 * The customer's credit, in each currency they hold it in.
 */
export function accountCreditAmount(balances: AccountCreditBalance[]): string {
  return balances.map((balance) => balance.amount).join(" and ");
}

/**
 * What resuming a paused subscription will do.
 *
 * Paddle starts a new billing period the moment a paused subscription
 * resumes, and bills it straight away, so the customer is told before
 * they are charged.
 */
export function resumeFromPauseMessage(): string {
  return "Resuming starts a new billing period today, and you'll be charged for it straight away.";
}
