import { render } from "@testing-library/react";
import { readFileSync, readdirSync } from "node:fs";
import { join } from "node:path";
import { describe, expect, it } from "vitest";

import { english } from "./fixtures";
import { list, seatNoun, setTranslations, t, tRich } from "../../resources/js/lib/i18n";
import type { Lines } from "../../resources/js/lib/i18n";

describe("t", () => {
  it("fills in a line's placeholders, leaving any it was not given", () => {
    setTranslations({ greeting: "Hello :name, you owe :amount" }, "en");

    expect(t("greeting", { name: "Ada" })).toBe("Hello Ada, you owe :amount");
  });

  it("tells a longer placeholder from a shorter one it starts with", () => {
    setTranslations({ seats: ":count :seats for each :seat" }, "en");

    expect(t("seats", { count: 3, seats: "members", seat: "member" })).toBe(
      "3 members for each member"
    );
  });

  it("shows the key of a line nobody wrote", () => {
    setTranslations({}, "en");

    expect(t("plans.heading")).toBe("plans.heading");
  });

  it("chooses the English form by count", () => {
    setTranslations({ results: ":total result|:total results" }, "en");

    expect(t("results", { total: 1 }, 1)).toBe("1 result");
    expect(t("results", { total: 4 }, 4)).toBe("4 results");
  });

  it("chooses among as many forms as the locale has", () => {
    // Polish: one, few, many.
    setTranslations({ seats: ":count miejsce|:count miejsca|:count miejsc" }, "pl");

    expect(t("seats", { count: 1 }, 1)).toBe("1 miejsce");
    expect(t("seats", { count: 3 }, 3)).toBe("3 miejsca");
    expect(t("seats", { count: 5 }, 5)).toBe("5 miejsc");
  });
});

describe("tRich", () => {
  it("fills placeholders with elements, in the order the line puts them", () => {
    setTranslations({ due: "Am :date fällig: :amount" }, "de");

    const { container } = render(<p>{tRich("due", { amount: <b>9 €</b>, date: "1. Okt." })}</p>);

    expect(container.innerHTML).toBe("<p>Am 1. Okt. fällig: <b>9 €</b></p>");
  });
});

describe("the locale", () => {
  it("names the seats as the locale counts them", () => {
    setTranslations({}, "fr");

    // French counts zero as one.
    expect(seatNoun(0, { label: "siège", plural: "sièges" })).toBe("siège");
    expect(seatNoun(2, { label: "siège", plural: "sièges" })).toBe("sièges");
  });

  it("joins a list as the locale joins one", () => {
    setTranslations({}, "de");

    expect(list(["5 €", "$3"])).toBe("5 € und $3");
  });
});

describe("lang/en/portal.php", () => {
  const lookup = (key: string): unknown =>
    key.split(".").reduce<unknown>((found, segment) => (found as Lines | undefined)?.[segment], english);

  /** Every file under a directory, recursively. */
  const files = (dir: string): string[] =>
    readdirSync(dir, { withFileTypes: true }).flatMap((entry) =>
      entry.isDirectory() ? files(join(dir, entry.name)) : [join(dir, entry.name)]
    );

  it("has every line the portal asks for by name", () => {
    // A key passed straight in, or either side of a choice between two.
    const pattern = /\bt(?:Rich)?\(\s*(?:[\w.!]+ \? "([a-z_.]+)" : )?"([a-z_.]+)"/g;

    const asked = files("resources/js").flatMap((file) =>
      [...readFileSync(file, "utf8").matchAll(pattern)].flatMap((match) =>
        [match[1], match[2]].filter((key): key is string => key !== undefined)
      )
    );

    expect(asked.length).toBeGreaterThan(50);

    expect(asked.filter((key) => typeof lookup(key) !== "string")).toEqual([]);
  });

  it("has a line for every value the portal builds a key from", () => {
    const proration = [
      "prorated_immediately",
      "prorated_next_billing_period",
      "full_immediately",
      "full_next_billing_period",
      "do_not_bill",
    ];

    const keys = [
      ...proration.map((behavior) => `proration_summary.${behavior}`),
      ...proration.map((behavior) => `proration_notice.${behavior}`),
      ...["monthly", "yearly"].flatMap((interval) => [
        `intervals.${interval}`,
        `interval_names.${interval}`,
        `per.${interval}`,
      ]),
    ];

    expect(keys.filter((key) => typeof lookup(key) !== "string")).toEqual([]);
  });
});
