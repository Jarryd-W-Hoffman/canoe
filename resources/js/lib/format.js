export const formatDate = (value) =>
  value ? new Date(value).toLocaleDateString(undefined, {
    year: "numeric",
    month: "short",
    day: "numeric",
  }) : null;

export const plural = (count, word) => `${word}${count === 1 ? "" : "s"}`;

export const intervalNoun = (interval) =>
  interval === "yearly" ? "year" : "month";
