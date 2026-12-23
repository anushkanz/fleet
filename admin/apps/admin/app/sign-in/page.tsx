import Link from 'next/link';
import { HelpButton } from '../help-button';
import { SignInForm } from './form';

export default function SignInPage() {
  return (
    <main className="mx-auto grid min-h-dvh max-w-sm content-center gap-6 p-6">
      <div className="flex items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold">Fleet</h1>
          <p className="text-muted">Sign in with your staff email and password.</p>
        </div>
        <HelpButton screen="/sign-in" />
      </div>
      <SignInForm />
      <p>
        <Link href="/forgot-password" className="text-accent underline">
          Forgot password
        </Link>
      </p>
    </main>
  );
}
