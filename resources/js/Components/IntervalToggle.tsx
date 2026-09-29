import type { BillingInterval } from "../types/portal";

const intervals: { value: BillingInterval; label: string }[] = [
  { value: "monthly", label: "Monthly" },
  { value: "yearly", label: "Yearly" },
];

interface IntervalToggleProps {
  value: BillingInterval;
  onChange: (interval: BillingInterval) => void;
  available: BillingInterval[];
}

export default function IntervalToggle({ value, onChange, available }: IntervalToggleProps) {
  const options = intervals.filter((interval) =>
    available.includes(interval.value)
  );

  if (options.length < 2) {
    return null;
  }

  return (
    <div
      role="group"
      aria-label="Billing interval"
      className="inline-flex rounded-lg border border-gray-300 bg-white p-1 text-sm font-medium dark:border-gray-700 dark:bg-gray-900"
    >
      {options.map((interval) => (
        <button
          key={interval.value}
          type="button"
          aria-pressed={value === interval.value}
          onClick={() => onChange(interval.value)}
          className={[
            "rounded-md px-4 py-1.5 transition-colors duration-150",
            value === interval.value
              ? "bg-[color:var(--billkit-brand)] text-white"
              : "text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100",
          ].join(" ")}
        >
          {interval.label}
        </button>
      ))}
    </div>
  );
}
