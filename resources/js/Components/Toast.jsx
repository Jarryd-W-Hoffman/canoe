import { useEffect, useState } from "react";

import { AlertIcon } from "./Icons";

export default function Toast({ message, onDismiss }) {
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    if (!message) {
      setVisible(false);

      return;
    }

    // Mount hidden, then transition in on the next frame.
    const frame = requestAnimationFrame(() => setVisible(true));

    return () => cancelAnimationFrame(frame);
  }, [message]);

  if (!message) {
    return null;
  }

  return (
    <div
      role="alert"
      className="pointer-events-none fixed inset-x-0 top-0 z-50 p-4"
    >
      <div
        className={[
          "pointer-events-auto mx-auto flex max-w-md items-start gap-3 rounded-xl border border-red-200",
          "bg-red-50 px-4 py-3 text-sm text-red-700 shadow-lg transition-all duration-200",
          visible ? "translate-y-0 opacity-100" : "-translate-y-3 opacity-0",
        ].join(" ")}
      >
        <AlertIcon className="mt-0.5 h-5 w-5 shrink-0 text-red-500" />
        <span className="flex-1">{message}</span>
        <button
          type="button"
          aria-label="Dismiss"
          onClick={onDismiss}
          className="text-red-400 transition-colors hover:text-red-600"
        >
          &times;
        </button>
      </div>
    </div>
  );
}
