import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import type { ComponentProps, ReactNode } from "react";
import { beforeEach, describe, expect, it, vi } from "vitest";

import { paginator, plan, routes, seat, sentTo, stubFetch } from "./fixtures";
import type { SharedProps } from "../../resources/js/types/portal";

// The page's shared props, which a test may change before rendering.
const shared = vi.hoisted(() => ({ props: {} as Partial<SharedProps> }));

// The page is rendered on its own here, without an Inertia app around it:
// the smoke test covers the real client against a real server render.
vi.mock("@inertiajs/react", () => ({
  usePage: () => ({ props: shared.props }),
  Deferred: ({ children }: { children: ReactNode }) => children,
  router: { reload: vi.fn() },
}));

const { default: Portal } = await import("../../resources/js/Pages/Portal");

const starter = plan({ name: "Starter", price: "$19.00" });

const renderPortal = (overrides: Partial<ComponentProps<typeof Portal>> = {}) =>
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
      pausing="off"
      seat={seat()}
      invoices={paginator()}
      nextPayment={null}
      lastPayment={null}
      pendingCheckoutId={null}
      paddle={{ environment: "sandbox", token: null }}
      routes={routes()}
      dashboardUrl="/dashboard"
      termsUrl={null}
      privacyUrl={null}
      brandColor="#10b981"
      brandLogo={null}
      {...overrides}
    />
  );

beforeEach(() => {
  shared.props = { appName: "Acme", flash: { error: null } };
});

