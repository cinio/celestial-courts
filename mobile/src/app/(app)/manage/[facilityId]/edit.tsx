import { useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';

import { FacilityForm } from '@/components/FacilityForm';
import { ErrorView, LoadingView } from '@/components/ui';
import { errorMessage } from '@/lib/api';
import { useFacility } from '@/lib/queries';

export default function EditFacilityScreen() {
  const facilityId = Number(useLocalSearchParams<{ facilityId: string }>().facilityId);
  const queryClient = useQueryClient();
  const facility = useFacility(facilityId);

  if (facility.isPending) return <LoadingView />;
  if (facility.isError) return <ErrorView message={errorMessage(facility.error)} onRetry={() => facility.refetch()} />;

  return (
    <FacilityForm
      facility={facility.data}
      onSaved={() => {
        queryClient.invalidateQueries({ queryKey: ['facility', facilityId] });
        queryClient.invalidateQueries({ queryKey: ['facilities'] });
        router.back();
      }}
    />
  );
}
