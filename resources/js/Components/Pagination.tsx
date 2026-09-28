import { Link } from "@inertiajs/react";

import type { Paginator } from "../types/portal";

const linkClasses =
  "inline-flex items-center rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-500 transition-colors hover:bg-gray-50";

const disabledClasses =
  "pointer-events-none inline-flex items-center rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1.5 text-sm text-gray-400";

/**
 * Paginates the invoice table.
 *
 * Each link is an Inertia partial visit that replaces only the invoices
 * prop, so paging never re-queries Paddle for prices or payment methods.
 */
function PageLink({ page, url, active }: { page: number; url: string; active: boolean }) {
  if (active) {
    return (
      <span
        aria-current="page"
        className="inline-flex items-center rounded-lg border border-gray-300 bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-700"
      >
        {page}
      </span>
    );
  }

  return (
    <Link href={url} only={["invoices"]} preserveScroll className={linkClasses}>
      {page}
    </Link>
  );
}

export default function Pagination({ paginator }: { paginator: Paginator<unknown> }) {
  const { current_page: current, last_page: last, total, from, to } = paginator;

  if (last <= 1) {
    return null;
  }

  const start = Math.max(1, current - 1);
  const end = Math.min(last, current + 1);
  const pages: number[] = [];

  for (let page = start; page <= end; page++) {
    pages.push(page);
  }

  const urlFor = (page: number) => {
    const url = new URL(paginator.path, window.location.origin);

    url.search = new URLSearchParams({ page: String(page) }).toString();

    return url.pathname + url.search;
  };

  return (
    <nav
      role="navigation"
      aria-label="Pagination"
      className="flex flex-col items-center justify-between gap-3 sm:flex-row"
    >
      <p className="text-sm text-gray-500">
        Showing{" "}
        <span className="font-medium text-gray-700">{from ?? 0}</span> to{" "}
        <span className="font-medium text-gray-700">{to ?? 0}</span> of{" "}
        <span className="font-medium text-gray-700">{total}</span> results
      </p>

      <div className="flex items-center gap-1">
        {current > 1 ? (
          <Link
            href={urlFor(current - 1)}
            only={["invoices"]}
            preserveScroll
            rel="prev"
            aria-label="Previous page"
            className={linkClasses}
          >
            &larr;
          </Link>
        ) : (
          <span className={disabledClasses}>&larr;</span>
        )}

        {!pages.includes(1) && (
          <>
            <PageLink page={1} url={urlFor(1)} active={false} />
            {start > 2 && (
              <span className="inline-flex items-center px-1 py-1.5 text-sm text-gray-400">
                &hellip;
              </span>
            )}
          </>
        )}

        {pages.map((page) => (
          <PageLink
            key={page}
            page={page}
            url={urlFor(page)}
            active={page === current}
          />
        ))}

        {!pages.includes(last) && (
          <>
            {end < last - 1 && (
              <span className="inline-flex items-center px-1 py-1.5 text-sm text-gray-400">
                &hellip;
              </span>
            )}
            <PageLink page={last} url={urlFor(last)} active={false} />
          </>
        )}

        {current < last ? (
          <Link
            href={urlFor(current + 1)}
            only={["invoices"]}
            preserveScroll
            rel="next"
            aria-label="Next page"
            className={linkClasses}
          >
            &rarr;
          </Link>
        ) : (
          <span className={disabledClasses}>&rarr;</span>
        )}
      </div>
    </nav>
  );
}
