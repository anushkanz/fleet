import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import {
  chartTypeFromSearch,
  pieSlices,
  type ChartType,
  type ComparisonRow,
  type PieChart,
} from '@/lib/report-charts';

const pieColours = ['#0f5f45', '#55635b', '#7a4d00', '#14613a', '#a32020', '#3d6b8c', '#8a5a2b'];

function chartHref(path: string, query: string, chart: ChartType): string {
  const params = new URLSearchParams(query);
  if (chart === 'bar') params.delete('chart');
  else params.set('chart', chart);
  const next = params.toString();
  return next ? `${path}?${next}` : path;
}

function polar(cx: number, cy: number, r: number, angle: number): { x: number; y: number } {
  return { x: cx + r * Math.cos(angle), y: cy + r * Math.sin(angle) };
}

function piePath(cx: number, cy: number, r: number, start: number, end: number): string {
  const from = polar(cx, cy, r, start);
  const to = polar(cx, cy, r, end);
  const large = end - start > Math.PI ? 1 : 0;
  return `M ${cx} ${cy} L ${from.x} ${from.y} A ${r} ${r} 0 ${large} 1 ${to.x} ${to.y} Z`;
}

function BarChart({
  rows,
  thisPeriod,
  previous,
  translate,
}: {
  rows: ComparisonRow[];
  thisPeriod: string;
  previous: string;
  translate: (text: string) => string;
}) {
  return (
    <ul className="grid gap-3">
      {rows.map((row) => {
        const max = Math.max(row.current, row.previous, 1);
        return (
          <li key={translate(row.label)} className="grid gap-1">
            <p className="text-sm font-medium">{translate(row.label)}</p>
            <div className="grid gap-1">
              <div className="grid grid-cols-[7rem_1fr_auto] items-center gap-2 text-sm">
                <span className="text-muted">{thisPeriod}</span>
                <span className="h-3 rounded-control bg-line">
                  <span
                    className="block h-3 rounded-control bg-accent"
                    style={{ width: `${(row.current / max) * 100}%` }}
                  />
                </span>
                <span>{row.currentLabel}</span>
              </div>
              <div className="grid grid-cols-[7rem_1fr_auto] items-center gap-2 text-sm">
                <span className="text-muted">{previous}</span>
                <span className="h-3 rounded-control bg-line">
                  <span
                    className="block h-3 rounded-control bg-ink/40"
                    style={{ width: `${(row.previous / max) * 100}%` }}
                  />
                </span>
                <span>{row.previousLabel}</span>
              </div>
            </div>
          </li>
        );
      })}
    </ul>
  );
}

function ColumnChart({
  title,
  rows,
  thisPeriod,
  previous,
  translate,
}: {
  title: string;
  rows: ComparisonRow[];
  thisPeriod: string;
  previous: string;
  translate: (text: string) => string;
}) {
  const groupWidth = 72;
  const width = Math.max(320, rows.length * groupWidth + 24);
  const height = 220;
  const plotTop = 16;
  const plotHeight = 140;
  const baseline = plotTop + plotHeight;

  return (
    <div className="grid gap-3">
      <p className="flex flex-wrap gap-4 text-sm">
        <span className="inline-flex items-center gap-2">
          <span className="inline-block h-3 w-3 rounded-control bg-accent" />
          {thisPeriod}
        </span>
        <span className="inline-flex items-center gap-2">
          <span className="inline-block h-3 w-3 rounded-control bg-ink/40" />
          {previous}
        </span>
      </p>
      <div className="overflow-x-auto">
        <svg
          role="img"
          aria-label={title}
          viewBox={`0 0 ${width} ${height}`}
          className="h-56 min-w-full"
        >
          {rows.map((row, index) => {
            const max = Math.max(row.current, row.previous, 1);
            const x = 16 + index * groupWidth;
            const currentHeight = (Math.max(row.current, 0) / max) * plotHeight;
            const previousHeight = (Math.max(row.previous, 0) / max) * plotHeight;
            return (
              <g key={`${row.label}-${index}`}>
                <rect
                  x={x}
                  y={baseline - currentHeight}
                  width={24}
                  height={currentHeight}
                  fill="#0f5f45"
                >
                  <title>{`${translate(row.label)} ${thisPeriod}: ${row.currentLabel}`}</title>
                </rect>
                <rect
                  x={x + 28}
                  y={baseline - previousHeight}
                  width={24}
                  height={previousHeight}
                  fill="#17211c"
                  fillOpacity={0.4}
                >
                  <title>{`${translate(row.label)} ${previous}: ${row.previousLabel}`}</title>
                </rect>
                <text x={x + 26} y={baseline + 18} textAnchor="middle" fontSize="11" fill="#17211c">
                  {translate(row.label).length > 12
                    ? `${translate(row.label).slice(0, 11)}…`
                    : translate(row.label)}
                </text>
              </g>
            );
          })}
        </svg>
      </div>
      <ul className="grid gap-1 text-sm">
        {rows.map((row, index) => (
          <li key={`${row.label}-${index}`}>
            {translate(row.label)}: {thisPeriod} {row.currentLabel} · {previous} {row.previousLabel}
          </li>
        ))}
      </ul>
    </div>
  );
}

