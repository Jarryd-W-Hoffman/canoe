import { defineConfig } from "vitest/config";

export default defineConfig({
  test: {
    environment: "jsdom",
    include: ["tests/js/**/*.test.{ts,tsx}"],
    setupFiles: ["tests/js/setup.ts"],
    globals: true,
    // Put back anything a test stubs with vi.stubGlobal(), such as fetch.
    unstubGlobals: true,
    server: {
      deps: {
        // Inertia's router is a module-level singleton. Inlined, it is
        // rebuilt by vi.resetModules(), so each smoke test mounts the portal
        // on a fresh router rather than one that has already seen a page.
        inline: [/@inertiajs\//],
      },
    },
  },
});
