export const formatDate = (value) =>
  value ? new Date(value).toLocaleDateString(undefined, {
    year: "numeric",
    month: "short",
    day: "numeric",
  }) : null;

export const plural = (count, word) => `${word}${count === 1 ? "" : "s"}`;

/**
 * Format an amount in a currency's minor units, as Paddle gives them.
 *
 * Not every currency has cents: a yen amount has no minor unit, so the
 * divisor comes from the currency itself rather than being fixed at 100.
 */
export const formatMoney = (minorUnits, currency) => {
  const formatter = new Intl.NumberFormat(undefined, { style: "currency", currency });

  const digits = formatter.resolvedOptions().maximumFractionDigits;

  return formatter.format(Number(minorUnits) / 10 ** digits);
};

export const intervalNoun = (interval) =>
  interval === "yearly" ? "year" : "month";
