import { useEffect, useId, useRef } from "react";
import type { ReactNode } from "react";

import Button from "./Button";
import type { ButtonVariant } from "./Button";
import { t } from "../lib/i18n";
import { useMountTransition } from "../lib/useMountTransition";

const DURATION = 200;

const FOCUSABLE =
  'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

/**
 * A choice offered in place of the single confirm button, such as whether
 * to cancel now or at the end of the period.
 */
export interface DialogAction {
  label: string;
  variant?: ButtonVariant;
  onClick: () => void;
}

interface ConfirmDialogProps {
  open: boolean;
  title: ReactNode;
  children?: ReactNode;
  confirmLabel?: ReactNode;
  cancelLabel?: ReactNode;
  variant?: ButtonVariant;
  busy?: boolean;
  actions?: DialogAction[] | null;
  onConfirm?: () => void;
  onClose: () => void;
}

export default function ConfirmDialog({
  open,
  title,
  children,
  confirmLabel,
  cancelLabel = t("dialogs.keep_plan"),
  variant = "primary",
  busy = false,
  actions = null,
  onConfirm,
  onClose,
}: ConfirmDialogProps) {
  const { mounted, visible } = useMountTransition(open, DURATION);

  const panel = useRef<HTMLDivElement>(null);
  const titleId = useId();
  const bodyId = useId();

  // Held in a ref so a parent that passes a new function on every render
  // does not restart the effect below, which would pull focus back to the
  // first button whenever the page re-rendered.
  const close = useRef(onClose);

  useEffect(() => {
    close.current = onClose;
  }, [onClose]);

  // A modal dialog owns the keyboard while it is open: focus moves into it,
  // stays in it, and goes back to whatever opened it when it closes. It
  // lands on the first button, which is always the one that backs out, so
  // a stray Enter can never confirm a cancellation.
  useEffect(() => {
    // The panel only exists once mounted, a render after it is opened.
    if (!open || !mounted) {
      return;
    }

    const opener = document.activeElement;

    const focusables = () => [...(panel.current?.querySelectorAll<HTMLElement>(FOCUSABLE) ?? [])];

    focusables()[0]?.focus();

    const onKey = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        close.current();

        return;
      }

      if (event.key !== "Tab") {
        return;
      }

      const elements = focusables();

      if (elements.length === 0) {
        event.preventDefault();

        return;
      }

      // Both exist: the list was checked for being empty above.
      const first = elements[0]!;
      const last = elements[elements.length - 1]!;
      const inside = panel.current?.contains(document.activeElement);

      if (event.shiftKey && (document.activeElement === first || !inside)) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && (document.activeElement === last || !inside)) {
        event.preventDefault();
        first.focus();
      }
    };

    document.addEventListener("keydown", onKey);

    return () => {
      document.removeEventListener("keydown", onKey);

      if (opener instanceof HTMLElement && opener.isConnected) {
        opener.focus();
      }
    };
  }, [open, mounted]);

  if (!mounted) {
    return null;
  }

  return (
    <div
      role="dialog"
      aria-modal="true"
      aria-labelledby={titleId}
      aria-describedby={bodyId}
      className="fixed inset-0 z-50 flex items-center justify-center p-4"
    >
      {/* The backdrop closes the dialog for a pointer; Escape does the same
          from the keyboard, so it needs no key handler of its own. */}
      {/* oxlint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-static-element-interactions */}
      <div
        onClick={onClose}
        className={[
          "absolute inset-0 bg-gray-900/40 backdrop-blur-[1px] dark:bg-black/60",
          "transition-opacity duration-200 ease-out motion-reduce:transition-none",
          visible ? "opacity-100" : "opacity-0",
        ].join(" ")}
      />

      <div
        ref={panel}
        className={[
          "relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900 dark:ring-1 dark:ring-white/10",
          "transition duration-200 ease-out motion-reduce:transition-none",
          visible
            ? "translate-y-0 scale-100 opacity-100"
            : "translate-y-2 scale-95 opacity-0",
        ].join(" ")}
      >
        <h3 id={titleId} className="text-lg font-semibold text-gray-900 dark:text-gray-100">
          {title}
        </h3>

        <div id={bodyId} className="mt-2 space-y-2 text-sm text-gray-500 dark:text-gray-400">
          {children}
        </div>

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
