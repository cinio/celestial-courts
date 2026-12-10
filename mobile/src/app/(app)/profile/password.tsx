import { useMutation } from '@tanstack/react-query';
import { router } from 'expo-router';
import { useState } from 'react';
import { Alert } from 'react-native';

import { Button, Notice, Screen, TextField } from '@/components/ui';
import { api, errorMessage, fieldErrors } from '@/lib/api';

export default function ChangePasswordScreen() {
  const [form, setForm] = useState({ current_password: '', password: '', password_confirmation: '' });

  const save = useMutation({
    mutationFn: () => api.put('/auth/password', form),
    onSuccess: () => {
      Alert.alert('Password changed', 'Other devices have been signed out.');
      router.back();
    },
  });

  const errors = fieldErrors(save.error);
  const set = (key: keyof typeof form) => (value: string) => setForm((f) => ({ ...f, [key]: value }));

  return (
    <Screen
      footer={
        <Button
          title="Change password"
          onPress={() => save.mutate()}
          loading={save.isPending}
          disabled={!form.current_password || !form.password}
        />
      }
    >
      <Notice message={save.isError && !Object.keys(errors).length ? errorMessage(save.error) : null} />
      <TextField
        label="Current password"
        value={form.current_password}
        onChangeText={set('current_password')}
        secureTextEntry
        autoComplete="current-password"
        error={errors.current_password}
      />
      <TextField
        label="New password"
        value={form.password}
        onChangeText={set('password')}
        secureTextEntry
        autoComplete="new-password"
        hint="At least 8 characters"
        error={errors.password}
      />
      <TextField
        label="Confirm new password"
        value={form.password_confirmation}
        onChangeText={set('password_confirmation')}
        secureTextEntry
        autoComplete="new-password"
        error={errors.password_confirmation}
      />
    </Screen>
  );
}
