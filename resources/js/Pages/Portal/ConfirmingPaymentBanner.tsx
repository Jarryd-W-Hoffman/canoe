import Banner from "../../Components/Banner";

/**
 * Shown across the top while the portal waits for Paddle to confirm a
 * checkout the customer has paid for.
 */
export default function ConfirmingPaymentBanner() {
  return (
    <div className="border-b border-amber-200 bg-amber-50">
      <div className="mx-auto flex max-w-6xl items-center gap-3 px-4 py-4 text-sm text-amber-800 sm:px-6 lg:px-8">
        <Banner tone="amber" spinning>
          We are confirming your payment. Your subscription will appear
          here shortly.
        </Banner>
      </div>
    </div>
  );
}
