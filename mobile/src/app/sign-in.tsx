import { Link } from 'expo-router';
import { useState } from 'react';
import { KeyboardAvoidingView, Platform, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { Button, Chip, ChipRow, Notice, Screen, TextField } from '@/components/ui';
import { errorMessage, fieldErrors } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { colors, font, spacing } from '@/lib/theme';

// Seeded demo accounts (php artisan db:seed), shown in development builds only.
const DEMO_ACCOUNTS = [
  { label: 'Customer', email: 'customer@celestialcourts.test' },
  { label: 'Owner', email: 'owner@celestialcourts.test' },
  { label: 'Staff', email: 'staff@celestialcourts.test' },
];

export default function SignInScreen() {
  const { signIn } = useAuth();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<unknown>(null);

  const submit = async () => {
    setSubmitting(true);
    setError(null);

    try {
      await signIn(email.trim(), password);
    } catch (e) {
      setError(e);
      setSubmitting(false);
    }
  };

  const errors = fieldErrors(error);

  return (
    <SafeAreaView style={styles.flex}>
      <KeyboardAvoidingView style={styles.flex} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <Screen>
          <View style={styles.header}>
            <Text style={styles.brand}>Celestial Courts</Text>
            <Text style={font.small}>Find a court. Book it in a minute.</Text>
          </View>

          <Notice message={error && !Object.keys(errors).length ? errorMessage(error) : null} />

          <TextField
            label="Email"
            value={email}
            onChangeText={setEmail}
            autoCapitalize="none"
            autoComplete="email"
            keyboardType="email-address"
            textContentType="emailAddress"
            error={errors.email}
          />
          <TextField
            label="Password"
            value={password}
            onChangeText={setPassword}
            secureTextEntry
            autoComplete="current-password"
            textContentType="password"
            error={errors.password}
            onSubmitEditing={submit}
          />

          <Button title="Sign in" onPress={submit} loading={submitting} disabled={!email || !password} />

          <View style={styles.footer}>
            <Text style={font.small}>New here? </Text>
            <Link href="/register" style={styles.link}>
              Create an account
            </Link>
          </View>

          {__DEV__ ? (
            <View style={styles.demo}>
              <Text style={font.small}>Demo accounts (password: password)</Text>
              <ChipRow>
                {DEMO_ACCOUNTS.map((account) => (
                  <Chip
                    key={account.email}
                    label={account.label}
                    selected={email === account.email}
                    onPress={() => {
                      setEmail(account.email);
                      setPassword('password');
                    }}
                  />
                ))}
              </ChipRow>
            </View>
          ) : null}
        </Screen>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1, backgroundColor: colors.background },
  header: { marginTop: spacing.xxl, marginBottom: spacing.lg, gap: spacing.xs },
  brand: { fontSize: 30, fontWeight: '800', color: colors.primary },
  footer: { flexDirection: 'row', justifyContent: 'center', marginTop: spacing.sm },
  link: { color: colors.primary, fontWeight: '600', fontSize: 13 },
  demo: { marginTop: spacing.xl, gap: spacing.xs },
});
