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
      (await api.put<User>('/auth/profile', { name: form.name, email: form.email.trim(), phone: form.phone.trim() || null })).data,
    onSuccess: (updated) => {
      setUser(updated);
      router.back();
    },
  });

  const errors = fieldErrors(save.error);
  const set = (key: keyof typeof form) => (value: string) => setForm((f) => ({ ...f, [key]: value }));

  return (
    <Screen footer={<Button title="Save" onPress={() => save.mutate()} loading={save.isPending} disabled={!form.name || !form.email} />}>
      <Notice message={save.isError && !Object.keys(errors).length ? errorMessage(save.error) : null} />
      <TextField label="Full name" value={form.name} onChangeText={set('name')} error={errors.name} />
      <TextField label="Email" value={form.email} onChangeText={set('email')} autoCapitalize="none" keyboardType="email-address" error={errors.email} />
      <TextField label="Mobile number" value={form.phone} onChangeText={set('phone')} keyboardType="phone-pad" error={errors.phone} />
    </Screen>
  );
}
