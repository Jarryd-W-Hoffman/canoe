import type { PaddleEvent, PaddleGlobal } from "./paddle";
import type { SharedProps } from "./portal";

declare global {
  interface Window {
    /** Set by Paddle.js once it has loaded; see lib/api.ts waitForPaddle(). */
    Paddle?: PaddleGlobal;
  }

  interface WindowEventMap {
    /** Paddle's event callback, forwarded by the root template. */
    "paddle-event": CustomEvent<PaddleEvent | undefined>;
  }
}

declare module "@inertiajs/core" {
  export interface InertiaConfig {
    sharedPageProps: SharedProps;
  }
}
