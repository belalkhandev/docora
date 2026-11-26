import { Link, useForm } from "@inertiajs/react";
import { ArrowLeft, LoaderCircle, MessageSquareText } from "lucide-react";
import { useEffect, useState, type FormEvent } from "react";
import { AuthShell, authButtonClass } from "@/components/portal/auth-shell";
import { OtpInput } from "@/components/portal/otp-input";

export default function Verify({ phone, resendIn }: { phone: string; resendIn: number }) {
  const form = useForm({ code: "" });
  const resend = useForm({ phone });
  const [wait, setWait] = useState(resendIn);

  useEffect(() => {
    if (wait <= 0) return;
    const timer = window.setTimeout(() => setWait((seconds) => seconds - 1), 1000);

    return () => window.clearTimeout(timer);
  }, [wait]);

  const submit = (event?: FormEvent) => {
    event?.preventDefault();
    form.post("/patient/verify");
  };

  useEffect(() => {
    if (form.data.code.length === 6 && !form.processing && !form.errors.code) form.post("/patient/verify");
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [form.data.code]);

  const sendAgain = () =>
    resend.post("/patient/login", {
      preserveScroll: true,
      onSuccess: () => setWait(60),
    });

  return (
    <AuthShell
      title="Enter code"
      icon={MessageSquareText}
      heading="Enter your code"
      description={
        <>
          We sent a 6 digit code to <span className="font-semibold whitespace-nowrap text-slate-900">{phone}</span>.
        </>
      }
    >
      <form onSubmit={submit} className="space-y-5">
        <OtpInput
          value={form.data.code}
          onChange={(code) => {
            form.clearErrors("code");
            form.setData("code", code);
          }}
          invalid={Boolean(form.errors.code)}
        />
        {form.errors.code ? <p className="text-center text-sm text-rose-600">{form.errors.code}</p> : null}
        <button type="submit" className={authButtonClass} disabled={form.processing || form.data.code.length < 6}>
          {form.processing ? (
            <>
              <LoaderCircle className="h-5 w-5 animate-spin" aria-hidden /> Checking
            </>
          ) : (
            "Log in"
          )}
        </button>
      </form>

      <div className="mt-6 flex flex-col items-center gap-3 text-sm">
        <p className="text-slate-500">
          Didn't get it?{" "}
          <button
            type="button"
            onClick={sendAgain}
            disabled={wait > 0 || resend.processing}
            className="font-semibold text-[#0A5BD3] hover:underline disabled:cursor-not-allowed disabled:text-slate-400 disabled:no-underline"
          >
            {wait > 0 ? `Send again in ${wait}s` : "Send again"}
          </button>
        </p>
        <Link href="/patient/login" className="inline-flex items-center gap-1.5 font-semibold text-slate-500 hover:text-slate-800">
          <ArrowLeft className="h-4 w-4" aria-hidden /> Use a different number
        </Link>
      </div>
    </AuthShell>
  );
}

Verify.layout = (page: React.ReactNode) => page;
