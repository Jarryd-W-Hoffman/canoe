import { createInertiaApp } from "@inertiajs/react";
import { createRoot } from "react-dom/client";

import Portal from "./Pages/Portal";

const pages: Record<string, typeof Portal> = { Portal };

void createInertiaApp({
  progress: { color: "var(--billkit-brand)" },
  resolve: (name) => {
    const page = pages[name];

    if (!page) {
      throw new Error(`BillKit has no page named [${name}].`);
    }

    return page;
  },
  setup({ el, App, props }) {
    createRoot(el).render(<App {...props} />);
  },
});
