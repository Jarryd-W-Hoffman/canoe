import { useState } from "react";

import Button from "./Button";
import SeatStepper from "./SeatStepper";
import type { Seat } from "../types/portal";

interface SeatManagerProps {
  seat: Seat;
  busy: boolean;
  onUpdate: (seats: number) => void;
}

export default function SeatManager({ seat, busy, onUpdate }: SeatManagerProps) {
  const [seats, setSeats] = useState(seat.count);

  return (
    <section className="mt-12">
      <h2 className="text-lg font-semibold text-gray-900 dark:text-gray-100">Manage seats</h2>
      <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
        You are billed for each {seat.label} on your subscription.
      </p>

      <div className="mt-5 flex max-w-md flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <SeatStepper
          value={seats}
          onChange={setSeats}
          label={seat.label}
          max={seat.max}
        />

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
