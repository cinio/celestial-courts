import { router, useFocusEffect } from 'expo-router';
import { useCallback } from 'react';
import { StyleSheet, View } from 'react-native';

import { FacilityCard } from '@/components/FacilityCard';
import { FacilityDashboard } from '@/components/FacilityDashboard';
import { Button, EmptyState, ErrorView, LoadingView, Notice, Screen } from '@/components/ui';
import { errorMessage } from '@/lib/api';
import { hasRole, useAuth } from '@/lib/auth';
import { API_URL } from '@/lib/config';
import { useMyFacilities } from '@/lib/queries';
import { spacing } from '@/lib/theme';

export default function ManageScreen() {
  const { user } = useAuth();
  const facilities = useMyFacilities();
  const canCreate = hasRole(user, 'facility-owner', 'admin');
  const isAdmin = hasRole(user, 'admin');

  const { refetch } = facilities;
  useFocusEffect(
    useCallback(() => {
      refetch();
    }, [refetch]),
  );

  if (facilities.isPending) return <LoadingView />;
  if (facilities.isError) return <ErrorView message={errorMessage(facilities.error)} onRetry={() => facilities.refetch()} />;

  // Staff work on site: with one facility, go straight to its day. The list
  // only appears when the owner has them at more than one.
  const staffOnly = hasRole(user, 'facility-staff') && !hasRole(user, 'facility-owner', 'admin');
  if (staffOnly && facilities.data.length === 1) return <FacilityDashboard facilityId={facilities.data[0].id} />;

  return (
    <Screen refreshing={facilities.isRefetching} onRefresh={() => facilities.refetch()}>
      {isAdmin ? (
        <Notice
          tone="info"
          message={`Admins manage users, facilities and bookings on the admin website: ${API_URL.replace(/\/api$/, '')}/admin`}
        />
      ) : null}
      {facilities.data.length === 0 && !isAdmin ? (
        <EmptyState
          icon="business-outline"
          title={canCreate ? 'No facilities yet' : 'No facilities'}
          message={canCreate ? 'Add your first facility to start taking bookings.' : 'Ask a facility owner to add you as staff.'}
        />
      ) : (
        <View style={styles.list}>
          {staffOnly ? <Notice tone="info" message={`You work at ${facilities.data.length} facilities. Pick the one you're at.`} /> : null}
          {facilities.data.map((facility) => (
            <FacilityCard
              key={facility.id}
              facility={facility}
              badge={facility.membership?.role === 'owner' ? 'Owner' : 'Staff'}
              onPress={() => router.push(`/manage/${facility.id}`)}
            />
          ))}
        </View>
      )}
      {canCreate ? <Button title="Add a facility" icon="add" variant="secondary" onPress={() => router.push('/manage/new')} /> : null}
    </Screen>
  );
}

const styles = StyleSheet.create({ list: { gap: spacing.md } });
