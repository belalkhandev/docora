import { Link, useForm } from "@inertiajs/react";
import { ArrowLeft } from "lucide-react";
import { useEffect, useState, type FormEvent } from "react";
import { AuthShell } from "@/components/portal/auth-shell";
import { OtpInput } from "@/components/portal/otp-input";
import { Button } from "@/components/ui/button";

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
    <AuthShell title="Enter code">
      <Link href="/patient/login" className="mb-6 inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-slate-800">
        <ArrowLeft className="h-4 w-4" aria-hidden /> Use a different number
      </Link>
      <h1 className="text-3xl font-extrabold tracking-tight">Enter your code</h1>
      <p className="mt-2 text-base leading-6 text-slate-600">
        We sent a 6 digit code to <span className="font-semibold text-slate-900">{phone}</span>.
      </p>

      <form onSubmit={submit} className="mt-8 space-y-5">
        <OtpInput
          value={form.data.code}
          onChange={(code) => {
            form.clearErrors("code");
            form.setData("code", code);
          }}
          invalid={Boolean(form.errors.code)}
        />
        {form.errors.code ? <p className="text-center text-sm text-rose-600">{form.errors.code}</p> : null}
        <Button type="submit" className="h-12 w-full text-base" disabled={form.processing || form.data.code.length < 6}>
          Log in
        </Button>
      </form>

      <div className="mt-6 text-center text-sm">
        <button
          type="button"
          onClick={sendAgain}
          disabled={wait > 0 || resend.processing}
          className="font-semibold text-[#0A5BD3] hover:underline disabled:cursor-not-allowed disabled:text-slate-400 disabled:no-underline"
        >
          {wait > 0 ? `Send again in ${wait}s` : "Send again"}
        </button>
      </div>
    </AuthShell>
  );
}

Verify.layout = (page: React.ReactNode) => page;
