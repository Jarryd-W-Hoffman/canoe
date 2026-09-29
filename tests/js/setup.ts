import "@testing-library/jest-dom/vitest";
import { cleanup } from "@testing-library/react";
import { afterEach, beforeEach, vi } from "vitest";

import { english } from "./fixtures";
import { setTranslations } from "../../resources/js/lib/i18n";

// The portal says what the server sends it, which in English is
// lang/en/portal.php.
beforeEach(() => setTranslations(english, "en-US"));

// Paddle.js is loaded by the root template in a real page.
beforeEach(() => {
  window.Paddle = { Checkout: { open: vi.fn() }, Initialize: vi.fn() };
});

afterEach(() => cleanup());
