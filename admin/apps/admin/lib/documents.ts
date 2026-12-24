export const vehicleDocumentTypes = [
  { value: 'registration', label: 'Registration' },
  { value: 'insurance', label: 'Insurance' },
  { value: 'revenue_licence', label: 'Revenue licence' },
  { value: 'emission_test', label: 'Emission test' },
] as const;

export type VehicleDocumentType = (typeof vehicleDocumentTypes)[number]['value'];

export type VehicleDocument = {
  id: string;
  type: VehicleDocumentType;
  number: string;
  starts_on: string;
  expires_on: string;
  file: { id: string; original_name: string };
  current: boolean;
  expiry_status: 'expired' | 'expiring_7' | 'expiring_14' | 'expiring_30' | 'ok';
};

export function documentTypeLabel(type: string): string {
  return vehicleDocumentTypes.find((item) => item.value === type)?.label ?? type;
}

export function expiryLabel(status: VehicleDocument['expiry_status']): string {
  if (status === 'expired') return 'Expired';
  if (status === 'expiring_7') return 'Expiring in 7 days';
  if (status === 'expiring_14') return 'Expiring in 14 days';
  if (status === 'expiring_30') return 'Expiring in 30 days';
  return 'Current';
}
