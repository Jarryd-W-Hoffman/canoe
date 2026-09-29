import { createInertiaApp } from "@inertiajs/react";
import { createRoot } from "react-dom/client";

import Portal from "./Pages/Portal";
import { setTranslations } from "./lib/i18n";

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
    // They are shared with every page and never change while it is open.
    const { translations, locale } = props.initialPage.props;

    setTranslations(translations, locale);

    createRoot(el).render(<App {...props} />);
  },
});
