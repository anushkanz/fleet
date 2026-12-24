export const importKinds = [
  { value: 'vehicles', label: 'Vehicles' },
  { value: 'drivers', label: 'Drivers' },
  { value: 'documents', label: 'Documents' },
] as const;

export type ImportKind = (typeof importKinds)[number]['value'];

export type ImportProblem = {
  row: number;
  messages: string[];
};

export type ImportPreview = {
  kind: ImportKind;
  can_save: boolean;
  problems: ImportProblem[];
  rows: Record<string, unknown>[];
};

export type SpreadsheetImport = {
  id: string;
  kind: ImportKind;
  rows: number;
  undone: boolean;
  undo_reason: string | null;
  can_undo: boolean;
};
