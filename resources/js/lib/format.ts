import type { BillingInterval } from "../types/portal";

export const formatDate = (value: string | null | undefined): string | null =>
  value ? new Date(value).toLocaleDateString(undefined, {
    year: "numeric",
    month: "short",
    day: "numeric",
  }) : null;

export const plural = (count: number, word: string): string =>
  `${word}${count === 1 ? "" : "s"}`;

/**
 * Format an amount in a currency's minor units, as Paddle gives them.
 *
 * Not every currency has cents: a yen amount has no minor unit, so the
 * divisor comes from the currency itself rather than being fixed at 100.
 */
export const formatMoney = (minorUnits: number | string, currency: string): string => {
  const formatter = new Intl.NumberFormat(undefined, { style: "currency", currency });

  const digits = formatter.resolvedOptions().maximumFractionDigits ?? 2;

  return formatter.format(Number(minorUnits) / 10 ** digits);
};

export const intervalNoun = (interval: BillingInterval): "year" | "month" =>
  interval === "yearly" ? "year" : "month";
