'use client';

import { useId, type ComponentProps } from 'react';

/** A labelled input. The hint and the error are read out with the input. */
export function Field({
  label,
  hint,
  error,
  id,
  ...props
}: ComponentProps<'input'> & { label: string; hint?: string; error?: string }) {
  const fallback = useId();
  const inputId = id ?? fallback;
  const described = [hint && `${inputId}-hint`, error && `${inputId}-error`].filter(Boolean);

  return (
    <div className="grid gap-1">
      <label htmlFor={inputId} className="text-sm font-medium">
        {label}
      </label>
      {hint && (
        <p id={`${inputId}-hint`} className="text-sm text-muted">
          {hint}
        </p>
      )}
      <input
        id={inputId}
        aria-invalid={error ? true : undefined}
        aria-describedby={described.join(' ') || undefined}
        className={`min-h-11 w-full min-w-0 rounded-control border bg-surface px-3 text-sm focus-visible:outline-2 focus-visible:outline-accent ${error ? 'border-danger' : 'border-line'}`}
        {...props}
      />
      {error && (
        <p id={`${inputId}-error`} className="text-sm text-danger">
          {error}
        </p>
      )}
    </div>
  );
}
