import { Deferred } from "@inertiajs/react";

import InvoiceTable from "../../Components/InvoiceTable";
import Skeleton from "../../Components/Skeleton";
import { t } from "../../lib/i18n";
import type { PortalProps } from "../../types/portal";

export default function InvoicesSection({ invoices }: Pick<PortalProps, "invoices">) {
  return (
    <section className="mt-12">
      <h2 className="text-lg font-semibold text-gray-900 dark:text-gray-100">{t("invoices.heading")}</h2>
      <Deferred
        data="invoices"
        fallback={
          <div className="mt-5 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <Skeleton
              label={t("invoices.loading")}
              lines={["w-full", "w-full", "w-2/3"]}
              className="space-y-4"
            />
          </div>
        }
      >
        {invoices && <InvoiceTable invoices={invoices} />}
      </Deferred>
    </section>
  );
}
