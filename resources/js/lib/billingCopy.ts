import { formatDate } from "./format";
import { list, t } from "./i18n";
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
 * configuration is worse than a vaguer one that does. The wording itself
 * lives in lang/en/portal.php, where it is translated.
 */

/**
 * The line under "Choose your plan", describing how a switch is billed.
 */
export function prorationSummary(proration: ProrationBehavior): string {
  return t(`proration_summary.${proration}`);
}

/**
 * The warning in the confirmation before a plan change.
 */
export function prorationNotice(proration: ProrationBehavior): string {
  return t(`proration_notice.${proration}`);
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
      ? t("dialogs.cancel.immediately_trial")
      : t("dialogs.cancel.immediately");
  }

  if (state === "trialing") {
    return trialEndsAt
      ? t("dialogs.cancel.trial_until", { date: formatDate(trialEndsAt) ?? "" })
      : t("dialogs.cancel.trial_until_end");
  }

  if (state === "past_due") {
    return t("dialogs.cancel.past_due");
  }

  return t("dialogs.cancel.end_of_period");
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
      ? t("dialogs.cancel.choice_trial", { date: formatDate(trialEndsAt) ?? "" })
      : t("dialogs.cancel.choice_trial_until_end");
  }

  if (state === "past_due") {
    return t("dialogs.cancel.choice_past_due");
  }

  return t("dialogs.cancel.choice");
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
  const when =
    timing === "immediately"
      ? t("dialogs.pause.immediately")
      : state === "trialing"
        ? t("dialogs.pause.trial_end")
        : t("dialogs.pause.period_end");

  return `${when} ${t("dialogs.pause.after")}`;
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
    ? t("credit.covered", { total: total ?? "" })
    : t("credit.partial", { total: total ?? "", credit });
}

/**
 * What account credit is for.
 *
 * Paddle spends it on renewals and plan changes before charging the card,
 * and does not spend it on a new checkout, so it promises no more.
 */
export function accountCreditNote(): string {
  return t("current_plan.account_credit_note");
}

/**
 * The customer's credit, in each currency they hold it in.
 */
export function accountCreditAmount(balances: AccountCreditBalance[]): string {
  return list(balances.map((balance) => balance.amount));
}

/**
 * What resuming a paused subscription will do.
 *
 * Paddle starts a new billing period the moment a paused subscription
 * resumes, and bills it straight away, so the customer is told before
 * they are charged.
 */
export function resumeFromPauseMessage(): string {
  return t("dialogs.resume.message");
}
