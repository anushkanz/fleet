import { getTranslator } from '@/lib/i18n';
import { markDriverLeaveFormAction } from '@/app/actions/drivers';
import type { Driver } from '@/lib/jobs';

export async function DriverLeave({ drivers }: { drivers: Driver[] }) {
  const t = await getTranslator();
  const open = drivers.filter((driver) => !driver.cancelled);

  if (open.length === 0) {
    return null;
  }

  return (
    <section className="grid min-w-0 gap-3">
      <h2 className="text-lg font-medium">{t('Driver leave')}</h2>
      <p className="text-sm text-muted">
        {t(
          'Mark a driver on leave or not working. A driver on leave cannot be assigned. Overtime and allowances stay in the separate driver system for now.',
        )}
      </p>
      <ul className="grid min-w-0 gap-2">
        {open.map((driver) => (
          <li
            key={driver.id}
            className="flex min-w-0 flex-wrap items-center justify-between gap-2 rounded-control border border-line bg-surface p-3"
          >
            <span>
              {driver.name}
              {driver.not_working ? ` · ${t('On leave or not working')}` : ''}
            </span>
            <form action={markDriverLeaveFormAction}>
              <input type="hidden" name="driver" value={driver.id} />
              <input type="hidden" name="not_working" value={driver.not_working ? '0' : '1'} />
              <button
                type="submit"
                className="inline-flex min-h-11 items-center rounded-control border border-line px-3"
              >
                {driver.not_working ? t('Mark working') : t('Mark on leave')}
              </button>
            </form>
          </li>
        ))}
      </ul>
    </section>
  );
}
