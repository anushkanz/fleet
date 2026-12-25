import { getTranslator } from '@/lib/i18n';
import { Notice } from '@fleet/ui';
import { formatCostLkr, fuelMethodLabel, type FuelFill } from '@/lib/fuel';

export async function FuelList({ fills, empty }: { fills: FuelFill[]; empty: string }) {
  const t = await getTranslator();

  if (fills.length === 0) {
    return <p className="text-muted">{t(empty)}</p>;
  }

  return (
    <div className="min-w-0 overflow-x-auto">
      <table className="min-w-full border-collapse text-sm">
        <thead>
          <tr>
            {['Date', 'Mileage', 'Litres', 'Cost LKR', 'Method', 'Full tank', 'Km per litre'].map(
              (heading) => (
                <th key={heading} className="border border-line bg-surface p-2 text-left">
                  {t(heading)}
                </th>
              ),
            )}
          </tr>
        </thead>
        <tbody>
          {fills.map((fill) => (
            <tr key={fill.id}>
              <td className="border border-line p-2 align-top">
                {fill.date}
                {fill.cancelled ? ` · ${t('Cancelled')}` : ''}
              </td>
              <td className="border border-line p-2 align-top">{fill.mileage} km</td>
              <td className="border border-line p-2 align-top">{fill.litres}</td>
              <td className="border border-line p-2 align-top">{formatCostLkr(fill.cost)}</td>
              <td className="border border-line p-2 align-top">
                {t(fuelMethodLabel(fill.method))}
                {fill.card_last_four ? ` · ${fill.card_last_four}` : ''}
                {fill.coupon_code ? ` · ${fill.coupon_code}` : ''}
              </td>
              <td className="border border-line p-2 align-top">
                {fill.full_tank ? t('Yes') : t('No')}
              </td>
              <td className="border border-line p-2 align-top">
                {fill.km_per_litre ?? '—'}
                {fill.warnings.length > 0 && (
                  <Notice look="warning">
                    {fill.warnings.map((warning) => t(warning.message)).join(' ')}
                  </Notice>
                )}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
