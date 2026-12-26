import { cn } from "@/lib/utils";

export type PaymentNotice = "paid" | "review" | "checking" | "unpaid";

const notices: Record<PaymentNotice, { good: boolean; title: string; body: string }> = {
  paid: { good: true, title: "Payment received.", body: "Thank you." },
  review: { good: false, title: "We received your payment, but need to check it.", body: "Our team is looking at it and will update your account." },
  checking: { good: false, title: "We are still confirming your payment.", body: "It is added once EPS confirms it, usually within a few minutes. Please do not pay again." },
  unpaid: { good: false, title: "The payment was not completed.", body: "You can try again. If money left your account, wait a few minutes: we keep checking with EPS." },
};

export function PaymentNoticeBanner({ notice, paid }: { notice: PaymentNotice | null; paid: string }) {
  if (!notice) return null;
  const { good, title, body } = notices[notice];

  return (
    <section role="status" className={cn("mb-6 rounded-xl border px-5 py-4 text-[15px]", good ? "border-emerald-200 bg-emerald-50 text-emerald-900" : "border-amber-200 bg-amber-50 text-amber-900")}>
      <strong>{title}</strong> {body} {notice === "paid" ? paid : null}
    </section>
  );
}
