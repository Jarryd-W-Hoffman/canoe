import Pagination from "./Pagination";
import { ClockIcon } from "./Icons";
import { creditNote } from "../lib/billingCopy";
import { formatDate } from "../lib/format";
import type { InvoiceRow as Invoice, Paginator, UpcomingInvoiceRow } from "../types/portal";

function UpcomingRow({ invoice }: { invoice: UpcomingInvoiceRow }) {
  return (
    <tr className="bg-emerald-50/50">
      <td className="px-6 py-4">
        <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
          Upcoming
        </span>
        <span className="mt-1 block text-xs text-gray-500">
          Billing period {formatDate(invoice.startsAt)} &mdash;{" "}
          {formatDate(invoice.endsAt)}
        </span>
      </td>
      <td className="px-6 py-4 text-gray-500">{formatDate(invoice.startsAt)}</td>
      <td className="px-6 py-4 text-gray-700">
        {invoice.due}
        {invoice.credit && (
          <span className="mt-1 block text-xs text-gray-500">{creditNote(invoice)}</span>
        )}
      </td>
      <td className="px-6 py-4 text-right">
        <span className="inline-flex items-center gap-1.5 font-medium text-gray-400">
          <ClockIcon className="h-4 w-4" />
          Scheduled
        </span>
      </td>
    </tr>
  );
}

function InvoiceRow({ invoice }: { invoice: Invoice }) {
  return (
    <tr className="transition-colors hover:bg-gray-50">
      <td className="px-6 py-4 font-medium text-gray-900">
        {invoice.number || invoice.status}
      </td>
      <td className="px-6 py-4 text-gray-500">{invoice.billedAt}</td>
      <td className="px-6 py-4 text-gray-700">{invoice.total}</td>
      <td className="px-6 py-4 text-right">
        <a
          href={invoice.downloadUrl}
          className="inline-flex items-center gap-1.5 font-semibold text-[color:var(--billkit-brand)] transition-opacity hover:opacity-80"
        >
          View PDF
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
      <div className="mt-5 rounded-2xl border border-gray-200 bg-white p-6 text-sm text-gray-500 shadow-sm">
        You do not have any invoices yet.
      </div>
    );
  }

  return (
    <div className="mt-5 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
      <div className="overflow-x-auto">
        <table className="min-w-full divide-y divide-gray-200 text-left text-sm">
          <thead className="bg-gray-50 text-xs font-medium uppercase tracking-wide text-gray-500">
            <tr>
              <th scope="col" className="px-6 py-3">Invoice</th>
              <th scope="col" className="px-6 py-3">Date</th>
              <th scope="col" className="px-6 py-3">Amount</th>
              <th scope="col" className="px-6 py-3 text-right">Download</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-gray-100">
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

      <div className="border-t border-gray-100 px-6 py-4">
        <Pagination paginator={invoices} />
      </div>
    </div>
  );
}
