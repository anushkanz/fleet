'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { saveSettingsAction } from '@/app/actions/lists';
import type { Settings } from '@/lib/lists';

export function SettingsForm({ settings }: { settings: Settings }) {
  const t = useT();
  const [state, action, pending] = useActionState(saveSettingsAction, null);

  return (
    <form action={action} className="grid max-w-md gap-4">
      {state === 'saved' && <Notice look="success">{t('Settings saved.')}</Notice>}
      {state && state !== 'saved' && <Notice look="danger">{state}</Notice>}
      <Field
        label={t('Reminder days')}
        name="reminder_days"
        hint={t('Days before a due date, separated by commas.')}
        defaultValue={settings.reminder_days.join(', ')}
      />
      <Field
        label={t('Daily email time')}
        name="daily_email_time"
        type="time"
        hint={t('Asia/Colombo.')}
        defaultValue={settings.daily_email_time ?? ''}
      />
      <label className="flex items-center gap-2">
        <input type="checkbox" name="second_review" defaultChecked={settings.second_review} />
        {t('Second review step')}
      </label>
      <Button type="submit" busy={pending}>
        {t('Save settings')}
      </Button>
    </form>
  );
}
