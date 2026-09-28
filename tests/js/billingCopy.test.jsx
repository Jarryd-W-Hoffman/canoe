import { describe, expect, it } from "vitest";

import { prorationNotice, prorationSummary } from "../../resources/js/lib/billingCopy";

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
