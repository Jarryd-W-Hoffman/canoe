import Pagination from "./Pagination";
import { ClockIcon } from "./Icons";
import { creditNote } from "../lib/billingCopy";
import { formatDate } from "../lib/format";
import { t } from "../lib/i18n";
import type { InvoiceRow as Invoice, Paginator, UpcomingInvoiceRow } from "../types/portal";

function UpcomingRow({ invoice }: { invoice: UpcomingInvoiceRow }) {
  return (
    <tr className="bg-emerald-50/50 dark:bg-emerald-950/20">
      <td className="px-6 py-4">
        <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">
          {t("invoices.upcoming")}
        </span>
        <span className="mt-1 block text-xs text-gray-500 dark:text-gray-400">
          {t("invoices.billing_period", {
            start: formatDate(invoice.startsAt) ?? "",
            end: formatDate(invoice.endsAt) ?? "",
          })}
        </span>
      </td>
      <td className="px-6 py-4 text-gray-500 dark:text-gray-400">{formatDate(invoice.startsAt)}</td>
      <td className="px-6 py-4 text-gray-700 dark:text-gray-300">
        {invoice.due}
        {invoice.credit && (
          <span className="mt-1 block text-xs text-gray-500 dark:text-gray-400">{creditNote(invoice)}</span>
        )}
      </td>
      <td className="px-6 py-4 text-right">
        <span className="inline-flex items-center gap-1.5 font-medium text-gray-500 dark:text-gray-400">
          <ClockIcon className="h-4 w-4" />
          {t("invoices.scheduled")}
        </span>
      </td>
    </tr>
  );
}

function InvoiceRow({ invoice }: { invoice: Invoice }) {
  return (
    <tr className="transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/50">
      <td className="px-6 py-4 font-medium text-gray-900 dark:text-gray-100">
        {invoice.number || invoice.status}
      </td>
      <td className="px-6 py-4 text-gray-500 dark:text-gray-400">{formatDate(invoice.billedAt)}</td>
      <td className="px-6 py-4 text-gray-700 dark:text-gray-300">{invoice.total}</td>
      <td className="px-6 py-4 text-right">
        <a
          href={invoice.downloadUrl}
          className="inline-flex items-center gap-1.5 font-semibold text-[color:var(--billkit-brand)] transition-opacity hover:opacity-80"
        >
          {t("invoices.view")}
          {/* Every row has this link, so say which invoice it opens. */}
          <span className="sr-only">, {invoice.number || formatDate(invoice.billedAt)}</span>
        </a>
      </td>
    </tr>
  );
}

interface InvoiceTableProps {
  invoices: Paginator<Invoice | UpcomingInvoiceRow>;
}

export default function InvoiceTable({ invoices }: InvoiceTableProps) {
  if (!invoices.data.length) {
    return (
      <div className="mt-5 rounded-2xl border border-gray-200 bg-white p-6 text-sm text-gray-500 shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400">
        {t("invoices.empty")}
      </div>
    );
  }

  return (
    <div className="mt-5 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
      <div className="overflow-x-auto">
        <table className="min-w-full divide-y divide-gray-200 text-left text-sm dark:divide-gray-800">
          <thead className="bg-gray-50 text-xs font-medium uppercase tracking-wide text-gray-500 dark:bg-gray-800/50 dark:text-gray-400">
            <tr>
              <th scope="col" className="px-6 py-3">{t("invoices.invoice")}</th>
              <th scope="col" className="px-6 py-3">{t("invoices.date")}</th>
              <th scope="col" className="px-6 py-3">{t("invoices.amount")}</th>
              <th scope="col" className="px-6 py-3 text-right">{t("invoices.download")}</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
            {invoices.data.map((invoice, index) =>
              invoice.upcoming ? (
                <UpcomingRow key="upcoming" invoice={invoice} />
              ) : (
                <InvoiceRow
                  key={invoice.number || `invoice-${index}`}
                  invoice={invoice}
                />
              )
            )}
          </tbody>
        </table>
      </div>

      <div className="border-t border-gray-100 px-6 py-4 dark:border-gray-800">
        <Pagination paginator={invoices} />
      </div>
    </div>
  );
}
