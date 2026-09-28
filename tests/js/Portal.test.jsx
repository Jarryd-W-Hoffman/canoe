import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it, vi } from "vitest";

// The page is rendered on its own here, without an Inertia app around it:
// the smoke test covers the real client against a real server render.
vi.mock("@inertiajs/react", () => ({
  usePage: () => ({ props: { brand: {}, appName: "Acme", flash: {} } }),
  Deferred: ({ children }) => children,
  router: { reload: vi.fn() },
}));

const { default: Portal } = await import("../../resources/js/Pages/Portal");

const starter = {
  name: "Starter",
  interval: "monthly",
  shortDescription: null,
  features: [],
  unavailableFeatures: [],
  incentive: null,
  trial: null,
  price: "$19.00",
};

const renderPortal = (overrides = {}) =>
  render(
    <Portal
      state="active"
      subscribed
      currentPlan={starter}
      currentInterval="monthly"
      defaultInterval="monthly"
      plans={{ monthly: [starter], yearly: [] }}
      trial={{ onTrial: false, endsAt: null }}
      customer={{ cancelsAt: null, pausedAt: null }}
      cancellation={{ policy: "end_of_period", timings: ["end_of_period"] }}
      proration="prorated_immediately"
      seat={{ enabled: false, count: 1, label: "seat", max: 100 }}
      invoices={{ data: [], links: [] }}
      paymentMethod={null}
      nextPayment={null}
      lastPayment={null}
      pendingCheckoutId={null}
      routes={{}}
      dashboardUrl="/dashboard"
      termsUrl={null}
      privacyUrl={null}
      {...overrides}
    />
  );

describe("Portal", () => {
  it("describes plan changes by the proration the server applies", () => {
    renderPortal({ proration: "do_not_bill" });

    expect(screen.getByText(/new price applies from your next renewal/)).toBeInTheDocument();
    expect(screen.queryByText(/prorate/)).not.toBeInTheDocument();
  });
});
