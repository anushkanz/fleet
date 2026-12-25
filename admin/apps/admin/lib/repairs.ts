export type Repair = {
  id: string;
  vehicle: { id: string; registration_number: string; status: string };
  garage: { id: string; name: string };
  started_on: string;
  ended_on: string | null;
  work_done: string;
  parts: string;
  open: boolean;
  closed: boolean;
  cancelled: boolean;
  cancellation_reason: string | null;
  invoices: { id: string; number: string; cancelled: boolean }[];
};
