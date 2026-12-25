export type FineIssuedBy = 'police' | 'court' | 'other';

export type FineStatus = 'open' | 'paid' | 'court_appearance_needed' | 'closed_without_payment';

export type ClaimStatus = 'open' | 'claimed' | 'got_paid' | 'refused';

export type Incident = {
  id: string;
  date: string;
  vehicle: { id: string; registration_number: string };
  driver: { id: string; name: string };
  place: string;
  description: string;
  police_station: string;
  files: { id: string; original_name: string }[];
  fine: {
    amount: number;
    issued_by: FineIssuedBy;
    supplier: { id: string; name: string };
    photo: { id: string; original_name: string };
    status: FineStatus;
    close_details: string | null;
    expense: { id: string; amount: number; cancelled: boolean } | null;
  } | null;
  claim: { status: ClaimStatus } | null;
  cancelled: boolean;
  cancellation_reason: string | null;
};

export function fineStatusLabel(status: FineStatus): string {
  if (status === 'paid') return 'Paid';
  if (status === 'court_appearance_needed') return 'Court appearance needed';
  if (status === 'closed_without_payment') return 'Closed without payment';
  return 'Open';
}

export function claimStatusLabel(status: ClaimStatus): string {
  if (status === 'claimed') return 'Claimed';
  if (status === 'got_paid') return 'Got paid';
  if (status === 'refused') return 'Refused';
  return 'Open';
}

export function issuedByLabel(issuedBy: FineIssuedBy): string {
  if (issuedBy === 'court') return 'Court';
  if (issuedBy === 'other') return 'Other party';
  return 'Police';
}

export function incidentsForVehicle(incidents: Incident[], vehicleId: string): Incident[] {
  return incidents.filter((incident) => incident.vehicle.id === vehicleId);
}
