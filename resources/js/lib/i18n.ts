import { Fragment, createElement } from "react";
import type { ReactNode } from "react";

/**
 * What the portal says, in the application's language.
 *
 * The server sends its "billkit::portal" translations with the page, merged
 * over English, and the app hands them here once as it boots. Lines are
 * looked up by the same dotted keys as Laravel's, with the same ":name"
 * placeholders, so a translation is written exactly as it would be for any
 * other part of a Laravel application.
 */

export interface Lines {
  [key: string]: string | Lines;
}

let lines: Lines = {};

let locale: string | undefined;

export function setTranslations(next: Lines, nextLocale?: string | null): void {
  lines = next;
  locale = nextLocale || undefined;
}

/**
 * The locale numbers, dates and plurals are formatted for: the
 * application's, where the server said, or else the page's own language.
 */
export function currentLocale(): string | undefined {
  if (locale) {
    return locale;
  }

  return typeof document === "undefined" ? undefined : document.documentElement.lang || undefined;
}

function lookup(key: string): string {
  let found: string | Lines | undefined = lines;

  for (const segment of key.split(".")) {
    found = typeof found === "object" ? found[segment] : undefined;
  }

  // A missing line shows its key, which is at least findable.
  return typeof found === "string" ? found : key;
}

// CLDR's plural categories, in the order a line gives its forms.
const CATEGORIES = ["zero", "one", "two", "few", "many", "other"];

/**
 * Choose between a line's "|"-separated forms by count, with a form for
 * each plural category the locale uses, in CLDR's order.
 */
function choose(line: string, count: number): string {
  const forms = line.split("|");

  if (forms.length === 1) {
    return line;
  }

  const rules = new Intl.PluralRules(currentLocale());

  const used = CATEGORIES.filter((category) =>
    rules.resolvedOptions().pluralCategories.includes(category as Intl.LDMLPluralRule)
  );

  const index = used.indexOf(rules.select(count));

  return forms[Math.min(Math.max(index, 0), forms.length - 1)]!;
}

type Replacements<T> = Record<string, T>;

const PLACEHOLDER = /:([A-Za-z_]+)/g;

/**
 * A line, with its placeholders filled in.
 */
export function t(
  key: string,
  replace: Replacements<string | number> = {},
  count?: number
): string {
  const line = count === undefined ? lookup(key) : choose(lookup(key), count);

  return line.replace(PLACEHOLDER, (match, name: string) =>
    name in replace ? String(replace[name]) : match
  );
}

/**
 * A line whose placeholders are filled with elements, such as an amount
 * set in bold, so the words around them stay the translator's to order.
 */
export function tRich(
  key: string,
  replace: Replacements<ReactNode>,
  count?: number
): ReactNode {
  const line = count === undefined ? lookup(key) : choose(lookup(key), count);

  // Splitting on a capturing group leaves each placeholder's name at the
  // odd indexes, between the text around it.
  const parts = line.split(PLACEHOLDER).map((part, index) =>
    index % 2 === 1 ? (part in replace ? replace[part] : `:${part}`) : part
  );

  return createElement(
    Fragment,
    null,
    ...parts.map((part, index) => createElement(Fragment, { key: index }, part))
  );
}

/**
 * The customer's seats, as one of the singular or plural label.
 */
export function seatNoun(count: number, seat: { label: string; plural: string }): string {
  return new Intl.PluralRules(currentLocale()).select(count) === "one" ? seat.label : seat.plural;
}

/**
 * A list of amounts or names, joined as the locale joins them.
 */
export function list(items: string[]): string {
  return new Intl.ListFormat(currentLocale(), { type: "conjunction" }).format(items);
}
