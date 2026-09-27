import { useEffect } from "react";

import Button from "./Button";
import { useMountTransition } from "../lib/useMountTransition";

const DURATION = 200;

export default function ConfirmDialog({
  open,
  title,
  children,
  confirmLabel,
  cancelLabel = "Keep plan",
  variant = "primary",
  busy = false,
  actions = null,
  onConfirm,
  onClose,
}) {
  const { mounted, visible } = useMountTransition(open, DURATION);

  useEffect(() => {
    if (!open) {
      return;
    }

    const onKey = (event) => event.key === "Escape" && onClose();

    document.addEventListener("keydown", onKey);

    return () => document.removeEventListener("keydown", onKey);
  }, [open, onClose]);

  if (!mounted) {
    return null;
  }

  return (
    <div
      role="dialog"
      aria-modal="true"
      aria-label={title}
      className="fixed inset-0 z-50 flex items-center justify-center p-4"
    >
      <div
        onClick={onClose}
        className={[
          "absolute inset-0 bg-gray-900/40 backdrop-blur-[1px]",
          "transition-opacity duration-200 ease-out motion-reduce:transition-none",
          visible ? "opacity-100" : "opacity-0",
        ].join(" ")}
      />

      <div
        className={[
          "relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl",
          "transition duration-200 ease-out motion-reduce:transition-none",
          visible
            ? "translate-y-0 scale-100 opacity-100"
            : "translate-y-2 scale-95 opacity-0",
        ].join(" ")}
      >
        <h3 className="text-lg font-semibold text-gray-900">{title}</h3>

        <div className="mt-2 space-y-2 text-sm text-gray-500">{children}</div>

        <div
          className={[
            "mt-6 flex gap-3",
            actions
              ? "flex-col-reverse sm:flex-row sm:items-center sm:justify-end"
              : "items-center justify-end",
          ].join(" ")}
        >
          <Button variant="secondary" onClick={onClose}>
            {cancelLabel}
          </Button>

          {actions
            ? actions.map((action) => (
                <Button
                  key={action.label}
                  variant={action.variant ?? variant}
                  busy={busy}
                  onClick={action.onClick}
                >
                  {action.label}
                </Button>
              ))
            : (
              <Button variant={variant} busy={busy} onClick={onConfirm}>
                {confirmLabel}
              </Button>
            )}
        </div>
      </div>
    </div>
  );
}
