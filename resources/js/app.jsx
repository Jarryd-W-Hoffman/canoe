import { createInertiaApp } from "@inertiajs/react";
import { createRoot } from "react-dom/client";

import Portal from "./Pages/Portal";

const pages = { Portal };

createInertiaApp({
  progress: { color: "var(--payable-brand)" },
  resolve: (name) => {
    const page = pages[name];

    if (!page) {
      throw new Error(`Payable has no page named [${name}].`);
    }

    return page;
  },
  setup({ el, App, props }) {
    createRoot(el).render(<App {...props} />);
  },
});
