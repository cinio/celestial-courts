import { useMutation, useQueryClient } from '@tanstack/react-query';
import { router, Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Text } from 'react-native';

import { StaffPermissionsEditor } from '@/components/StaffPermissionsEditor';
import { Button, Card, ErrorView, InfoRow, LoadingView, Notice, Screen, SectionTitle, SwitchRow, TextField } from '@/components/ui';
import { Alert } from '@/lib/alert';
import { api, errorMessage, fieldErrors } from '@/lib/api';
import { useFacilityStaff } from '@/lib/queries';
import { font } from '@/lib/theme';
import type { StaffMember, StaffPermission } from '@/lib/types';

/**
 * Edit one staff member. Accounts the owner created (username logins) can
 * also be renamed and have their password reset; people who registered
 * themselves keep control of their own details and password.
 */
export default function StaffMemberScreen() {
  const params = useLocalSearchParams<{ facilityId: string; staffId: string }>();
  const facilityId = Number(params.facilityId);
  const staffId = Number(params.staffId);
  const staff = useFacilityStaff(facilityId);
  const member = staff.data?.find((m) => m.id === staffId);

  if (staff.isPending) {
    return <LoadingView />;
  }

  if (staff.isError || !member) {
    return <ErrorView message={staff.isError ? errorMessage(staff.error) : 'This person is no longer on the staff.'} onRetry={() => staff.refetch()} />;
  }

  return <StaffMemberForm key={member.id} facilityId={facilityId} member={member} />;
}

function StaffMemberForm({ facilityId, member }: { facilityId: number; member: StaffMember }) {
  const queryClient = useQueryClient();
  const url = `/facilities/${facilityId}/staff/${member.id}`;
  const managed = member.account_managed;

  const [form, setForm] = useState({
    name: member.user.name,
    username: member.user.username ?? '',
    phone: member.user.phone ?? '',
    position: member.position ?? '',
  });
  const [isActive, setIsActive] = useState(member.is_active);
  const [permissions, setPermissions] = useState<StaffPermission[]>(member.permissions);
  const [password, setPassword] = useState({ password: '', confirm: '' });

  const set = (key: keyof typeof form) => (value: string) => setForm((f) => ({ ...f, [key]: value }));
  const refresh = () => queryClient.invalidateQueries({ queryKey: ['facility', facilityId, 'staff'] });

  const save = useMutation({
    mutationFn: async () =>
      (
        await api.put<StaffMember>(url, {
          position: form.position.trim() || null,
          is_active: isActive,
          permissions,
          // Account details only for accounts the owner created; the API refuses them otherwise.
          ...(managed ? { name: form.name.trim(), username: form.username.trim().toLowerCase(), phone: form.phone.trim() || null } : {}),
        })
      ).data,
    onSuccess: () => {
      refresh();
      router.back();
    },
  });

  const resetPassword = useMutation({
    mutationFn: () => api.put(`${url}/password`, { password: password.password, password_confirmation: password.confirm }),
    onSuccess: () => {
      setPassword({ password: '', confirm: '' });
      Alert.alert('Password reset', `Give ${member.user.name} the new password. They have been signed out of the app.`);
    },
  });

  const remove = useMutation({
    mutationFn: () => api.delete(url),
    onSuccess: () => {
      refresh();
      router.back();
    },
    onError: (error) => Alert.alert("Couldn't remove them", errorMessage(error)),
  });

  const confirmRemove = () =>
    Alert.alert(
      `Remove ${member.user.name}?`,
      managed
        ? 'They lose access to this facility, and their username stops working.'
        : 'They lose access to this facility. Their own account keeps working.',
      [
        { text: 'Keep', style: 'cancel' },
        { text: 'Remove', style: 'destructive', onPress: () => remove.mutate() },
      ],
    );

  const errors = fieldErrors(save.error);
  const passwordErrors = fieldErrors(resetPassword.error);
  const ready = !managed || (!!form.name.trim() && form.username.trim().length >= 3);

  return (
    <>
      <Stack.Screen options={{ title: member.user.name }} />
      <Screen footer={<Button title="Save" onPress={() => save.mutate()} loading={save.isPending} disabled={!ready} />}>
        <Notice message={save.isError && !Object.keys(errors).length ? errorMessage(save.error) : null} />

        <SectionTitle>Account</SectionTitle>
        {managed ? (
          <>
            <TextField label="Full name" value={form.name} onChangeText={set('name')} error={errors.name} />
            <TextField
              label="Username"
              value={form.username}
              onChangeText={(value) => set('username')(value.toLowerCase())}
              autoCapitalize="none"
              autoCorrect={false}
              hint="They sign in with this."
              error={errors.username}
            />
            <TextField label="Mobile number (optional)" value={form.phone} onChangeText={set('phone')} keyboardType="phone-pad" error={errors.phone} />
          </>
        ) : (
          <Card>
            <Text style={font.heading}>{member.user.name}</Text>
            {member.user.email ? <InfoRow icon="mail-outline">{member.user.email}</InfoRow> : null}
            {member.user.phone ? <InfoRow icon="call-outline">{member.user.phone}</InfoRow> : null}
            <Text style={font.small}>They registered this account themselves, so they manage its details and password.</Text>
          </Card>
        )}

        <SectionTitle>Role here</SectionTitle>
        <TextField label="Position (optional)" value={form.position} onChangeText={set('position')} placeholder="e.g. Front desk" error={errors.position} />
        <SwitchRow label="Active" value={isActive} onValueChange={setIsActive} />
        <Text style={font.small}>Inactive staff keep their settings but can’t do anything at this facility.</Text>

        <SectionTitle>What they can do</SectionTitle>
        <StaffPermissionsEditor value={permissions} onChange={setPermissions} />

        {managed ? (
          <>
            <SectionTitle>Reset password</SectionTitle>
            <Notice tone="success" message={resetPassword.isSuccess ? 'Password changed.' : null} />
            <Notice message={resetPassword.isError && !Object.keys(passwordErrors).length ? errorMessage(resetPassword.error) : null} />
            <TextField
              label="New password"
              value={password.password}
              onChangeText={(value) => setPassword((p) => ({ ...p, password: value }))}
              autoCapitalize="none"
              autoCorrect={false}
              secureTextEntry
              hint="At least 8 characters. Signs them out of the app."
              error={passwordErrors.password}
            />
            <TextField
              label="Repeat new password"
              value={password.confirm}
              onChangeText={(value) => setPassword((p) => ({ ...p, confirm: value }))}
              autoCapitalize="none"
              autoCorrect={false}
              secureTextEntry
            />
            <Button
              title="Reset password"
              icon="key-outline"
              variant="secondary"
              onPress={() => resetPassword.mutate()}
              loading={resetPassword.isPending}
              disabled={password.password.length < 8 || password.password !== password.confirm}
            />
          </>
        ) : null}

        <SectionTitle>Remove</SectionTitle>
        <Button title="Remove from staff" icon="person-remove-outline" variant="danger" onPress={confirmRemove} loading={remove.isPending} />
      </Screen>
    </>
  );
}
