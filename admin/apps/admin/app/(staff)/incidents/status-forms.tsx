'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import {
  cancelIncidentAction,
  claimClaimedAction,
  claimPaidAction,
  claimRefusedAction,
  closeFineAction,
  courtFineAction,
  payFineAction,
} from '@/app/actions/incidents';
import type { ClaimStatus, FineStatus } from '@/lib/incidents';

export function FineStatusForms({ id, status }: { id: string; status: FineStatus }) {
  const t = useT();
  const pay = payFineAction.bind(null, id);
  const court = courtFineAction.bind(null, id);
  const close = closeFineAction.bind(null, id);
  const [payError, payAction, payPending] = useActionState(pay, null);
  const [courtError, courtAction, courtPending] = useActionState(court, null);
  const [closeError, closeAction, closePending] = useActionState(close, null);

  return (
    <div className="grid gap-4">
      {(status === 'open' || status === 'court_appearance_needed') && (
        <form action={payAction} className="grid max-w-md gap-3">
          {payError && <Notice look="danger">{payError}</Notice>}
          <Field label={t('Closed month reason')} name="reason" />
          <Button type="submit" busy={payPending}>
            {t('Mark fine paid')}
          </Button>
        </form>
      )}
      {status === 'open' && (
        <form action={courtAction} className="grid max-w-md gap-3">
          {courtError && <Notice look="danger">{courtError}</Notice>}
          <Field label={t('Closed month reason')} name="reason" />
          <Button type="submit" look="secondary" busy={courtPending}>
            {t('Court appearance needed')}
          </Button>
        </form>
      )}
      {status === 'court_appearance_needed' && (
        <form action={closeAction} className="grid max-w-md gap-3">
          <h2 className="text-lg font-medium">{t('Close fine without payment')}</h2>
          {closeError && <Notice look="danger">{closeError}</Notice>}
          <Field label={t('Details')} name="details" required />
          <Field label={t('Closed month reason')} name="reason" />
          <Button type="submit" look="secondary" busy={closePending}>
            {t('Close fine without payment')}
          </Button>
        </form>
      )}
    </div>
  );
}

export function ClaimStatusForms({ id, status }: { id: string; status: ClaimStatus }) {
  const t = useT();
  const claimed = claimClaimedAction.bind(null, id);
  const paid = claimPaidAction.bind(null, id);
  const refused = claimRefusedAction.bind(null, id);
  const [claimedError, claimedAction, claimedPending] = useActionState(claimed, null);
  const [paidError, paidAction, paidPending] = useActionState(paid, null);
  const [refusedError, refusedAction, refusedPending] = useActionState(refused, null);

  return (
    <div className="grid gap-4">
      {status === 'open' && (
        <form action={claimedAction} className="grid max-w-md gap-3">
          {claimedError && <Notice look="danger">{claimedError}</Notice>}
          <Field label={t('Closed month reason')} name="reason" />
          <Button type="submit" busy={claimedPending}>
            {t('Mark claim claimed')}
          </Button>
        </form>
      )}
      {status === 'claimed' && (
        <>
          <form action={paidAction} className="grid max-w-md gap-3">
            {paidError && <Notice look="danger">{paidError}</Notice>}
            <Field label={t('Closed month reason')} name="reason" />
            <Button type="submit" busy={paidPending}>
              {t('Mark claim got paid')}
            </Button>
          </form>
          <form action={refusedAction} className="grid max-w-md gap-3">
            {refusedError && <Notice look="danger">{refusedError}</Notice>}
            <Field label={t('Closed month reason')} name="reason" />
            <Button type="submit" look="secondary" busy={refusedPending}>
              {t('Refuse claim')}
            </Button>
          </form>
        </>
      )}
    </div>
  );
}

export function CancelIncidentForm({ id }: { id: string }) {
  const t = useT();
  const cancel = cancelIncidentAction.bind(null, id);
  const [error, formAction, pending] = useActionState(cancel, null);

  return (
    <form action={formAction} className="grid max-w-md gap-3">
      <h2 className="text-lg font-medium">{t('Cancel incident')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Reason')} name="reason" required />
      <Button type="submit" look="secondary" busy={pending}>
        {t('Cancel incident')}
      </Button>
    </form>
  );
}
