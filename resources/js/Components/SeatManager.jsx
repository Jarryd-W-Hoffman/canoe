import { useState } from "react";

import Button from "./Button";
import { plural } from "../lib/format";

const MIN_SEATS = 1;

// Paddle's own default cap on a price's quantity, for a server that has
// not said otherwise.
const DEFAULT_MAX_SEATS = 100;

export default function SeatManager({ seat, busy, onUpdate }) {
  const [seats, setSeats] = useState(seat.count);

  const maxSeats = seat.max ?? DEFAULT_MAX_SEATS;

  const step = (delta) =>
    setSeats((current) =>
      Math.min(maxSeats, Math.max(MIN_SEATS, current + delta))
    );

  return (
    <section className="mt-12">
      <h2 className="text-lg font-semibold text-gray-900">Manage seats</h2>
      <p className="mt-1 text-sm text-gray-500">
        You are billed for each {seat.label} on your subscription.
      </p>

      <div className="mt-5 flex max-w-md flex-wrap items-center gap-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <button
          type="button"
          aria-label={`Remove one ${seat.label}`}
          onClick={() => step(-1)}
          disabled={seats <= MIN_SEATS}
          className="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 text-gray-600 transition-colors hover:bg-gray-50 disabled:opacity-40"
        >
          &minus;
        </button>

        <span
          aria-live="polite"
          className="min-w-16 text-center text-lg font-semibold text-gray-900"
        >
          {seats}
        </span>

        <button
          type="button"
          aria-label={`Add one ${seat.label}`}
          onClick={() => step(1)}
          disabled={seats >= maxSeats}
          className="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 text-gray-600 transition-colors hover:bg-gray-50 disabled:opacity-40"
        >
          +
        </button>

        <span className="flex-1 text-sm text-gray-500">
          {plural(seats, seat.label)}
        </span>

        <Button
          busy={busy}
          disabled={seats === seat.count}
          onClick={() => onUpdate(seats)}
        >
          Update seats
        </Button>
      </div>
    </section>
  );
}
