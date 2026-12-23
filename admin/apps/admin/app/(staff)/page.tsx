import { readUser } from '@/lib/session';
import { roleLabel } from '@/lib/roles';

export default async function HomePage() {
  const user = await readUser();

  return (
    <main className="grid gap-2">
      <h1 className="text-2xl font-semibold">Home</h1>
      <p className="text-muted">{`Signed in as ${user?.name}, ${user ? roleLabel(user.role) : ''}.`}</p>
    </main>
  );
}
