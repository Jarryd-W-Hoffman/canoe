import { formatDate } from "./format";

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
export function prorationSummary(proration) {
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
export function prorationNotice(proration) {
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
export function cancellationMessage({ state, timing, trialEndsAt }) {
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
export function cancellationChoiceMessage({ state, trialEndsAt }) {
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
