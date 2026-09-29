import { Deferred } from "@inertiajs/react";

import Button from "../../Components/Button";
import Skeleton from "../../Components/Skeleton";
import type { PaymentMethod } from "../../types/portal";

interface PaymentMethodSectionProps {
  paymentMethod: PaymentMethod | undefined;
  busy: boolean;
  onUpdate: () => void;
}

export default function PaymentMethodSection({ paymentMethod, busy, onUpdate }: PaymentMethodSectionProps) {
  return (
    <section className="mt-12">
      <h2 className="text-lg font-semibold text-gray-900 dark:text-gray-100">
        Payment method
      </h2>
      <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
        The payment method used to bill your subscription.
      </p>

      <div className="mt-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        {/* The children are built before Deferred decides to show them,
            so they must cope with paymentMethod not being here yet. */}
        <Deferred
          data="paymentMethod"
          fallback={
            <Skeleton
              label="Loading your payment method"
              lines={["w-72", "w-44"]}
            />
          }
        >
          <p className="text-sm text-gray-700 dark:text-gray-300">
            {paymentMethod?.hasPaymentMethod
              ? `Your current payment method is ${paymentMethod.description}.`
              : "You do not have a payment method on file yet. Add one to make sure future payments go through."}
          </p>

          <div className="mt-4">
            <Button busy={busy} onClick={onUpdate}>
              {paymentMethod?.hasPaymentMethod
                ? "Update payment method"
                : "Add payment method"}
            </Button>
          </div>
        </Deferred>
      </div>
    </section>
  );
}
