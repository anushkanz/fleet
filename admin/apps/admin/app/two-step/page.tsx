import { redirect } from 'next/navigation';
import { HelpButton } from '../help-button';
import { readChallenge, readSetup } from '@/lib/session';
import { TwoStepForm } from './form';

export default async function TwoStepPage() {
  const setup = await readSetup();
  const challenge = await readChallenge();
  if (!setup && !challenge) redirect('/sign-in');

  return (
    <main className="mx-auto grid min-h-dvh max-w-sm content-center gap-6 p-6">
      <div className="flex items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold">Two-step login</h1>
          <p className="text-muted">
            {setup
              ? 'Add this account to your authenticator app, then enter the code it shows.'
              : 'Enter the code from your authenticator app.'}
          </p>
        </div>
        <HelpButton screen="/two-step" />
      </div>
      {setup && (
        <div className="grid gap-2 rounded-control border border-line bg-surface p-3 text-sm">
          <p>
            Secret: <span className="font-mono break-all">{setup.secret}</span>
          </p>
          <p className="break-all text-muted">{setup.otpauthUrl}</p>
        </div>
      )}
      <TwoStepForm />
    </main>
  );
}
