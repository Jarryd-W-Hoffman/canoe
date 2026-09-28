/**
 * The slice of Paddle.js the portal uses.
 *
 * Paddle.js is loaded from Paddle's CDN by the root template rather than
 * bundled, so it brings no types of its own. Only what the portal calls is
 * described here.
 */

/**
 * The options Paddle.Checkout.open() is called with. The server builds
 * these (BillKit\Services\CheckoutService::sessionFor()), so the client
 * passes them through untouched.
 */
export type PaddleCheckoutOptions = Record<string, unknown>;

export interface PaddleGlobal {
  Checkout: {
    open(options: PaddleCheckoutOptions): void;
  };
  Initialize?: (options: Record<string, unknown>) => void;
}

/**
 * What Paddle passes its event callback, which the root template forwards
 * as a "paddle-event" on window.
 *
 * Paddle's payload differs by event: an object on most, a bare string on
 * some failures, and nothing at all when the overlay closes.
 */
export interface PaddleEvent {
  name?: string;
  data?: unknown;
}

/** What "checkout.completed" carries, as far as the portal reads it. */
export interface CompletedCheckout {
  id?: string | number;
  transaction_id?: string | number;
}
