import type { ReactNode } from "react";

import { SpinnerIcon } from "./Icons";

const tones = {
  amber:
    "bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-200 dark:border-amber-900",
  red: "bg-red-50 text-red-700 border-red-200 dark:bg-red-950/40 dark:text-red-200 dark:border-red-900",
  emerald:
    "bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-200 dark:border-emerald-900",
} as const;

interface BannerProps {
  tone?: keyof typeof tones;
  spinning?: boolean;
  children: ReactNode;
}

export default function Banner({ tone = "amber", spinning = false, children }: BannerProps) {
  return (
    <div className={`rounded-xl border px-4 py-3 text-sm ${tones[tone]}`}>
      <div className="flex items-center gap-3">
        {spinning && <SpinnerIcon className="h-5 w-5 shrink-0" />}
        <div>{children}</div>
      </div>
    </div>
  );
}
