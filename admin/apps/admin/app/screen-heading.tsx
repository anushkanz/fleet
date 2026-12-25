import type { ReactNode } from 'react';
import { HelpButton } from './help-button';

export async function ScreenHeading({
  title,
  screen,
  action,
}: {
  title: string;
  screen: string;
  action?: ReactNode;
}) {
  return (
    <div className="flex flex-wrap items-center justify-between gap-3">
      <h1 className="text-2xl font-semibold">{title}</h1>
      <div className="flex flex-wrap items-center gap-2">
        {action}
        <HelpButton screen={screen} />
      </div>
    </div>
  );
}
