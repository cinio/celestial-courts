import { useMutation } from '@tanstack/react-query';
import { router } from 'expo-router';
import { useState } from 'react';

import { Button, Notice, Screen, TextField } from '@/components/ui';
import { api, errorMessage, fieldErrors } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import type { User } from '@/lib/types';

export default function EditProfileScreen() {
  const { user, setUser } = useAuth();
  const [form, setForm] = useState({ name: user?.name ?? '', email: user?.email ?? '', phone: user?.phone ?? '' });

  const save = useMutation({
    mutationFn: async () =>
      (await api.put<User>('/auth/profile', { name: form.name, email: form.email.trim() || null, phone: form.phone.trim() || null })).data,
    onSuccess: (updated) => {
      setUser(updated);
      router.back();
    },
  });

  const errors = fieldErrors(save.error);
  const set = (key: keyof typeof form) => (value: string) => setForm((f) => ({ ...f, [key]: value }));
  // Username accounts (made by a facility owner) sign in without an email.
  const emailRequired = !user?.username;

  return (
    <Screen footer={<Button title="Save" onPress={() => save.mutate()} loading={save.isPending} disabled={!form.name || (emailRequired && !form.email)} />}>
      <Notice message={save.isError && !Object.keys(errors).length ? errorMessage(save.error) : null} />
      <TextField label="Full name" value={form.name} onChangeText={set('name')} error={errors.name} />
      {user?.username ? (
        <TextField label="Username" value={user.username} editable={false} hint="You sign in with this. Your facility owner can change it." />
      ) : null}
      <TextField
        label={emailRequired ? 'Email' : 'Email (optional)'}
        value={form.email}
        onChangeText={set('email')}
        autoCapitalize="none"
        keyboardType="email-address"
        error={errors.email}
      />
      <TextField label="Mobile number" value={form.phone} onChangeText={set('phone')} keyboardType="phone-pad" error={errors.phone} />
    </Screen>
  );
}
