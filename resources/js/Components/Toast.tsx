import { AlertIcon } from "./Icons";
import { t } from "../lib/i18n";
import { useMountTransition, useRetainedValue } from "../lib/useMountTransition";

const DURATION = 200;

interface ToastProps {
  message: string | null;
  onDismiss: () => void;
}

export default function Toast({ message, onDismiss }: ToastProps) {
  const { mounted, visible } = useMountTransition(Boolean(message), DURATION);

  // Keep the wording on screen while the toast fades back out.
  const shown = useRetainedValue(message);

  if (!mounted) {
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
          "bg-red-50 px-4 py-3 text-sm text-red-700 shadow-lg",
          "dark:border-red-900 dark:bg-red-950 dark:text-red-200",
          "transition duration-200 ease-out motion-reduce:transition-none",
          visible ? "translate-y-0 opacity-100" : "-translate-y-3 opacity-0",
        ].join(" ")}
      >
        <AlertIcon className="mt-0.5 h-5 w-5 shrink-0 text-red-500 dark:text-red-400" />
        <span className="flex-1">{shown}</span>
        <button
          type="button"
          aria-label={t("dismiss")}
          onClick={onDismiss}
          className="text-red-500 transition-colors hover:text-red-700 dark:text-red-300 dark:hover:text-red-100"
        >
          &times;
        </button>
      </div>
    </div>
  );
}
