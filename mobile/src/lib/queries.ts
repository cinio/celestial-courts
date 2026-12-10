import { useQuery } from '@tanstack/react-query';

import { api } from './api';
import type { Facility, Sport, StaffPermission } from './types';

export function useSports() {
  return useQuery({
    queryKey: ['sports'],
    queryFn: async () => (await api.get<Sport[]>('/sports')).data.filter((sport) => sport.is_active),
    staleTime: 10 * 60_000,
  });
}

/** Facilities the user owns or works at, each with their membership. */
export function useMyFacilities() {
  return useQuery({
    queryKey: ['facilities', 'mine'],
    queryFn: async () => (await api.get<Facility[]>('/facilities', { mine: 1 })).data,
  });
}

export function useFacility(id: number) {
  return useQuery({
    queryKey: ['facility', id],
    queryFn: async () => (await api.get<Facility>(`/facilities/${id}`)).data,
  });
}

/**
 * What the signed-in user may do at one facility. Admins can do everything
 * (the API lets them through), as can owners.
 */
export function useFacilityAccess(facilityId: number, isAdmin: boolean) {
  const { data } = useMyFacilities();
  const membership = data?.find((facility) => facility.id === facilityId)?.membership;

  const can = (permission: StaffPermission) => isAdmin || !!membership?.permissions.includes(permission);

  return {
    isOwner: isAdmin || membership?.role === 'owner',
    can,
    canSeeBookings: can('manage-bookings') || can('check-in'),
  };
}
