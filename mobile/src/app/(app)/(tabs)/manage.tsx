import { router, useFocusEffect } from 'expo-router';
import { useCallback } from 'react';
import { StyleSheet, View } from 'react-native';

import { FacilityCard } from '@/components/FacilityCard';
import { Button, EmptyState, ErrorView, LoadingView, Screen } from '@/components/ui';
import { errorMessage } from '@/lib/api';
import { hasRole, useAuth } from '@/lib/auth';
import { useMyFacilities } from '@/lib/queries';
import { spacing } from '@/lib/theme';

export default function ManageScreen() {
  const { user } = useAuth();
  const facilities = useMyFacilities();
  const canCreate = hasRole(user, 'facility-owner', 'admin');

  const { refetch } = facilities;
  useFocusEffect(
    useCallback(() => {
      refetch();
    }, [refetch]),
  );

  if (facilities.isPending) return <LoadingView />;
  if (facilities.isError) return <ErrorView message={errorMessage(facilities.error)} onRetry={() => facilities.refetch()} />;

  return (
    <Screen refreshing={facilities.isRefetching} onRefresh={() => facilities.refetch()}>
      {facilities.data.length === 0 ? (
        <EmptyState
          icon="business-outline"
          title={canCreate ? 'No facilities yet' : 'No facilities'}
          message={canCreate ? 'Add your first facility to start taking bookings.' : 'Ask a facility owner to add you as staff.'}
        />
      ) : (
        <View style={styles.list}>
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
