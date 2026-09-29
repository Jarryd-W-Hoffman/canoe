import { seatNoun, t } from "../lib/i18n";
import type { Seat } from "../types/portal";

const MIN_SEATS = 1;

// Paddle's own default cap on a price's quantity, for a server that has not
// said otherwise.
const DEFAULT_MAX_SEATS = 100;

/**
 * A count of seats, stepped one at a time between one and the most the
 * server allows. Shared by the seat manager, which changes the seats on a
 * subscription, and the picker a new subscriber chooses their seats with.
 */
interface SeatStepperProps {
  value: number;
  onChange: (seats: number) => void;
  seat: Pick<Seat, "label" | "plural"> & { max?: number | null };
}

export default function SeatStepper({ value, onChange, seat }: SeatStepperProps) {
  const maxSeats = seat.max ?? DEFAULT_MAX_SEATS;

  const step = (delta: number) =>
    onChange(Math.min(maxSeats, Math.max(MIN_SEATS, value + delta)));

  return (
    <div
      role="group"
      aria-label={t("seats.group", { seats: seat.plural })}
      className="flex items-center gap-3"
    >
      <button
        type="button"
        aria-label={t("seats.remove", { seat: seat.label })}
        onClick={() => step(-1)}
        disabled={value <= MIN_SEATS}
        className="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 text-gray-600 transition-colors hover:bg-gray-50 disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
      >
        &minus;
      </button>

      <span
        aria-live="polite"
        className="min-w-16 text-center text-lg font-semibold text-gray-900 dark:text-gray-100"
      >
        {value}
      </span>

      <button
        type="button"
        aria-label={t("seats.add", { seat: seat.label })}
        onClick={() => step(1)}
        disabled={value >= maxSeats}
        className="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 text-gray-600 transition-colors hover:bg-gray-50 disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
      >
        +
      </button>

      <span className="text-sm text-gray-500 dark:text-gray-400">{seatNoun(value, seat)}</span>
    </div>
  );
}
