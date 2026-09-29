import type { ButtonHTMLAttributes } from "react";

import { SpinnerIcon } from "./Icons";

const variants = {
  primary:
    "bg-[color:var(--billkit-brand)] text-white hover:opacity-90 focus-visible:outline-[color:var(--billkit-brand)]",
  danger:
    "bg-red-600 text-white hover:bg-red-700 focus-visible:outline-red-600",
  secondary:
    "border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 focus-visible:outline-gray-400 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800",
  outlineDanger:
    "border border-red-200 bg-white text-red-600 hover:bg-red-50 focus-visible:outline-red-400 dark:border-red-900 dark:bg-gray-900 dark:text-red-400 dark:hover:bg-red-950/40",
  muted: "cursor-default bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-500",
} as const;

export type ButtonVariant = keyof typeof variants;

interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: ButtonVariant;
  busy?: boolean;
}

export default function Button({
  variant = "primary",
  busy = false,
  disabled = false,
  className = "",
  children,
  ...props
}: ButtonProps) {
  return (
    <button
      type="button"
      disabled={disabled || busy}
      className={[
        "inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold",
        "transition-all duration-150 focus-visible:outline-2 focus-visible:outline-offset-2",
        "disabled:cursor-default disabled:opacity-60",
        variants[variant],
        className,
      ].join(" ")}
      {...props}
    >
      {busy && <SpinnerIcon className="h-4 w-4" />}
      {children}
    </button>
  );
}
