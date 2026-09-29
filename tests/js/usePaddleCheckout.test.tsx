import { act, renderHook, waitFor } from "@testing-library/react";
import { router } from "@inertiajs/react";
import type { AnchorHTMLAttributes } from "react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type { Mock } from "vitest";

import { stubFetch } from "./fixtures";

// Component tests care about what is rendered and which visits are asked
// for, not about Inertia itself. The smoke test uses the real thing.
vi.mock("@inertiajs/react", () => ({
  Link: ({ children, href, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
    <a href={href} {...props}>
      {children}
    </a>
  ),
  router: { reload: vi.fn(), visit: vi.fn(), get: vi.fn() },
  usePage: () => ({ props: { brand: {}, appName: "Acme", flash: {} } }),
}));

import { usePaddleCheckout } from "../../resources/js/lib/usePaddleCheckout";

/** Fire a Paddle event exactly as the root template forwards it. */
const paddle = async (name: string, data?: unknown) =>
  act(async () => {
    window.dispatchEvent(
      new CustomEvent("paddle-event", { detail: { name, data } })
    );

    // Let the listener's own awaits settle.
    await Promise.resolve();
  });

const setup = (overrides: Partial<Parameters<typeof usePaddleCheckout>[0]> = {}) =>
  renderHook(() =>
    usePaddleCheckout({
      routes: {
        status: "/billing/team/7/status",
        pendingCheckout: "/billing/team/7/pending-checkout",
      },
      initiallyPending: false,
      onError: () => {},
      ...overrides,
    })
  );

describe("usePaddleCheckout", () => {
  let fetchMock: Mock<typeof fetch>;

  beforeEach(() => {
    router.reload = vi.fn();
    fetchMock = stubFetch();
  });

  afterEach(() => vi.restoreAllMocks());

  describe("the checkout's appearance", () => {
    const opened = () => (window.Paddle!.Checkout.open as Mock).mock.calls[0]![0];

    const prefersDark = (dark: boolean) =>
      vi.stubGlobal("matchMedia", (query: string) => ({ matches: dark, media: query }));

    afterEach(() => vi.unstubAllGlobals());

    it("opens dark for a customer whose system is dark", async () => {
      prefersDark(true);

      const { result } = setup();

      await act(() => result.current.open({ settings: { locale: "en" }, items: [] }));

      expect(opened()).toEqual({ settings: { locale: "en", theme: "dark" }, items: [] });
    });

    it("opens light otherwise", async () => {
      prefersDark(false);

      const { result } = setup();

      await act(() => result.current.open({}));

      expect(opened()).toEqual({ settings: { theme: "light" } });
    });

    it("keeps a theme the server chose", async () => {
      prefersDark(true);

      const { result } = setup();

      await act(() => result.current.open({ settings: { theme: "light" } }));

      expect(opened()).toEqual({ settings: { theme: "light" } });
    });
  });

  it("ignores a checkout the customer abandoned", async () => {
    setup();

    // Closed with nothing completed beforehand.
    await paddle("checkout.closed", {});

    expect(router.reload).not.toHaveBeenCalled();
    expect(fetchMock).not.toHaveBeenCalled();
  });

  it("waits for the overlay to close before reacting", async () => {
    setup();

    await paddle("checkout.completed", { id: "che_1" });

    expect(router.reload).not.toHaveBeenCalled();
    expect(fetchMock).not.toHaveBeenCalled();
  });

  it("refreshes only the payment method section after updating one", async () => {
    const { result } = setup();

    await act(async () => {
      await result.current.open({}, { isPaymentMethodUpdate: true });
    });

    await paddle("checkout.completed", { transaction_id: "txn_1" });
    await paddle("checkout.closed", {});

    expect(router.reload).toHaveBeenCalledWith({
      only: ["paymentMethod", "state", "subscribed"],
    });
  });

  it("records the checkout a new subscription came from", async () => {
    setup();

    await paddle("checkout.completed", { id: "che_9" });
    await paddle("checkout.closed", {});

    await waitFor(() =>
      expect(fetchMock).toHaveBeenCalledWith(
        "/billing/team/7/pending-checkout",
        expect.objectContaining({
          method: "POST",
          body: JSON.stringify({ checkout_id: "che_9" }),
        })
      )
    );
  });

  it("falls back to the transaction id when no checkout id is given", async () => {
    setup();

    await paddle("checkout.completed", { transaction_id: "txn_7" });
    await paddle("checkout.closed", {});

    await waitFor(() =>
      expect(fetchMock).toHaveBeenCalledWith(
        "/billing/team/7/pending-checkout",
        expect.objectContaining({
          body: JSON.stringify({ checkout_id: "txn_7" }),
        })
      )
    );
  });

  it("marks the portal pending once a subscription checkout completes", async () => {
    const { result } = setup();

    expect(result.current.pending).toBe(false);

    await paddle("checkout.completed", { id: "che_2" });
    await paddle("checkout.closed", {});

    await waitFor(() => expect(result.current.pending).toBe(true));
  });

  it("does not treat a payment method update as a new subscription", async () => {
    const { result } = setup();

    await act(async () => {
      await result.current.open({}, { isPaymentMethodUpdate: true });
    });

    await paddle("checkout.completed", { id: "che_3" });
    await paddle("checkout.closed", {});

    expect(fetchMock).not.toHaveBeenCalled();
  });

  it("forgets a completed checkout once it has acted on it", async () => {
    setup();

    await paddle("checkout.completed", { id: "che_4" });
    await paddle("checkout.closed", {});
    await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(1));

    // A second close with nothing completed must not replay the first.
    await paddle("checkout.closed", {});

    expect(fetchMock).toHaveBeenCalledTimes(1);
  });

  it("surfaces a checkout error the customer would otherwise never see", async () => {
    const onError = vi.fn();

    setup({ onError });

    await paddle("checkout.error", "Prefetch API error: 403");

    expect(onError).toHaveBeenCalledWith(
      expect.objectContaining({ message: "Prefetch API error: 403" })
    );
  });

  it("reads the wording out of an object shaped failure", async () => {
    const onError = vi.fn();

    setup({ onError });

    await paddle("checkout.failed", { message: "Your card was declined." });

    expect(onError).toHaveBeenCalledWith(
      expect.objectContaining({ message: "Your card was declined." })
    );
  });

  it("falls back to plain wording when Paddle gives none", async () => {
    const onError = vi.fn();

    setup({ onError });

    await paddle("checkout.payment.error", {});

    expect(onError).toHaveBeenCalledWith(
      expect.objectContaining({
        message: "Your payment could not be completed. Please try again.",
      })
    );
  });

  it("keeps a checkout warning from the customer and completes the checkout", async () => {
    const onError = vi.fn();
    const warn = vi.spyOn(console, "warn").mockImplementation(() => {});

    setup({ onError });

    // Paddle warns about the data a checkout was opened with, then carries
    // on; the customer can still pay.
    await paddle("checkout.warning", { code: "checkout_invalid_data" });
    await paddle("checkout.completed", { id: "chk_after_warning" });
    await paddle("checkout.closed");

    expect(onError).not.toHaveBeenCalled();
    expect(warn).toHaveBeenCalled();
    expect(fetchMock).toHaveBeenCalledWith(
      "/billing/team/7/pending-checkout",
      expect.objectContaining({ body: JSON.stringify({ checkout_id: "chk_after_warning" }) })
    );
  });

  it("does not treat a failed checkout as completed", async () => {
    const onError = vi.fn();

    setup({ onError });

    await paddle("checkout.completed", { id: "che_8" });
    await paddle("checkout.error", "Something went wrong");
    await paddle("checkout.closed", {});

    expect(fetchMock).not.toHaveBeenCalled();
    expect(router.reload).not.toHaveBeenCalled();
  });

  it("calls off the wait when polling finishes", async () => {
    vi.useFakeTimers();

    fetchMock = stubFetch({ pending: false, subscribed: true });

    const { result } = setup({ initiallyPending: true });

    expect(result.current.pending).toBe(true);

    await act(async () => {
      await vi.advanceTimersByTimeAsync(3500);
    });

    // The banner must not outlive the thing it was waiting for.
    expect(result.current.pending).toBe(false);
    expect(router.reload).toHaveBeenCalled();

    vi.useRealTimers();
  });

  it("stops listening once the portal unmounts", async () => {
    const { unmount } = setup();

    unmount();

    await paddle("checkout.completed", { id: "che_5" });
    await paddle("checkout.closed", {});

    expect(fetchMock).not.toHaveBeenCalled();
  });
});
