import "@testing-library/jest-dom/vitest";
import { cleanup } from "@testing-library/react";
import { afterEach, vi } from "vitest";

// The components use Inertia's Link and router; the tests care about what
// is rendered and which visits are requested, not about Inertia itself.
vi.mock("@inertiajs/react", () => ({
  Link: ({ children, href, ...props }) => (
    <a href={href} {...props}>
      {children}
    </a>
  ),
  router: { reload: vi.fn(), visit: vi.fn() },
  usePage: () => ({ props: { brand: {}, appName: "Acme", flash: {} } }),
}));

afterEach(() => cleanup());
