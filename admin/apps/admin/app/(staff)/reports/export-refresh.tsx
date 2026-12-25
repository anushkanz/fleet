'use client';

import { useEffect } from 'react';
import { useRouter } from 'next/navigation';

export function ExportRefresh({ queued }: { queued: boolean }) {
  const router = useRouter();

  useEffect(() => {
    if (!queued) return;
    const timer = window.setInterval(() => router.refresh(), 3000);
    return () => window.clearInterval(timer);
  }, [queued, router]);

  return null;
}
