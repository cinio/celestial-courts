import { useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';

import { FacilityForm } from '@/components/FacilityForm';

export default function NewFacilityScreen() {
  const queryClient = useQueryClient();

  return (
    <FacilityForm
      onSaved={(facility) => {
        queryClient.invalidateQueries({ queryKey: ['facilities'] });
        // Next steps for a new facility: courts, then hours.
        router.replace(`/manage/${facility.id}/courts`);
      }}
    />
  );
}
