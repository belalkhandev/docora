import { Link, useForm } from "@inertiajs/react";
import { useEffect, useState, type FormEvent } from "react";
import { PortalLayout } from "@/components/portal/portal-layout";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Field, Input } from "@/components/ui/field";

export default function Verify({ phone, resendIn }: { phone: string; resendIn: number }) {
  const form = useForm({ code: "" });
  const resend = useForm({ phone });
  const [wait, setWait] = useState(resendIn);

  useEffect(() => {
    if (wait <= 0) return;
    const timer = window.setTimeout(() => setWait((seconds) => seconds - 1), 1000);

    return () => window.clearTimeout(timer);
  }, [wait]);

  const submit = (event: FormEvent) => {
    event.preventDefault();
    form.post("/patient/verify");
  };

  const sendAgain = () =>
    resend.post("/patient/login", {
      preserveScroll: true,
      onSuccess: () => setWait(60),
    });

  return (
    <PortalLayout title="Enter code">
      <Card className="mx-auto max-w-md p-6 sm:p-8">
        <h1 className="text-xl font-semibold">Enter your code</h1>
        <p className="mt-1 text-sm text-slate-500">
          We sent a 6 digit code to <span className="font-medium text-slate-700">{phone}</span>.
        </p>
        <form onSubmit={submit} className="mt-6 space-y-4">
          <Field label="Code" htmlFor="code" error={form.errors.code}>
            <Input
              id="code"
              inputMode="numeric"
              autoComplete="one-time-code"
              autoFocus
              maxLength={6}
              className="text-center text-lg tracking-[0.4em]"
              value={form.data.code}
              onChange={(event) => form.setData("code", event.target.value.replace(/\D/g, ""))}
              aria-invalid={Boolean(form.errors.code)}
            />
          </Field>
          <Button type="submit" className="w-full" disabled={form.processing || form.data.code.length < 6}>
            Log in
          </Button>
        </form>
        <div className="mt-5 flex items-center justify-between text-sm">
          <Link href="/patient/login" className="text-slate-500 hover:text-slate-800">
            Use a different number
          </Link>
          <button
            type="button"
            onClick={sendAgain}
            disabled={wait > 0 || resend.processing}
            className="font-medium text-brand-700 hover:underline disabled:cursor-not-allowed disabled:text-slate-400 disabled:no-underline"
          >
            {wait > 0 ? `Send again in ${wait}s` : "Send again"}
          </button>
        </div>
      </Card>
    </PortalLayout>
  );
}

Verify.layout = (page: React.ReactNode) => page;
