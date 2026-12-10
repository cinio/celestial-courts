import { useState } from 'react';
import { KeyboardAvoidingView, Platform, StyleSheet } from 'react-native';

import { Button, Notice, Screen, TextField } from '@/components/ui';
import { errorMessage, fieldErrors } from '@/lib/api';
import { useAuth } from '@/lib/auth';

export default function RegisterScreen() {
  const { register } = useAuth();
  const [form, setForm] = useState({ name: '', email: '', phone: '', password: '', password_confirmation: '' });
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<unknown>(null);

  const set = (key: keyof typeof form) => (value: string) => setForm((f) => ({ ...f, [key]: value }));

  const submit = async () => {
    setSubmitting(true);
    setError(null);

    try {
      await register({ ...form, email: form.email.trim(), phone: form.phone.trim() || undefined });
    } catch (e) {
      setError(e);
      setSubmitting(false);
    }
  };

  const errors = fieldErrors(error);

  return (
    <KeyboardAvoidingView style={styles.flex} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <Screen>
        <Notice message={error && !Object.keys(errors).length ? errorMessage(error) : null} />
        <TextField label="Full name" value={form.name} onChangeText={set('name')} autoComplete="name" error={errors.name} />
        <TextField
          label="Email"
          value={form.email}
          onChangeText={set('email')}
          autoCapitalize="none"
          autoComplete="email"
          keyboardType="email-address"
          error={errors.email}
        />
        <TextField
          label="Mobile number (optional)"
          value={form.phone}
          onChangeText={set('phone')}
          keyboardType="phone-pad"
          autoComplete="tel"
          error={errors.phone}
        />
        <TextField
          label="Password"
          value={form.password}
          onChangeText={set('password')}
          secureTextEntry
          autoComplete="new-password"
          hint="At least 8 characters"
          error={errors.password}
        />
        <TextField
          label="Confirm password"
          value={form.password_confirmation}
          onChangeText={set('password_confirmation')}
          secureTextEntry
          autoComplete="new-password"
          error={errors.password_confirmation}
        />
        <Button title="Create account" onPress={submit} loading={submitting} disabled={!form.name || !form.email || !form.password} />
      </Screen>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({ flex: { flex: 1 } });
