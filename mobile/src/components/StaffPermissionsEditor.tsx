import { StyleSheet, Text, View } from 'react-native';

import { LoadingView, SwitchRow } from '@/components/ui';
import { useStaffPermissions } from '@/lib/queries';
import { font, spacing } from '@/lib/theme';
import type { StaffPermission } from '@/lib/types';

/** On/off switches for what a staff member may do, with what each one allows. */
export function StaffPermissionsEditor({
  value,
  onChange,
  disabled,
}: {
  value: StaffPermission[];
  onChange: (permissions: StaffPermission[]) => void;
  disabled?: boolean;
}) {
  const catalogue = useStaffPermissions();

  if (catalogue.isPending) {
    return <LoadingView />;
  }

  const toggle = (slug: StaffPermission, on: boolean) =>
    onChange(on ? [...value.filter((p) => p !== slug), slug] : value.filter((p) => p !== slug));

  return (
    <View>
      {(catalogue.data ?? []).map((permission) => (
        <View key={permission.slug} style={styles.item}>
          <SwitchRow
            label={permission.name}
            value={value.includes(permission.slug)}
            onValueChange={(on) => toggle(permission.slug, on)}
            disabled={disabled}
          />
          <Text style={[font.small, styles.description]}>{permission.description}</Text>
        </View>
      ))}
    </View>
  );
}

const styles = StyleSheet.create({
  item: { marginBottom: spacing.sm },
  description: { marginTop: -spacing.xs },
});
