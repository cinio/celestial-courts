import { useQuery } from '@tanstack/react-query';

import { api } from './api';
import type { Facility, FacilityCity, Place, Sport, StaffMember, StaffPermission, StaffPermissionInfo } from './types';

export function useSports() {
  return useQuery({
    queryKey: ['sports'],
    queryFn: async () => (await api.get<Sport[]>('/sports')).data.filter((sport) => sport.is_active),
    staleTime: 10 * 60_000,
  });
}

/** Cities that have facilities, most facilities first: the area filter on Explore. */
export function useFacilityCities() {
  return useQuery({
    queryKey: ['facilities', 'cities'],
    queryFn: async () => (await api.get<FacilityCity[]>('/facilities/cities')).data,
    staleTime: 10 * 60_000,
  });
}

/**
 * Places matching a name or address, from OpenStreetMap through the API.
 * Pass an already-debounced query; nothing is fetched under 3 characters.
 */
export function usePlaces(query: string, enabled = true) {
  const q = query.trim();

  return useQuery({
    queryKey: ['places', q.toLowerCase()],
    queryFn: async () => (await api.get<Place[]>('/geocode', { q })).data,
    enabled: enabled && q.length >= 3,
    staleTime: 60 * 60_000,
    retry: false,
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

/** A facility's staff list (owners and admins only). */
export function useFacilityStaff(facilityId: number) {
  return useQuery({
    queryKey: ['facility', facilityId, 'staff'],
    queryFn: async () => (await api.get<StaffMember[]>(`/facilities/${facilityId}/staff`)).data,
  });
}

/** The permissions an owner can give staff, with names and descriptions. */
export function useStaffPermissions() {
  return useQuery({
    queryKey: ['staff-permissions'],
    queryFn: async () => (await api.get<StaffPermissionInfo[]>('/staff-permissions')).data,
    staleTime: 60 * 60_000,
  });
}
