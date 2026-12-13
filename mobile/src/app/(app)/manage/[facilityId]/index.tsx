import { useLocalSearchParams } from 'expo-router';

import { FacilityDashboard } from '@/components/FacilityDashboard';

export default function FacilityDashboardScreen() {
  const facilityId = Number(useLocalSearchParams<{ facilityId: string }>().facilityId);

  return <FacilityDashboard facilityId={facilityId} />;
}
