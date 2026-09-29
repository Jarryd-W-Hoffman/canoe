import { currentLocale } from "./i18n";

/**
 * Format a date the server sent, as a date and no time.
 *
 * A bare "2026-09-01" is read by JavaScript as midnight UTC, which west of
 * UTC is the day before, so it is read as the local midnight instead, as a
 * date with a time already is.
 */
export const formatDate = (value: string | null | undefined): string | null =>
  value ? new Date(/^\d{4}-\d{2}-\d{2}$/.test(value) ? `${value}T00:00` : value).toLocaleDateString(currentLocale(), {
    year: "numeric",
    month: "short",
    day: "numeric",
  }) : null;

/**
 * Format an amount in a currency's minor units, as Paddle gives them.
 *
 * Not every currency has cents: a yen amount has no minor unit, so the
 * divisor comes from the currency itself rather than being fixed at 100.
 */
export const formatMoney = (minorUnits: number | string, currency: string): string => {
  const formatter = new Intl.NumberFormat(currentLocale(), { style: "currency", currency });

  const digits = formatter.resolvedOptions().maximumFractionDigits ?? 2;

  return formatter.format(Number(minorUnits) / 10 ** digits);
};
