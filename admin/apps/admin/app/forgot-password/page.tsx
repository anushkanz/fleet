import Link from 'next/link';
import { HelpButton } from '../help-button';
import { ForgotPasswordForm } from './form';

export default function ForgotPasswordPage() {
  return (
    <main className="mx-auto grid min-h-dvh max-w-sm content-center gap-6 p-6">
      <div className="flex items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold">Forgot password</h1>
          <p className="text-muted">We will email a set-password link if the account is active.</p>
        </div>
        <HelpButton screen="/forgot-password" />
      </div>
      <ForgotPasswordForm />
      <p>
        <Link href="/sign-in" className="text-accent underline">
          Back to sign in
        </Link>
      </p>
    </main>
  );
}
