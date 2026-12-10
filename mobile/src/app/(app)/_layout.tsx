import { Stack } from 'expo-router';

import { screenOptions } from '@/lib/theme';

export default function AppLayout() {
  return (
    <Stack screenOptions={screenOptions}>
      <Stack.Screen name="(tabs)" options={{ headerShown: false, title: 'Back' }} />
      <Stack.Screen name="facility/[id]/index" options={{ title: '' }} />
      <Stack.Screen name="facility/[id]/book" options={{ title: 'Pick a time' }} />
      <Stack.Screen name="booking/[id]" options={{ title: 'Booking' }} />
      <Stack.Screen name="profile/edit" options={{ title: 'Edit profile' }} />
      <Stack.Screen name="profile/password" options={{ title: 'Change password' }} />
      <Stack.Screen name="manage/new" options={{ title: 'New facility' }} />
      <Stack.Screen name="manage/[facilityId]/index" options={{ title: '' }} />
      <Stack.Screen name="manage/[facilityId]/edit" options={{ title: 'Facility details' }} />
      <Stack.Screen name="manage/[facilityId]/courts" options={{ title: 'Courts' }} />
      <Stack.Screen name="manage/[facilityId]/photos" options={{ title: 'Photos' }} />
      <Stack.Screen name="manage/[facilityId]/hours" options={{ title: 'Opening hours' }} />
      <Stack.Screen name="manage/[facilityId]/new-booking" options={{ title: 'New booking' }} />
      <Stack.Screen name="manage/court/[courtId]/pricing" options={{ title: 'Prices' }} />
    </Stack>
  );
}