describe("Portal", () => {
  it("offers a way back to the application instead of a breadcrumb", () => {
    renderPortal();

    expect(screen.getByRole("link", { name: "Return to application" })).toHaveAttribute(
      "href",
      "/dashboard"
    );
    expect(screen.queryByText("Dashboard")).not.toBeInTheDocument();
  });

  it("lets a customer whose payment failed cancel", () => {
    renderPortal({ state: "past_due" });

    expect(screen.getByRole("button", { name: "Cancel subscription" })).toBeInTheDocument();
  });

  it("tells a trialing customer canceling at period end that the trial runs on", async () => {
    renderPortal({
      state: "trialing",
      trial: { onTrial: true, endsAt: "2026-10-05 12:00:00" },
    });

    await userEvent.click(screen.getByRole("button", { name: "Cancel subscription" }));

    const dialog = screen.getByRole("dialog");

    expect(dialog).toHaveTextContent(/free trial will continue until/);
    expect(dialog).not.toHaveTextContent(/end immediately/);
  });

  it("describes plan changes by the proration the server applies", () => {
    renderPortal({ proration: "do_not_bill" });

    expect(screen.getByText(/new price applies from your next renewal/)).toBeInTheDocument();
    expect(screen.queryByText(/prorate/)).not.toBeInTheDocument();
  });

  it("explains a next payment that account credit pays for", () => {
    renderPortal({
      nextPayment: {
        amount: "$0.00",
        total: "$69.00",
        credit: "$69.00",
        coveredByCredit: true,
        currency: "USD",
        date: "2026-10-28T06:30:02.562Z",
      },
    });

    expect(screen.getByText(/Next payment:/)).toHaveTextContent("$0.00");
    expect(screen.getByText("Your $69.00 renewal is covered by your account credit.")).toBeInTheDocument();
  });

  it("sells no second subscription while the first payment is confirmed", () => {
    vi.useFakeTimers();

    renderPortal({
      state: "pending",
      subscribed: false,
      currentPlan: null,
      pendingCheckoutId: "chk_paid",
    });

    expect(screen.getByText(/We are confirming your payment/)).toBeInTheDocument();
    expect(screen.queryByRole("button", { name: "Subscribe" })).not.toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Confirming payment" })).toBeDisabled();

    vi.useRealTimers();
  });

  describe("account credit", () => {
    it("shows the credit the customer has, and what it is for", () => {
      renderPortal({ accountCredit: [{ amount: "$5,689.95", currency: "USD" }] });

      expect(screen.getByText(/Account credit:/)).toHaveTextContent("$5,689.95");
      expect(
        screen.getByText("Used toward your renewals and plan changes before your card is charged.")
      ).toBeInTheDocument();
    });

    it("shows credit held in more than one currency", () => {
      renderPortal({
        accountCredit: [
          { amount: "$10.00", currency: "USD" },
          { amount: "€25.00", currency: "EUR" },
        ],
      });

      expect(screen.getByText(/Account credit:/)).toHaveTextContent("$10.00 and €25.00");
    });

    it("shows credit to a customer without a subscription", () => {
      renderPortal({
        state: "none",
        subscribed: false,
        currentPlan: null,
        accountCredit: [{ amount: "$5,689.95", currency: "USD" }],
      });

      expect(screen.getByText(/Account credit:/)).toBeInTheDocument();
    });

    it("shows nothing when there is no credit", () => {
      renderPortal({ accountCredit: null });

      expect(screen.queryByText(/Account credit/)).not.toBeInTheDocument();
    });
  });

  describe("choosing seats", () => {
    const perSeat = seat({ enabled: true, label: "user", plural: "users", max: 5 });

    it("lets a new subscriber choose how many seats to buy", async () => {
      const fetchMock = stubFetch({ checkout: { items: [] } });

      renderPortal({
        state: "none",
        subscribed: false,
        currentPlan: null,
        seat: perSeat,
        routes: routes({ subscribe: "/billing/user/1/subscription" }),
      });

      await userEvent.click(screen.getByRole("button", { name: "Add one user" }));
      await userEvent.click(screen.getByRole("button", { name: "Add one user" }));
      await userEvent.click(screen.getByRole("button", { name: "Subscribe" }));

      expect(sentTo(fetchMock, "/billing/user/1/subscription").seats).toBe(3);
    });

    it("offers seats for the plans billed per seat, and checks the others out with one", async () => {
      const fetchMock = stubFetch({ checkout: { items: [] } });

      const flat = plan({ ...starter, name: "Starter", perSeat: false });
      const team = plan({ ...starter, name: "Team", perSeat: true });

      renderPortal({
        state: "none",
        subscribed: false,
        currentPlan: null,
        seat: seat({ label: "user", plural: "users", max: 5 }),
        plans: { monthly: [flat, team], yearly: [] },
        routes: routes({ subscribe: "/billing/user/1/subscription" }),
      });

      expect(screen.getByText(/Only plans priced per user are billed for each one/)).toBeInTheDocument();

      await userEvent.click(screen.getByRole("button", { name: "Add one user" }));
      await userEvent.click(screen.getByRole("button", { name: "Add one user" }));

      const [subscribeFlat] = screen.getAllByRole("button", { name: "Subscribe" });

      await userEvent.click(subscribeFlat!);

      expect(sentTo(fetchMock, "/billing/user/1/subscription")).toMatchObject({ plan: "Starter", seats: 1 });
    });

    it("offers no seat choice when seats are not billed", () => {
      renderPortal({ state: "none", subscribed: false, currentPlan: null });

      expect(screen.queryByText(/How many/)).not.toBeInTheDocument();
    });

    it("leaves a subscriber's seats to the seat manager", () => {
      renderPortal({ seat: perSeat });

      expect(screen.queryByText(/How many/)).not.toBeInTheDocument();
      expect(screen.getByRole("heading", { name: "Manage seats" })).toBeInTheDocument();
    });
  });

  describe("pausing", () => {
    it("offers no pause when the application does not", () => {
      renderPortal({ pausing: "off" });

      expect(screen.queryByRole("button", { name: "Pause subscription" })).not.toBeInTheDocument();
    });

    it("offers a pause, and says when it takes effect", async () => {
      renderPortal({ pausing: "end_of_period" });

      await userEvent.click(screen.getByRole("button", { name: "Pause subscription" }));

      expect(screen.getByRole("dialog", { name: "Pause subscription?" })).toHaveTextContent(
        /pause at the end of your current billing period/
      );
    });

    it("does not offer a pause to a customer whose payment failed", () => {
      renderPortal({ pausing: "end_of_period", state: "past_due" });

      expect(screen.queryByRole("button", { name: "Pause subscription" })).not.toBeInTheDocument();
    });

    it("warns before resuming a paused subscription that it charges straight away", async () => {
      renderPortal({ state: "paused", customer: { cancelsAt: null, pausedAt: "2026-09-01 00:00:00" } });

      await userEvent.click(screen.getByRole("button", { name: "Resume subscription" }));

      expect(screen.getByRole("dialog", { name: "Resume subscription?" })).toHaveTextContent(
        /charged for it straight away/
      );
    });

    it("calls off a scheduled pause without asking, since it charges nothing", async () => {
      const fetchMock = stubFetch();

      renderPortal({
        state: "onPausedGracePeriod",
        routes: routes({ resume: "/billing/user/1/subscription/resume" }),
        customer: { cancelsAt: null, pausedAt: "2026-10-28 01:46:17" },
      });

      await userEvent.click(screen.getByRole("button", { name: "Resume subscription" }));

      expect(screen.queryByRole("dialog")).not.toBeInTheDocument();
      expect(fetchMock).toHaveBeenCalledWith("/billing/user/1/subscription/resume", expect.anything());
    });

    it("says when a scheduled pause starts, and lets the customer call it off", () => {
      renderPortal({
        pausing: "end_of_period",
        state: "onPausedGracePeriod",
        customer: { cancelsAt: null, pausedAt: "2026-10-28 01:46:17" },
      });

      expect(screen.getByText(/Your subscription will pause on/)).toBeInTheDocument();
      expect(screen.getByRole("button", { name: "Resume subscription" })).toBeInTheDocument();
      expect(screen.queryByRole("button", { name: "Pause subscription" })).not.toBeInTheDocument();
    });
  });

  describe("header branding", () => {
    const withBrand = (
      display: SharedProps["brand"]["display"],
      logo = "/logo.svg",
      logoDark: string | null = null
    ) => {
      shared.props.brand = { color: "#10b981", logo, logoDark, display };

      renderPortal();

      return screen.getByRole("banner");
    };

    it("shows the logo and the name", () => {
      const header = withBrand("both");

      expect(header.querySelector('img[src="/logo.svg"]')).toBeInTheDocument();
      expect(header).toHaveTextContent("Acme");
    });

    it("shows the logo alone, named for screen readers", () => {
      const header = withBrand("logo");

      expect(screen.getByRole("img", { name: "Acme" })).toHaveAttribute("src", "/logo.svg");
      expect(header).not.toHaveTextContent("Acme");
    });

    it("swaps in the dark logo when the system is dark", () => {
      const header = withBrand("both", "/logo.svg", "/logo-dark.svg");

      expect(
        header.querySelector('source[media="(prefers-color-scheme: dark)"]')
      ).toHaveAttribute("srcset", "/logo-dark.svg");
    });

    it("has no dark logo to swap in unless one is configured", () => {
      const header = withBrand("both");

      expect(header.querySelector("source")).not.toBeInTheDocument();
    });

    it("shows the name alone", () => {
      const header = withBrand("name");

      expect(header.querySelector("img")).not.toBeInTheDocument();
      expect(header).toHaveTextContent("Acme");
    });
  });
});
