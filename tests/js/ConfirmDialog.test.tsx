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

describe("ConfirmDialog focus", () => {
  /** The page as it is before the dialog opens, with the button that opens it. */
  function Page({ open, onClose = () => {} }: { open: boolean; onClose?: () => void }) {
    return (
      <>
        <button type="button">Cancel subscription</button>
        <ConfirmDialog
          open={open}
          title="Cancel subscription?"
          confirmLabel="Yes, cancel"
          onConfirm={() => {}}
          onClose={onClose}
        >
          <p>You will keep access until the end of the period.</p>
        </ConfirmDialog>
      </>
    );
  }

  const opened = async () => {
    const view = render(<Page open={false} />);

    screen.getByRole("button", { name: "Cancel subscription" }).focus();

    view.rerender(<Page open />);

    await screen.findByRole("dialog");

    return view;
  };

  it("is named and described by what it shows", async () => {
    await opened();

    const dialog = screen.getByRole("dialog", { name: "Cancel subscription?" });

    expect(dialog).toHaveAccessibleDescription("You will keep access until the end of the period.");
  });

  it("moves focus to the button that backs out when it opens", async () => {
    await opened();

    expect(screen.getByRole("button", { name: "Keep plan" })).toHaveFocus();
  });

  it("keeps focus inside while it is open", async () => {
    const user = userEvent.setup();

    await opened();

    const keep = screen.getByRole("button", { name: "Keep plan" });
    const confirm = screen.getByRole("button", { name: "Yes, cancel" });

    await user.tab();
    expect(confirm).toHaveFocus();

    await user.tab();
    expect(keep).toHaveFocus();

    await user.tab({ shift: true });
    expect(confirm).toHaveFocus();
  });

  it("gives focus back to what opened it when it closes", async () => {
    const view = await opened();

    view.rerender(<Page open={false} />);

    expect(screen.getByRole("button", { name: "Cancel subscription" })).toHaveFocus();
  });

  it("leaves focus where it is when the page re-renders", async () => {
    const user = userEvent.setup();

    const view = await opened();

    await user.tab();

    // The portal passes a new close handler on every render.
    view.rerender(<Page open onClose={() => {}} />);

    expect(screen.getByRole("button", { name: "Yes, cancel" })).toHaveFocus();
  });
});
