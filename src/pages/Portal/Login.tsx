import { useForm } from "@inertiajs/react";
import { ArrowRight, LoaderCircle } from "lucide-react";
import type { FormEvent } from "react";
import { AuthShell, authButtonClass } from "@/components/portal/auth-shell";

const localNumber = (raw: string) => {
  let digits = raw.replace(/\D/g, "");
  if (digits.startsWith("880")) digits = digits.slice(2);
  return digits.slice(0, 11);
};

export default function Login() {
  const form = useForm({ phone: "" });

  const submit = (event: FormEvent) => {
    event.preventDefault();
    form.post("/patient/login");
  };

  return (
    <AuthShell
      title="Log in"
      heading="Welcome back"
      description="Log in with your mobile number. We will text you a code, no password needed."
    >
      <form onSubmit={submit} className="space-y-5" noValidate>
        <div>
          <label htmlFor="phone" className="mb-2 block text-sm font-semibold text-slate-700">
            Mobile number
          </label>
          <div
            className={`flex h-13 items-stretch overflow-hidden rounded-xl border bg-white transition-[border-color,box-shadow] focus-within:ring-4 focus-within:ring-[#0A5BD3]/15 ${form.errors.phone ? "border-rose-400" : "border-slate-300 focus-within:border-[#0A5BD3]"}`}
          >
            <span className="flex shrink-0 items-center border-r border-slate-200 bg-slate-50 px-4 text-base font-semibold text-slate-700" aria-hidden>
              +88
            </span>
            <input
              id="phone"
              name="phone"
              type="tel"
              inputMode="numeric"
              autoComplete="tel-national"
              autoFocus
              placeholder="01712345678"
              value={form.data.phone}
              onChange={(event) => {
                form.clearErrors("phone");
                form.setData("phone", localNumber(event.target.value));
              }}
              aria-invalid={Boolean(form.errors.phone)}
              aria-describedby={form.errors.phone ? "phone-error" : "phone-hint"}
              className="min-w-0 flex-1 bg-transparent px-4 text-base tracking-wide text-slate-900 placeholder:tracking-normal placeholder:text-slate-400 focus:outline-none"
            />
          </div>
          {form.errors.phone ? (
            <p id="phone-error" className="mt-2 text-sm text-rose-600">
              {form.errors.phone}
            </p>
          ) : (
            <p id="phone-hint" className="sr-only">
              Bangladesh number, country code +88 is added for you.
            </p>
          )}
        </div>

        <button type="submit" className={authButtonClass} disabled={form.processing || form.data.phone.trim() === ""}>
          {form.processing ? (
            <>
              <LoaderCircle className="h-5 w-5 animate-spin" aria-hidden /> Sending code
            </>
          ) : (
            <>
              Send code <ArrowRight className="h-5 w-5" aria-hidden />
            </>
          )}
        </button>
      </form>
    </AuthShell>
  );
}

Login.layout = (page: React.ReactNode) => page;
