import { useMutation, useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Text } from 'react-native';

import { StaffPermissionsEditor } from '@/components/StaffPermissionsEditor';
import { Button, Chip, ChipRow, Notice, Screen, SectionTitle, TextField } from '@/components/ui';
import { api, errorMessage, fieldErrors } from '@/lib/api';
import { font } from '@/lib/theme';
import type { StaffMember, StaffPermission } from '@/lib/types';

type Mode = 'new' | 'existing';

/**
 * Add a staff member: create a username account for them (no email needed),
 * or add someone who already has an account by their email.
 */
export default function NewStaffScreen() {
  const facilityId = Number(useLocalSearchParams<{ facilityId: string }>().facilityId);
  const queryClient = useQueryClient();
  const [mode, setMode] = useState<Mode>('new');
  const [form, setForm] = useState({ name: '', username: '', password: '', phone: '', email: '', position: '' });
  const [permissions, setPermissions] = useState<StaffPermission[]>(['check-in']);

  const set = (key: keyof typeof form) => (value: string) => setForm((f) => ({ ...f, [key]: value }));

  const save = useMutation({
    mutationFn: async () => {
      const common = { position: form.position.trim() || null, permissions };
      const body =
        mode === 'new'
          ? { ...common, name: form.name.trim(), username: form.username.trim().toLowerCase(), password: form.password, phone: form.phone.trim() || null }
          : { ...common, email: form.email.trim() };

      return (await api.post<StaffMember>(`/facilities/${facilityId}/staff`, body)).data;
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['facility', facilityId, 'staff'] });
      router.back();
    },
  });

  const errors = fieldErrors(save.error);
  const ready = mode === 'new' ? !!form.name.trim() && form.username.trim().length >= 3 && form.password.length >= 8 : !!form.email.trim();

  return (
    <Screen footer={<Button title="Add to staff" icon="person-add-outline" onPress={() => save.mutate()} loading={save.isPending} disabled={!ready} />}>
      <ChipRow>
        <Chip label="Create an account" selected={mode === 'new'} onPress={() => setMode('new')} />
        <Chip label="They have an account" selected={mode === 'existing'} onPress={() => setMode('existing')} />
      </ChipRow>

      <Notice message={save.isError && !Object.keys(errors).length ? errorMessage(save.error) : null} />

      {mode === 'new' ? (
        <>
          <Text style={font.small}>
            No email needed. Give them the username and password: they sign in with it, and can change the password in their Profile.
          </Text>
          <TextField label="Full name" value={form.name} onChangeText={set('name')} error={errors.name} />
          <TextField
            label="Username"
            value={form.username}
            onChangeText={(value) => set('username')(value.toLowerCase())}
            autoCapitalize="none"
            autoCorrect={false}
            placeholder="e.g. juan.frontdesk"
            hint="Lowercase letters, numbers, dots, dashes and underscores."
            error={errors.username}
          />
          <TextField
            label="Password"
            value={form.password}
            onChangeText={set('password')}
            autoCapitalize="none"
            autoCorrect={false}
            hint="At least 8 characters."
            error={errors.password}
          />
          <TextField label="Mobile number (optional)" value={form.phone} onChangeText={set('phone')} keyboardType="phone-pad" error={errors.phone} />
        </>
      ) : (
        <>
          <Text style={font.small}>For someone who already signed up in the app. They keep their own login and password.</Text>
          <TextField
            label="Their account email"
            value={form.email}
            onChangeText={set('email')}
            autoCapitalize="none"
            keyboardType="email-address"
            error={errors.email}
          />
        </>
      )}

      <TextField label="Position (optional)" value={form.position} onChangeText={set('position')} placeholder="e.g. Front desk" error={errors.position} />

      <SectionTitle>What they can do</SectionTitle>
      <StaffPermissionsEditor value={permissions} onChange={setPermissions} />
    </Screen>
  );
}
