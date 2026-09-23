import { defineConfig } from "vitest/config";

export default defineConfig({
  test: {
    environment: "jsdom",
    include: ["tests/js/**/*.test.jsx"],
    setupFiles: ["tests/js/setup.jsx"],
    globals: true,
  },
});