function PieFigure({
  chart,
  empty,
  translate,
}: {
  chart: PieChart;
  empty: string;
  translate: (text: string) => string;
}) {
  const slices = pieSlices(chart.rows);
  const title = translate(chart.title);

  if (slices.length === 0) {
    return (
      <div className="grid gap-2">
        <h3 className="font-medium">{title}</h3>
        <p className="text-muted">{empty}</p>
      </div>
    );
  }

  const cx = 90;
  const cy = 90;
  const r = 72;
  let angle = -Math.PI / 2;

  return (
    <div className="grid gap-3">
      <h3 className="font-medium">{title}</h3>
      <div className="flex flex-wrap items-start gap-4">
        <svg role="img" aria-label={title} viewBox="0 0 180 180" className="h-44 w-44 shrink-0">
          {slices.length === 1 && slices[0] ? (
            <circle cx={cx} cy={cy} r={r} fill={pieColours[0]}>
              <title>{`${translate(slices[0].label)}: ${slices[0].valueLabel}`}</title>
            </circle>
          ) : (
            slices.map((slice, index) => {
              const sweep = slice.share * Math.PI * 2;
              const start = angle;
              const end = angle + sweep;
              angle = end;
              return (
                <path
                  key={`${slice.label}-${index}`}
                  d={piePath(cx, cy, r, start, end)}
                  fill={pieColours[index % pieColours.length]}
                >
                  <title>{`${translate(slice.label)}: ${slice.valueLabel}`}</title>
                </path>
              );
            })
          )}
        </svg>
        <ul className="grid gap-1 text-sm">
          {slices.map((slice, index) => (
            <li key={`${slice.label}-${index}`} className="flex items-center gap-2">
              <span
                className="inline-block h-3 w-3 shrink-0 rounded-control"
                style={{ background: pieColours[index % pieColours.length] }}
              />
              <span>
                {translate(slice.label)}: {slice.valueLabel} ({Math.round(slice.share * 100)}%)
              </span>
            </li>
          ))}
        </ul>
      </div>
    </div>
  );
}

export async function ReportChart({
  title,
  rows,
  pies,
  chart,
  path,
  query,
}: {
  title: string;
  rows: ComparisonRow[];
  pies?: PieChart[];
  chart?: string;
  path: string;
  query: string;
}) {
  const t = await getTranslator();
  const allowPie = Boolean(pies && pies.length > 0);
  const kind = chartTypeFromSearch(chart, allowPie);
  const options: ChartType[] = allowPie ? ['bar', 'column', 'pie'] : ['bar', 'column'];
  const labels = { bar: t('Bar'), column: t('Column'), pie: t('Pie') };

  return (
    <section className="grid gap-3">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-lg font-medium">{title}</h2>
        <div role="group" aria-label={t('Chart type')} className="flex flex-wrap gap-2">
          {options.map((option) => (
            <Link
              key={option}
              href={chartHref(path, query, option)}
              aria-current={kind === option ? 'true' : undefined}
              className={
                kind === option
                  ? 'inline-flex min-h-11 items-center rounded-control bg-accent px-3 font-medium text-accent-ink'
                  : 'inline-flex min-h-11 items-center rounded-control border border-line bg-surface px-3 font-medium'
              }
            >
              {labels[option]}
            </Link>
          ))}
        </div>
      </div>
      {kind === 'bar' && (
        <BarChart
          rows={rows}
          thisPeriod={t('This period')}
          previous={t('Previous')}
          translate={t}
        />
      )}
      {kind === 'column' && (
        <ColumnChart
          title={title}
          rows={rows}
          thisPeriod={t('This period')}
          previous={t('Previous')}
          translate={t}
        />
      )}
      {kind === 'pie' &&
        pies?.map((pie) => (
          <PieFigure key={pie.title} chart={pie} empty={t('No figures to chart.')} translate={t} />
        ))}
    </section>
  );
}
