import { router } from 'expo-router';
import { Alert, StyleSheet, Text } from 'react-native';

import { Button, Card, InfoRow, Screen } from '@/components/ui';
import { useAuth } from '@/lib/auth';
import { API_URL } from '@/lib/config';
import { font, spacing } from '@/lib/theme';

const ROLE_LABELS: Record<string, string> = {
  admin: 'Administrator',
  'facility-owner': 'Facility owner',
  'facility-staff': 'Facility staff',
  customer: 'Customer',
};

export default function ProfileScreen() {
  const { user, signOut } = useAuth();

  const confirmSignOut = () =>
    Alert.alert('Sign out?', undefined, [
      { text: 'Cancel', style: 'cancel' },
      { text: 'Sign out', style: 'destructive', onPress: () => signOut() },
    ]);

  return (
    <Screen>
      <Card>
        <Text style={font.title}>{user?.name}</Text>
        <InfoRow icon="mail-outline">{user?.email}</InfoRow>
        {user?.phone ? <InfoRow icon="call-outline">{user.phone}</InfoRow> : null}
        <InfoRow icon="shield-checkmark-outline">{(user?.roles ?? []).map((role) => ROLE_LABELS[role] ?? role).join(', ')}</InfoRow>
      </Card>
      <Button title="Edit profile" variant="secondary" icon="create-outline" onPress={() => router.push('/profile/edit')} />
      <Button title="Change password" variant="secondary" icon="key-outline" onPress={() => router.push('/profile/password')} />
      <Button title="Sign out" variant="ghost" icon="log-out-outline" onPress={confirmSignOut} />
      {__DEV__ ? <Text style={[font.small, styles.api]}>API: {API_URL}</Text> : null}
    </Screen>
  );
}

const styles = StyleSheet.create({ api: { textAlign: 'center', marginTop: spacing.lg } });
