import { Link } from 'expo-router';
import { useState } from 'react';
import { KeyboardAvoidingView, Platform, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { Button, Chip, ChipRow, Notice, Screen, TextField } from '@/components/ui';
import { errorMessage, fieldErrors } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { colors, font, spacing } from '@/lib/theme';

// Seeded demo accounts (php artisan db:seed), shown in development builds only.
// Owners come from DatabaseSeeder and CebuTestDataSeeder (see the README).
type DemoAccount = { label: string; login: string; note?: string };

const DEMO_GROUPS: { title: string; accounts: DemoAccount[] }[] = [
  {
    title: 'People',
    accounts: [
      { label: 'Customer', login: 'customer@celestialcourts.test', note: 'Has bookings and two weekly bookings' },
      { label: 'Admin', login: 'admin@celestialcourts.test', note: 'Manages the platform on the admin website' },
    ],
  },
  {
    title: 'Owners',
    accounts: [
      { label: 'Demo owner', login: 'owner@celestialcourts.test', note: 'Celestial Sports Center, Celestial Pickleball Arena, Pickle Pop Cebu' },
      { label: 'Ramon', login: 'ramon.owner@celestialcourts.test', note: 'MetroSports Center, City Sports Club Cebu, The Courts of Cebu, The Paddle House' },
      { label: 'Liza', login: 'liza.owner@celestialcourts.test', note: 'CentCom Badminton Court, Homecourt Cebu, 88th Pickleclub, Superior Pickleball Court' },
    ],
  },
  {
    title: 'Staff',
    accounts: [
      { label: 'Staff (demo)', login: 'staff@celestialcourts.test', note: 'Celestial Sports Center: schedules and check-in' },
      { label: 'Front desk (demo)', login: 'frontdesk', note: 'Celestial Sports Center: bookings and check-in' },
      { label: 'Coach (demo)', login: 'demo.coach', note: 'Pickle Pop Cebu: bookings, check-in, schedules' },
      { label: 'Ramon’s desk', login: 'ramon.desk', note: 'MetroSports Center: bookings and check-in' },
      { label: 'Ramon’s ops', login: 'ramon.ops', note: 'Moves between all of Ramon’s venues: schedules, courts, prices, check-in' },
      { label: 'Liza’s desk', login: 'liza.desk', note: 'CentCom Badminton Court: check-in and walk-ins' },
      { label: 'Liza’s manager', login: 'liza.manager', note: 'Moves between all of Liza’s venues: everything but staff and hours' },
    ],
  },
];

const DEMO_ACCOUNTS = DEMO_GROUPS.flatMap((group) => group.accounts);

export default function SignInScreen() {
  const { signIn } = useAuth();
  const [login, setLogin] = useState('');
  const [password, setPassword] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<unknown>(null);

  const submit = async () => {
    setSubmitting(true);
    setError(null);

    try {
      await signIn(login.trim(), password);
    } catch (e) {
      setError(e);
      setSubmitting(false);
    }
  };

  const errors = fieldErrors(error);
  const selectedDemo = DEMO_ACCOUNTS.find((account) => account.login === login);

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
            label="Email or username"
            value={login}
            onChangeText={setLogin}
            autoCapitalize="none"
            autoCorrect={false}
            autoComplete="username"
            textContentType="username"
            hint="Staff accounts made by your facility owner use a username."
            error={errors.login ?? errors.email}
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

          <Button title="Sign in" onPress={submit} loading={submitting} disabled={!login || !password} />

          <View style={styles.footer}>
            <Text style={font.small}>New here? </Text>
            <Link href="/register" style={styles.link}>
              Create an account
            </Link>
          </View>

          {__DEV__ ? (
            <View style={styles.demo}>
              <Text style={font.small}>Demo accounts (password: password)</Text>
              {DEMO_GROUPS.map((group) => (
                <View key={group.title}>
                  <Text style={styles.demoGroup}>{group.title}</Text>
                  <ChipRow>
                    {group.accounts.map((account) => (
                      <Chip
                        key={account.login}
                        label={account.label}
                        selected={login === account.login}
                        onPress={() => {
                          setLogin(account.login);
                          setPassword('password');
                        }}
                      />
                    ))}
                  </ChipRow>
                </View>
              ))}
              {selectedDemo?.note ? <Text style={font.small}>{selectedDemo.note}</Text> : null}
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
  demoGroup: { fontSize: 12, fontWeight: '600', color: colors.muted, textTransform: 'uppercase', marginTop: spacing.xs },
});
