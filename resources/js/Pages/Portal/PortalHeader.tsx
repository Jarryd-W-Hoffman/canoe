import { usePage } from "@inertiajs/react";

import { ArrowLeftIcon } from "../../Components/Icons";
import { t } from "../../lib/i18n";

/**
 * The brand, and the way back to the application the customer came from.
 */
export default function PortalHeader({ dashboardUrl }: { dashboardUrl: string }) {
  const { brand, appName } = usePage().props;

  // The server has already fallen back to the name where there is no logo.
  const showLogo = Boolean(brand?.logo) && brand?.display !== "name";
  const showName = !showLogo || brand?.display !== "logo";

  return (
    <header className="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
      <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-5 sm:px-6 lg:px-8">
        <a
          href={dashboardUrl}
          className="flex items-center gap-3 text-base font-semibold text-gray-900 dark:text-gray-100"
        >
          {showLogo && (
            <picture>
              {brand.logoDark && (
                <source srcSet={brand.logoDark} media="(prefers-color-scheme: dark)" />
              )}
              <img
                src={brand.logo ?? undefined}
                // Beside the name the logo is decoration; alone it is the name.
                alt={showName ? "" : appName}
                className="h-7 w-auto"
              />
            </picture>
          )}
          {showName && <span>{appName}</span>}
        </a>

        <a
          href={dashboardUrl}
          className="inline-flex items-center gap-2 rounded-lg py-2 text-sm font-medium text-gray-600 transition-colors hover:text-gray-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-400 dark:text-gray-400 dark:hover:text-gray-100"
        >
          <ArrowLeftIcon className="h-4 w-4" aria-hidden="true" />
          {t("return")}
        </a>
      </div>
    </header>
  );
}
