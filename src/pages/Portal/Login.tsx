import { useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import { PortalLayout } from "@/components/portal/portal-layout";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Field, Input } from "@/components/ui/field";

export default function Login() {
  const form = useForm({ phone: "" });

  const submit = (event: FormEvent) => {
    event.preventDefault();
    form.post("/patient/login");
  };

  return (
    <PortalLayout title="Log in">
      <Card className="mx-auto max-w-md p-6 sm:p-8">
        <h1 className="text-xl font-semibold">Your health records</h1>
        <p className="mt-1 text-sm text-slate-500">Enter your mobile number and we will text you a code.</p>
        <form onSubmit={submit} className="mt-6 space-y-4">
          <Field label="Mobile number" htmlFor="phone" error={form.errors.phone}>
            <Input
              id="phone"
              type="tel"
              inputMode="tel"
              autoComplete="tel"
              autoFocus
              placeholder="01712345678"
              value={form.data.phone}
              onChange={(event) => form.setData("phone", event.target.value)}
              aria-invalid={Boolean(form.errors.phone)}
            />
          </Field>
          <Button type="submit" className="w-full" disabled={form.processing || form.data.phone.trim() === ""}>
            Send code
          </Button>
        </form>
      </Card>
    </PortalLayout>
  );
}

Login.layout = (page: React.ReactNode) => page;
