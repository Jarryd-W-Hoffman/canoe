import { Deferred } from "@inertiajs/react";

import Button from "../../Components/Button";
import Skeleton from "../../Components/Skeleton";
import { t } from "../../lib/i18n";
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
        {t("payment_method.heading")}
      </h2>
      <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
        {t("payment_method.intro")}
      </p>

      <div className="mt-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        {/* The children are built before Deferred decides to show them,
            so they must cope with paymentMethod not being here yet. */}
        <Deferred
          data="paymentMethod"
          fallback={
            <Skeleton
              label={t("payment_method.loading")}
              lines={["w-72", "w-44"]}
            />
          }
        >
          <p className="text-sm text-gray-700 dark:text-gray-300">
            {paymentMethod?.hasPaymentMethod
              ? t("payment_method.current", { method: paymentMethod.description ?? "" })
              : t("payment_method.none")}
          </p>

          <div className="mt-4">
            <Button busy={busy} onClick={onUpdate}>
              {paymentMethod?.hasPaymentMethod
                ? t("payment_method.update")
                : t("payment_method.add")}
            </Button>
          </div>
        </Deferred>
      </div>
    </section>
  );
}
