'use client';

import { useId, type ComponentProps } from 'react';

const ACCEPT = '.pdf,.jpg,.jpeg,.png,.heic,application/pdf,image/jpeg,image/png,image/heic';

/** A labelled file input for PDF, JPG, PNG and HEIC files up to 20 MB. */
export function FileUpload({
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
      <label htmlFor={inputId} className="font-medium">
        {label}
      </label>
      {hint && (
        <p id={`${inputId}-hint`} className="text-sm text-muted">
          {hint}
        </p>
      )}
      <input
        id={inputId}
        type="file"
        accept={ACCEPT}
        aria-invalid={error ? true : undefined}
        aria-describedby={described.join(' ') || undefined}
        className={`min-h-11 rounded-control border bg-surface px-3 py-2 focus-visible:outline-2 focus-visible:outline-accent ${error ? 'border-danger' : 'border-line'}`}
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
