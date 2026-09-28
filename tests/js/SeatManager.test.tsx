import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it } from "vitest";

import { seat as seatFixture } from "./fixtures";
import SeatManager from "../../resources/js/Components/SeatManager";
import type { Seat } from "../../resources/js/types/portal";

const renderManager = (seat: Partial<Seat>) =>
  render(
    <SeatManager
      seat={seatFixture({ enabled: true, ...seat })}
      busy={false}
      onUpdate={() => {}}
    />
  );

describe("SeatManager", () => {
  it("stops at the maximum the server allows", async () => {
    renderManager({ count: 2, max: 3 });

    const add = screen.getByRole("button", { name: "Add one seat" });

    await userEvent.click(add);

    expect(screen.getByText("3", { selector: "[aria-live]" })).toBeInTheDocument();
    expect(add).toBeDisabled();
  });

  it("offers more than a hundred when the server allows it", async () => {
    renderManager({ count: 100, max: 250 });

    expect(screen.getByRole("button", { name: "Add one seat" })).toBeEnabled();
  });

  it("never goes below one", () => {
    renderManager({ count: 1, max: 10 });

    expect(screen.getByRole("button", { name: "Remove one seat" })).toBeDisabled();
  });
});
