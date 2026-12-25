'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import {
  previewImportAction,
  saveImportAction,
  uploadImportFilesAction,
} from '@/app/actions/imports';
import { importKinds } from '@/lib/imports';

export function ImportForm() {
  const t = useT();
  const [preview, previewAction, previewPending] = useActionState(previewImportAction, null);
  const [saveState, saveAction, savePending] = useActionState(saveImportAction, null);
  const [uploadState, uploadAction, uploadPending] = useActionState(uploadImportFilesAction, null);

  return (
    <div className="grid min-w-0 gap-6">
      <form action={uploadAction} className="grid max-w-md gap-4">
        <h2 className="text-lg font-medium">{t('Document files')}</h2>
        <p className="text-sm text-muted">
          {t(
            'Upload each document file first. Put the same file name in the documents spreadsheet.',
          )}
        </p>
        {uploadState && uploadState !== 'uploaded' && <Notice look="danger">{uploadState}</Notice>}
        {uploadState === 'uploaded' && (
          <Notice look="success">{t('Document files uploaded.')}</Notice>
        )}
        <label className="grid gap-1">
          <span className="font-medium">{t('Files')}</span>
          <input
            name="files"
            type="file"
            multiple
            accept=".pdf,.jpg,.jpeg,.png,.heic"
            className="min-h-11 w-full min-w-0"
          />
        </label>
        <Button type="submit" busy={uploadPending}>
          {t('Upload files')}
        </Button>
      </form>

      <form action={previewAction} className="grid max-w-md gap-4">
        <h2 className="text-lg font-medium">{t('Spreadsheet')}</h2>
        <label className="grid gap-1">
          <span className="font-medium">{t('Import')}</span>
          <select
            name="kind"
            defaultValue="vehicles"
            className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
          >
            {importKinds.map((item) => (
              <option key={item.value} value={item.value}>
                {t(item.label)}
              </option>
            ))}
          </select>
        </label>
        <label className="grid gap-1">
          <span className="font-medium">{t('Spreadsheet')}</span>
          <input
            name="file"
            type="file"
            required
            accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
            className="min-h-11 w-full min-w-0"
          />
        </label>
        <Button type="submit" busy={previewPending}>
          {t('Preview')}
        </Button>
      </form>

      {typeof preview === 'string' && <Notice look="danger">{preview}</Notice>}
      {preview && typeof preview !== 'string' && (
        <section className="grid min-w-0 gap-3">
          {preview.problems.length > 0 ? (
            <>
              <Notice look="danger">{t('Nothing was saved. Fix every problem by row.')}</Notice>
              <ul className="grid gap-2">
                {preview.problems.map((problem) => (
                  <li key={problem.row} className="break-words text-sm">
                    {t('Row')} {problem.row}: {problem.messages.join(' ')}
                  </li>
                ))}
              </ul>
            </>
          ) : (
            <Notice look="success">
              {preview.rows.length} {t('rows are ready to import.')}
            </Notice>
          )}
        </section>
      )}

      <form action={saveAction} className="grid max-w-md gap-4">
        {saveState && saveState !== 'saved' && <Notice look="danger">{saveState}</Notice>}
        {saveState === 'saved' && <Notice look="success">{t('Import saved.')}</Notice>}
        <label className="grid gap-1">
          <span className="font-medium">{t('Import to save')}</span>
          <select
            name="kind"
            defaultValue="vehicles"
            className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
          >
            {importKinds.map((item) => (
              <option key={item.value} value={item.value}>
                {t(item.label)}
              </option>
            ))}
          </select>
        </label>
        <label className="grid gap-1">
          <span className="font-medium">{t('Spreadsheet to save')}</span>
          <input
            name="file"
            type="file"
            required
            accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
            className="min-h-11 w-full min-w-0"
          />
        </label>
        <Button type="submit" busy={savePending}>
          {t('Import')}
        </Button>
      </form>
    </div>
  );
}
