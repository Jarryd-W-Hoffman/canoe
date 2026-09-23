import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it, vi } from "vitest";

import PlanCard from "../../resources/js/Components/PlanCard";

const plan = (overrides = {}) => ({
  name: "Pro",
  interval: "monthly",
  shortDescription: "For growing teams",
  features: ["Unlimited projects"],
  unavailableFeatures: ["Priority support"],
  incentive: null,
  trial: null,
  price: "$29.00",
  ...overrides,
});

const seat = { enabled: false, count: 1, label: "seat" };

const renderCard = (props = {}) =>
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
    renderCard({ seat: { enabled: true, count: 3, label: "member" } });

    expect(screen.getByText("/ members / month")).toBeInTheDocument();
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
