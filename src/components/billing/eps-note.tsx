export function EpsNote() {
  return (
    <>
      <img src="/images/eps/checkout.png" alt="Pay with EPS: Visa, Mastercard, American Express, bKash, Nagad, Rocket and others" width={1000} height={172} className="h-auto w-full max-w-md" />
      <p className="text-[15px] leading-6 text-slate-700">You go to the secure EPS page to pay, then come back here. Your payment is confirmed automatically, so there is no transaction ID to enter.</p>
      <p className="text-sm text-slate-500">
        Read our{" "}
        <a href="/refund-policy" target="_blank" rel="noopener" className="font-semibold text-brand-700 hover:underline">refund policy</a> and{" "}
        <a href="/privacy-policy" target="_blank" rel="noopener" className="font-semibold text-brand-700 hover:underline">privacy policy</a>.
      </p>
    </>
  );
}
