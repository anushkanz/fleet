'use client';

import type { ReactNode } from 'react';

const looks = {
  danger: 'bg-danger-surface text-danger',
  warning: 'bg-warning-surface text-warning',
  success: 'bg-success-surface text-success',
};

/** A message about what just happened. Problems interrupt a screen reader; the rest wait their turn. */
export function Notice({ look, children }: { look: keyof typeof looks; children: ReactNode }) {
  return (
    <div
      role={look === 'danger' ? 'alert' : 'status'}
      className={`rounded-control border border-line p-3 text-sm ${looks[look]}`}
    >
      {children}
    </div>
  );
}
