import { Deferred } from "@inertiajs/react";

import Skeleton from "../../Components/Skeleton";
import { accountCreditAmount, accountCreditNote, creditNote } from "../../lib/billingCopy";
import { formatDate } from "../../lib/format";
import type {
  AccountCreditBalance,
  LastPayment,
  NextPayment,
  Plan,
  Seat,
} from "../../types/portal";

interface PaymentSummaryProps {
  currentPlan: Plan | null;
  nextPayment: NextPayment | null | undefined;
  lastPayment: LastPayment | null | undefined;
  accountCredit: AccountCreditBalance[] | null | undefined;
  seat: Seat;
}

/**
 * The money side of the current plan: what is due next, or what was paid
 * last, the account credit the customer holds, and the seats they pay for.
 * The payments and the credit are deferred, loaded once Paddle has answered.
 */
export default function PaymentSummary({
  currentPlan,
  nextPayment,
  lastPayment,
  accountCredit,
  seat,
}: PaymentSummaryProps) {
  return (
    <div className="mt-4 space-y-2 text-sm text-gray-600 dark:text-gray-400">
      <Deferred
        data={["nextPayment", "lastPayment"]}
        fallback={
          currentPlan ? (
            <Skeleton label="Loading your payments" lines={["w-56"]} />
          ) : (
            <></>
          )
        }
      >
        {nextPayment && (
          <p>
            Next payment:{" "}
            <span className="font-medium text-gray-900 dark:text-gray-100">
              {nextPayment.amount}
            </span>{" "}
            {formatDate(nextPayment.date)}
          </p>
        )}
        {nextPayment?.credit && (
          <p className="text-xs text-gray-500 dark:text-gray-400">{creditNote(nextPayment)}</p>
        )}
        {lastPayment && !nextPayment && (
          <p>
            Last payment:{" "}
            <span className="font-medium text-gray-900 dark:text-gray-100">
              {lastPayment.amount}
            </span>{" "}
            {formatDate(lastPayment.date)}
          </p>
        )}
      </Deferred>
      {/* Credit can outlive a subscription, so it shows without one. */}
      <Deferred data="accountCredit" fallback={<></>}>
        {accountCredit && accountCredit.length > 0 && (
          <div>
            <p>
              Account credit:{" "}
              <span className="font-medium text-gray-900 dark:text-gray-100">
                {accountCreditAmount(accountCredit)}
              </span>
            </p>
            <p className="text-xs text-gray-500 dark:text-gray-400">{accountCreditNote()}</p>
          </div>
        )}
      </Deferred>
      {seat.enabled && currentPlan && (
        <p>
          <span className="font-medium text-gray-900 dark:text-gray-100">
            {seat.count}
          </span>{" "}
          {seat.label}
          {seat.count === 1 ? "" : "s"}
        </p>
      )}
    </div>
  );
}
