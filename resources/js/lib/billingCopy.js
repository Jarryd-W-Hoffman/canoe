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
