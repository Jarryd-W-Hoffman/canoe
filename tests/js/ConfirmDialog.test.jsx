import { act, render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

import ConfirmDialog from "../../resources/js/Components/ConfirmDialog";

const DURATION = 200;

const renderDialog = (props = {}) =>
  render(
    <ConfirmDialog
      open
      title="Cancel subscription?"
      confirmLabel="Cancel subscription"
      onConfirm={() => {}}
      onClose={() => {}}
      {...props}
    >
      <p>You will keep access until the end of the period.</p>
    </ConfirmDialog>
  );

/** Let the two animation frames that trigger the entry transition run. */
const settle = async () => {
  await act(async () => {
    vi.advanceTimersByTime(50);
  });
};

const panel = () => screen.getByRole("dialog").lastChild;

describe("ConfirmDialog", () => {
  beforeEach(() => {
    vi.useFakeTimers({
      toFake: [
        "setTimeout",
        "clearTimeout",
        "requestAnimationFrame",
        "cancelAnimationFrame",
      ],
    });
  });

  afterEach(() => vi.useRealTimers());

  it("renders nothing when it has never been opened", () => {
    const { container } = renderDialog({ open: false });

    expect(container).toBeEmptyDOMElement();
  });

  it("starts hidden so there is something to transition from", () => {
    renderDialog();

    expect(panel()).toHaveClass("opacity-0");
  });

  it("transitions into view once the browser has painted", async () => {
    renderDialog();

    await settle();

    expect(panel()).toHaveClass("opacity-100");
    expect(panel()).not.toHaveClass("opacity-0");
  });

  it("stays in the DOM while it fades back out", async () => {
    const { rerender } = renderDialog();

    await settle();

    rerender(
      <ConfirmDialog
        open={false}
        title="Cancel subscription?"
        confirmLabel="Cancel subscription"
        onConfirm={() => {}}
        onClose={() => {}}
      >
        <p>You will keep access until the end of the period.</p>
      </ConfirmDialog>
    );

    // Still present, but on its way out.
    expect(screen.getByRole("dialog")).toBeInTheDocument();
    expect(panel()).toHaveClass("opacity-0");
  });

  it("leaves the DOM once the transition has finished", async () => {
    const { rerender } = renderDialog();

    await settle();

    rerender(
      <ConfirmDialog
        open={false}
        title="Cancel subscription?"
        confirmLabel="Cancel subscription"
        onConfirm={() => {}}
        onClose={() => {}}
      >
        <p>You will keep access until the end of the period.</p>
      </ConfirmDialog>
    );

    await act(async () => {
      vi.advanceTimersByTime(DURATION + 20);
    });

    expect(screen.queryByRole("dialog")).not.toBeInTheDocument();
  });

  it("honours a reduced motion preference", async () => {
    renderDialog();

    await settle();

    expect(panel()).toHaveClass("motion-reduce:transition-none");
  });

  it("closes on Escape", async () => {
    const onClose = vi.fn();

    renderDialog({ onClose });

    await settle();

    await act(async () => {
      document.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));
    });

    expect(onClose).toHaveBeenCalled();
  });

  it("stops listening for Escape once it is closed", async () => {
    const onClose = vi.fn();

    const { rerender } = renderDialog({ onClose });

    await settle();

    rerender(
      <ConfirmDialog
        open={false}
        title="Cancel subscription?"
        confirmLabel="Cancel subscription"
        onConfirm={() => {}}
        onClose={onClose}
      />
    );

    await act(async () => {
      document.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));
    });

    expect(onClose).not.toHaveBeenCalled();
  });
});

describe("ConfirmDialog actions", () => {
  const settleReal = async () =>
    new Promise((resolve) => setTimeout(resolve, 60));

  it("offers a single action by default", async () => {
    render(
      <ConfirmDialog
        open
        title="Cancel subscription?"
        confirmLabel="Cancel subscription"
        onConfirm={() => {}}
        onClose={() => {}}
      />
    );

    await settleReal();

    expect(screen.getByRole("button", { name: "Cancel subscription" })).toBeInTheDocument();
    expect(screen.queryByRole("button", { name: "Cancel now" })).not.toBeInTheDocument();
  });

  it("offers each action it is given", async () => {
    const now = vi.fn();
    const later = vi.fn();

    render(
      <ConfirmDialog
        open
        title="Cancel subscription?"
        confirmLabel="unused"
        actions={[
          { label: "At period end", onClick: later },
          { label: "Cancel now", variant: "danger", onClick: now },
        ]}
        onConfirm={() => {}}
        onClose={() => {}}
      />
    );

    await settleReal();

    await userEvent.click(screen.getByRole("button", { name: "Cancel now" }));

    expect(now).toHaveBeenCalled();
    expect(later).not.toHaveBeenCalled();
    expect(screen.queryByRole("button", { name: "unused" })).not.toBeInTheDocument();
  });
});
