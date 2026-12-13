import { router, useLocalSearchParams } from 'expo-router';
import { StyleSheet, Text, View } from 'react-native';

import { Button, Card, Chip, ChipRow, EmptyState, ErrorView, InfoRow, LoadingView, Screen, SectionTitle } from '@/components/ui';
import { errorMessage } from '@/lib/api';
import { useFacilityStaff, useStaffPermissions } from '@/lib/queries';
import { colors, font, spacing } from '@/lib/theme';
import type { StaffMember } from '@/lib/types';

/**
 * The facility's staff (owner only): who they are, how they sign in, and
 * what they may do. Tap someone to edit them.
 */
export default function StaffScreen() {
  const facilityId = Number(useLocalSearchParams<{ facilityId: string }>().facilityId);
  const staff = useFacilityStaff(facilityId);
  const permissions = useStaffPermissions();

  const add = () => router.push(`/manage/${facilityId}/staff/new` as never);
  const label = (slug: string) => permissions.data?.find((p) => p.slug === slug)?.name ?? slug;

  if (staff.isPending) {
    return <LoadingView />;
  }

  if (staff.isError) {
    return <ErrorView message={errorMessage(staff.error)} onRetry={() => staff.refetch()} />;
  }

  return (
    <Screen refreshing={staff.isRefetching} onRefresh={() => staff.refetch()}>
      <SectionTitle action={<Button title="Add" icon="person-add-outline" variant="secondary" compact onPress={add} />}>
        {`${staff.data.length} ${staff.data.length === 1 ? 'person' : 'people'}`}
      </SectionTitle>

      {staff.data.length === 0 ? (
        <EmptyState
          icon="people-outline"
          title="No staff yet"
          message="Create a username for your front desk or coaches, and choose what they can do here."
          action={<Button title="Add staff" icon="person-add-outline" onPress={add} />}
        />
      ) : (
        staff.data.map((member) => <StaffCard key={member.id} member={member} label={label} onPress={() => router.push(`/manage/${facilityId}/staff/${member.id}` as never)} />)
      )}
    </Screen>
  );
}

function StaffCard({ member, label, onPress }: { member: StaffMember; label: (slug: string) => string; onPress: () => void }) {
  return (
    <Card onPress={onPress}>
      <View style={styles.header}>
        <Text style={font.heading}>{member.user.name}</Text>
        {!member.is_active ? <Text style={styles.inactive}>Inactive</Text> : null}
      </View>
      <InfoRow icon={member.user.username ? 'at-outline' : 'mail-outline'}>{member.user.username ?? member.user.email}</InfoRow>
      {member.position ? <InfoRow icon="briefcase-outline">{member.position}</InfoRow> : null}
      {member.permissions.length ? (
        <ChipRow>
          {member.permissions.map((slug) => (
            <Chip key={slug} label={label(slug)} />
          ))}
        </ChipRow>
      ) : (
        <Text style={font.small}>No permissions yet: they can’t do anything here.</Text>
      )}
    </Card>
  );
}

const styles = StyleSheet.create({
  header: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: spacing.xs },
  inactive: { color: colors.danger, fontWeight: '600', fontSize: 13 },
});
