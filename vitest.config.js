import { defineConfig } from "vitest/config";

export default defineConfig({
  test: {
    environment: "jsdom",
    include: ["tests/js/**/*.test.jsx"],
    setupFiles: ["tests/js/setup.jsx"],
    globals: true,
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
