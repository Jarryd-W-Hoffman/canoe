import type { Lines } from "../lib/i18n";

/**
 * The props the server renders the portal with.
 *
 * Each type mirrors the PHP that builds it, named alongside, so a change to
 * one side is a change to both. The smoke test (tests/js/Portal.smoke.test.tsx)
 * runs the client against a real server render, which is what catches the two
 * drifting apart; these types keep the client honest about what it was sent.
 */

/** BillKit\Enums\BillingInterval */
export type BillingInterval = "monthly" | "yearly";

/** BillKit\Enums\PortalState */
export type PortalState =
  | "none"
  | "pending"
  | "trialing"
  | "active"
  | "past_due"
  | "paused"
  | "onGracePeriod"
  | "onPausedGracePeriod";

/** BillKit\Enums\ProrationBehavior */
export type ProrationBehavior =
  | "prorated_immediately"
  | "prorated_next_billing_period"
  | "full_immediately"
  | "full_next_billing_period"
  | "do_not_bill";

/** BillKit\Enums\CancellationPolicy */
export type CancellationPolicy = "end_of_period" | "immediately" | "customer_choice";

/** BillKit\Enums\CancellationTiming */
export type CancellationTiming = "end_of_period" | "immediately";

/** BillKit\Enums\PausePolicy */
export type PausePolicy = "off" | "end_of_period" | "immediately";

/** A plan card: BillKit\Portal\OfferingPresenter::present() */
export interface Plan {
  name: string;
  interval: BillingInterval;
  shortDescription: string | null;
  features: string[];
  unavailableFeatures: string[];
  incentive: string | null;
  trial: string | null;
  // PHP encodes an empty options array as a JSON list, not an object.
  options: Record<string, unknown> | unknown[];
  // Always sent, resolved against the billable, but the portal still falls
  // back to the billable's own setting for a plan that does not say.
  perSeat?: boolean;
  price: string | null;
  rawTotal: number | string | null;
  currency: string | null;
}

export type PlansByInterval = Record<BillingInterval, Plan[]>;

export interface Seat {
  enabled: boolean;
  count: number;
  label: string;
  /** The label for any count but one, as Laravel pluralizes it. */
  plural: string;
  max: number;
}

export interface Trial {
  onTrial: boolean;
  endsAt: string | null;
}

export interface CustomerSchedule {
  cancelsAt: string | null;
  pausedAt: string | null;
}

export interface Cancellation {
  policy: CancellationPolicy;
  timings: CancellationTiming[];
}

/**
 * A renewal's price, with the account credit that pays part or all of it.
 */
export interface CreditBreakdown {
  total: string | null;
  credit: string | null;
  coveredByCredit: boolean;
}

/** BillKit\Services\PortalService::presentNextPayment() */
export interface NextPayment extends CreditBreakdown {
  amount: string | null;
  currency: string | null;
  date: string | null;
}

/** BillKit\Services\PortalService::payment() */
export interface LastPayment {
  amount: string;
  currency: string;
  date: string;
}

/** BillKit\Portal\PaymentMethod::toArray() */
export interface PaymentMethod {
  hasPaymentMethod: boolean;
  type: string | null;
  description: string | null;
  last4: string | null;
  expiry: string | null;
  email: string | null;
}

/** BillKit\Portal\AccountCredit::toArray() */
export interface AccountCreditBalance {
  amount: string;
  currency: string;
}

/** BillKit\Portal\InvoicePresenter::present() */
export interface InvoiceRow {
  upcoming?: false;
  number: string | null;
  total: string;
  tax: string;
  billedAt: string;
  status: string;
  downloadUrl: string;
}

/** BillKit\Portal\UpcomingInvoice::toListRow() */
export interface UpcomingInvoiceRow extends CreditBreakdown {
  upcoming: true;
  startsAt: string | null;
  endsAt: string | null;
  due: string | null;
}

/** BillKit\Portal\UpcomingInvoice::toArray() */
export interface UpcomingInvoice extends CreditBreakdown {
  startsAt: string | null;
  endsAt: string | null;
  due: string | null;
  currency: string | null;
}

/** The parts of a Laravel LengthAwarePaginator the portal reads. */
export interface Paginator<T> {
  data: T[];
  current_page: number;
  last_page: number;
  total: number;
  from: number | null;
  to: number | null;
  path: string;
}

/** BillKit\Services\PortalService::routesFor() */
export interface PortalRoutes {
  status: string;
  subscribe: string;
  changePlan: string;
  cancel: string;
  pause: string;
  resume: string;
  paymentMethod: string;
  pendingCheckout: string;
}

/** What the status endpoint answers: BillKit\Services\PortalService::statusFor() */
export interface CheckoutStatus {
  pending: boolean;
  subscribed: boolean;
}

/** BillKit\BillKit::paddleConfiguration() */
export interface PaddleConfiguration {
  environment: "sandbox" | "production";
  token: string | null;
}

/**
 * The portal page's own props: BillKit\Services\PortalService::stateFor().
 *
 * The optional ones are deferred. They are missing from the first render
 * and arrive once the client has asked Paddle for them.
 */
export interface PortalProps {
  state: PortalState;
  subscribed: boolean;
  currentPlan: Plan | null;
  currentInterval: BillingInterval | null;
  defaultInterval: BillingInterval;
  plans: PlansByInterval;
  trial: Trial;
  customer: CustomerSchedule;
  cancellation: Cancellation;
  pausing: PausePolicy;
  proration: ProrationBehavior;
  seat: Seat;
  pendingCheckoutId: string | null;
  paddle: PaddleConfiguration;
  routes: PortalRoutes;
  dashboardUrl: string;
  termsUrl: string | null;
  privacyUrl: string | null;
  brandColor: string;
  brandLogo: string | null;

  lastPayment?: LastPayment | null;
  nextPayment?: NextPayment | null;
  paymentMethod?: PaymentMethod;
  invoices?: Paginator<InvoiceRow | UpcomingInvoiceRow>;
  upcomingInvoice?: UpcomingInvoice | null;
  accountCredit?: AccountCreditBalance[] | null;
}

/**
 * The props shared with every portal page:
 * BillKit\Http\Middleware\HandleBillKitInertiaRequests::share().
 */
export interface SharedProps {
  brand: {
    color: string;
    logo: string | null;
    /** Shown in place of the logo when the system is in dark mode. */
    logoDark: string | null;
    display: "both" | "logo" | "name";
  };
  paddle: PaddleConfiguration;
  appName: string;
  /** The application's locale, for formatting dates, money and plurals. */
  locale: string;
  /** BillKit\BillKit::portalTranslations(), from lang/en/portal.php. */
  translations: Lines;
  flash: {
    error: string | null;
  };
}
