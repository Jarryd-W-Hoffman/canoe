import { describe, expect, it } from "vitest";

import {
  cancellationChoiceMessage,
  cancellationMessage,
  prorationNotice,
  prorationSummary,
} from "../../resources/js/lib/billingCopy";

const PRORATIONS = [
  "prorated_immediately",
  "prorated_next_billing_period",
  "full_immediately",
  "full_next_billing_period",
  "do_not_bill",
];

describe("prorationSummary and prorationNotice", () => {
  it("only promises proration when the change is prorated", () => {
    for (const proration of PRORATIONS) {
      const promisesProration = /prorat/i.test(
        prorationSummary(proration) + prorationNotice(proration)
      );

      expect(promisesProration, proration).toBe(proration.startsWith("prorated"));
    }
  });

  it("only promises an immediate charge when the change is billed immediately", () => {
    for (const proration of PRORATIONS) {
      expect(/immediately/.test(prorationNotice(proration)), proration).toBe(
        proration.endsWith("_immediately")
      );
    }
  });

  it("tells the customer a change they will not be billed for is free", () => {
    expect(prorationNotice("do_not_bill")).toMatch(/will not be charged/);
  });
});

describe("cancellationMessage", () => {
  it("does not end a trial immediately when it is canceled at period end", () => {
    const message = cancellationMessage({
      state: "trialing",
      timing: "end_of_period",
      trialEndsAt: "2026-10-05 12:00:00",
    });

    expect(message).toMatch(/will continue until/);
    expect(message).not.toMatch(/immediately/);
  });

  it("ends a trial immediately when that is what the customer chose", () => {
    expect(
      cancellationMessage({ state: "trialing", timing: "immediately" })
    ).toMatch(/end immediately/);
  });

  it("does not tell a past-due customer they have paid for their period", () => {
    const message = cancellationMessage({ state: "past_due", timing: "end_of_period" });

    expect(message).not.toMatch(/paid|keep access/);
  });

  it("keeps a paying customer's access to the end of their period", () => {
    expect(
      cancellationMessage({ state: "active", timing: "end_of_period" })
    ).toMatch(/keep access until the end of your current billing period/);
  });
});

describe("cancellationChoiceMessage", () => {
  it("offers a trialing customer the rest of their trial, not a paid period", () => {
    const message = cancellationChoiceMessage({
      state: "trialing",
      trialEndsAt: "2026-10-05 12:00:00",
    });

    expect(message).toMatch(/keep it until/);
    expect(message).not.toMatch(/paid for/);
  });

  it("does not tell a past-due customer they have paid for their period", () => {
    expect(cancellationChoiceMessage({ state: "past_due" })).not.toMatch(/paid/);
  });
});
