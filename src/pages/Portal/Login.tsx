import { useForm } from "@inertiajs/react";
import { Smartphone } from "lucide-react";
import type { FormEvent } from "react";
import { AuthShell } from "@/components/portal/auth-shell";
import { Button } from "@/components/ui/button";

export default function Login() {
  const form = useForm({ phone: "" });

  const submit = (event: FormEvent) => {
    event.preventDefault();
    form.post("/patient/login");
  };

  return (
    <AuthShell title="Log in">
      <h1 className="text-3xl font-extrabold tracking-tight">Welcome back</h1>
      <p className="mt-2 text-base leading-6 text-slate-600">Log in with your mobile number. We will text you a code, no password needed.</p>

      <form onSubmit={submit} className="mt-8 space-y-5">
        <div>
          <label htmlFor="phone" className="mb-1.5 block text-sm font-semibold text-slate-700">
            Mobile number
          </label>
          <div className="relative">
            <Smartphone className="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" aria-hidden />
            <input
              id="phone"
              type="tel"
              inputMode="tel"
              autoComplete="tel"
              autoFocus
              placeholder="01712345678"
              value={form.data.phone}
              onChange={(event) => form.setData("phone", event.target.value)}
              aria-invalid={Boolean(form.errors.phone)}
              className={`h-12 w-full rounded-xl border bg-white pl-11 pr-4 text-base text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0A5BD3]/20 ${form.errors.phone ? "border-rose-400" : "border-slate-300 focus:border-[#0A5BD3]"}`}
            />
          </div>
          {form.errors.phone ? <p className="mt-1.5 text-sm text-rose-600">{form.errors.phone}</p> : null}
        </div>
        <Button type="submit" className="h-12 w-full text-base" disabled={form.processing || form.data.phone.trim() === ""}>
          Send code
        </Button>
      </form>
    </AuthShell>
  );
}

Login.layout = (page: React.ReactNode) => page;
