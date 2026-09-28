import "@testing-library/jest-dom/vitest";
import { cleanup } from "@testing-library/react";
import { afterEach, beforeEach, vi } from "vitest";

// Paddle.js is loaded by the root template in a real page.
beforeEach(() => {
  window.Paddle = { Checkout: { open: vi.fn() }, Initialize: vi.fn() };
});

afterEach(() => cleanup());
