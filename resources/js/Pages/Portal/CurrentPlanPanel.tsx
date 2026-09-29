import type { ReactNode } from "react";

import PaymentSummary from "./PaymentSummary";
import SubscriptionNotices from "./SubscriptionNotices";
import { t } from "../../lib/i18n";
import type { PortalProps } from "../../types/portal";

type CurrentPlanPanelProps = Pick<
  PortalProps,
  | "state"
  | "currentPlan"
  | "currentInterval"
  | "nextPayment"
  | "lastPayment"
  | "accountCredit"
  | "seat"
  | "trial"
  | "customer"
> & {
  /** The buttons that change the subscription, which the page wires up. */
  actions: ReactNode;
};

/**
 * The customer's subscription as it stands: the plan, what they pay, and
 * anything they need to know about it.
 */
export default function CurrentPlanPanel({
  state,
  currentPlan,
  currentInterval,
  nextPayment,
  lastPayment,
  accountCredit,
  seat,
  trial,
  customer,
  actions,
}: CurrentPlanPanelProps) {
  return (
    <div className="mt-8 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
      <div className="px-6 py-6 sm:px-8">
        <div className="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
          <div>
            <p className="text-sm font-medium text-gray-500 dark:text-gray-400">{t("current_plan.heading")}</p>

            {currentPlan ? (
              <div className="mt-2">
                <span className="text-2xl font-bold text-gray-900 dark:text-gray-100">
                  {currentPlan.name}
                </span>
                <span className="ml-2 text-sm text-gray-500 dark:text-gray-400">
                  ({currentInterval && t(`interval_names.${currentInterval}`)})
                </span>
              </div>
            ) : (
              <p className="mt-2 text-base text-gray-700 dark:text-gray-300">
                {state === "pending"
                  ? t("current_plan.activating")
                  : t("current_plan.not_subscribed")}
              </p>
            )}

            <PaymentSummary
              currentPlan={currentPlan}
              nextPayment={nextPayment}
              lastPayment={lastPayment}
              accountCredit={accountCredit}
              seat={seat}
            />
          </div>

          <div className="flex flex-col items-start gap-3 sm:items-end">
            {actions}
          </div>
        </div>

        <SubscriptionNotices state={state} trial={trial} customer={customer} />
      </div>
    </div>
  );
}
