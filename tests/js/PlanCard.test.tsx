import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it, vi } from "vitest";

import type { ComponentProps } from "react";

import * as fixtures from "./fixtures";
import PlanCard from "../../resources/js/Components/PlanCard";
import type { Plan } from "../../resources/js/types/portal";

const plan = (overrides: Partial<Plan> = {}) =>
  fixtures.plan({
    shortDescription: "For growing teams",
    features: ["Unlimited projects"],
    unavailableFeatures: ["Priority support"],
    ...overrides,
  });

const seat = fixtures.seat();

const renderCard = (props: Partial<ComponentProps<typeof PlanCard>> = {}) =>
  render(
    <PlanCard
      plan={plan()}
      seat={seat}
      subscribed={false}
      pastDue={false}
      isCurrent={false}
      busy={false}
      onSelect={() => {}}
      {...props}
    />
  );

describe("PlanCard", () => {
  it("invites an unsubscribed customer to subscribe", () => {
    renderCard();

    expect(screen.getByRole("button")).toHaveTextContent("Subscribe");
  });

  it("tells a screen reader which features the plan leaves out", () => {
    renderCard();

    // The strike-through and the cross are only visible.
    expect(screen.getByText("Priority support").closest("span")).toHaveTextContent(
      "Not included: Priority support"
    );
    expect(screen.getByText("Unlimited projects")).not.toHaveTextContent("Not included");
  });

  it("says which plan its button is for", () => {
    renderCard({ plan: plan({ name: "Pro" }) });

    expect(screen.getByRole("button", { name: "Subscribe" })).toHaveAccessibleDescription("Pro");
  });

  it("offers no checkout while a payment is being confirmed", async () => {
    const onSelect = vi.fn();

    renderCard({ confirming: true, onSelect });

    const button = screen.getByRole("button");

    expect(button).toHaveTextContent("Confirming payment");
    expect(button).toBeDisabled();

    await userEvent.click(button);

    expect(onSelect).not.toHaveBeenCalled();
  });

  it("offers a plan change to a subscribed customer", () => {
    renderCard({ subscribed: true });

    expect(screen.getByRole("button")).toHaveTextContent("Change plan");
  });

  it("locks the button on the plan the customer is already on", () => {
    renderCard({ isCurrent: true, subscribed: true });

    expect(screen.getByRole("button")).toBeDisabled();
    expect(screen.getByText("Current")).toBeInTheDocument();
  });

  it("sends a past-due customer to their payment method instead", () => {
    renderCard({ subscribed: true, isCurrent: true, pastDue: true });

    const button = screen.getByRole("button");

    expect(button).toHaveTextContent("Update payment method");
    expect(button).toBeEnabled();
  });

  it("strikes through the features a plan does not include", () => {
    renderCard();

    expect(screen.getByText("Priority support")).toHaveClass("line-through");
    expect(screen.getByText("Unlimited projects")).not.toHaveClass("line-through");
  });

  it("prices per seat when the billable is billed per seat", () => {
    renderCard({
      plan: plan({ rawTotal: 2900, currency: "USD" }),
      seat: fixtures.seat({ enabled: true, count: 3, label: "member", plural: "members" }),
    });

    // The previewed price is one seat's; three members cost three times it.
    expect(screen.getByText("per member / month", { exact: false })).toBeInTheDocument();
    expect(screen.getByText(/\$87\.00 \/ month for 3 members/)).toBeInTheDocument();
  });

  it("prices a plan per seat when the plan says so, whatever the billable", () => {
    renderCard({
      plan: plan({ rawTotal: 2900, currency: "USD", perSeat: true }),
      seat: fixtures.seat({ enabled: false, count: 3, label: "member", plural: "members" }),
    });

    expect(screen.getByText("per member / month", { exact: false })).toBeInTheDocument();
  });

  it("prices a plan flat when the plan says so, whatever the billable", () => {
    renderCard({
      plan: plan({ rawTotal: 2900, currency: "USD", perSeat: false }),
      seat: fixtures.seat({ enabled: true, count: 3, label: "member", plural: "members" }),
    });

    expect(screen.queryByText("per member", { exact: false })).not.toBeInTheDocument();
    expect(screen.queryByText(/for 3 members/)).not.toBeInTheDocument();
  });

  it("shows no total for a single seat", () => {
    renderCard({
      plan: plan({ rawTotal: 2900, currency: "USD" }),
      seat: fixtures.seat({ enabled: true, count: 1, label: "member", plural: "members" }),
    });

    expect(screen.queryByText(/for 1 member/)).not.toBeInTheDocument();
  });

  it("prices a currency without cents by its own units", () => {
    renderCard({
      plan: plan({ price: "¥1,000", rawTotal: 1000, currency: "JPY" }),
      seat: fixtures.seat({ enabled: true, count: 2, label: "member", plural: "members" }),
    });

    expect(screen.getByText(/2,000 \/ month for 2 members/)).toBeInTheDocument();
  });

  it("says so when Paddle did not return a price", () => {
    renderCard({ plan: plan({ price: null }) });

    expect(screen.getByText("Price unavailable")).toBeInTheDocument();
  });

  it("passes the plan to the select handler", async () => {
    const onSelect = vi.fn();

    renderCard({ onSelect });

    await userEvent.click(screen.getByRole("button"));

    expect(onSelect).toHaveBeenCalledWith(expect.objectContaining({ name: "Pro" }));
  });
});
