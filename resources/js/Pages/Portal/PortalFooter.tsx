interface PortalFooterProps {
  termsUrl: string | null;
  privacyUrl: string | null;
}

export default function PortalFooter({ termsUrl, privacyUrl }: PortalFooterProps) {
  return (
    <footer className="mt-12 flex flex-col items-start justify-between gap-2 border-t border-gray-200 py-6 text-sm text-gray-500 sm:flex-row sm:items-center">
      <span>Manage your subscription from this page at any time.</span>

      {(termsUrl || privacyUrl) && (
        <div className="flex items-center gap-2">
          {termsUrl && (
            <a href={termsUrl} className="transition-colors hover:text-gray-900">
              Terms of Service
            </a>
          )}
          {termsUrl && privacyUrl && <span className="text-gray-300">·</span>}
          {privacyUrl && (
            <a href={privacyUrl} className="transition-colors hover:text-gray-900">
              Privacy Policy
            </a>
          )}
        </div>
      )}
    </footer>
  );
}
