import { ScreenHeading } from '../screen-heading';
import { readUser } from '@/lib/session';
import { roleLabel } from '@/lib/roles';

export default async function HomePage() {
  const user = await readUser();

  return (
    <main className="grid gap-2">
      <ScreenHeading title="Home" screen="/" />
      <p className="text-muted">{`Signed in as ${user?.name}, ${user ? roleLabel(user.role) : ''}.`}</p>
    </main>
  );
}
