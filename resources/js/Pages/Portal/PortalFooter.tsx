import { t } from "../../lib/i18n";

interface PortalFooterProps {
  termsUrl: string | null;
  privacyUrl: string | null;
}

export default function PortalFooter({ termsUrl, privacyUrl }: PortalFooterProps) {
  return (
    <footer className="mt-12 flex flex-col items-start justify-between gap-2 border-t border-gray-200 py-6 text-sm text-gray-500 sm:flex-row sm:items-center dark:border-gray-800 dark:text-gray-400">
      <span>{t("footer.note")}</span>

      {(termsUrl || privacyUrl) && (
        <div className="flex items-center gap-2">
          {termsUrl && (
            <a href={termsUrl} className="transition-colors hover:text-gray-900 dark:hover:text-gray-100">
              {t("footer.terms")}
            </a>
          )}
          {termsUrl && privacyUrl && <span aria-hidden="true" className="text-gray-300 dark:text-gray-600">·</span>}
          {privacyUrl && (
            <a href={privacyUrl} className="transition-colors hover:text-gray-900 dark:hover:text-gray-100">
              {t("footer.privacy")}
            </a>
          )}
        </div>
      )}
    </footer>
  );
}
