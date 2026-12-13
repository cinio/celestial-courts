import { Stack } from 'expo-router';

import { screenOptions } from '@/lib/theme';

/**
 * Screens opened straight from a link or a page reload (e.g. coming back
 * from the payment page on the web) get the tabs underneath, so Back works.
 */
export const unstable_settings = {
  anchor: '(tabs)',
};

export default function AppLayout() {
  return (
    <Stack screenOptions={screenOptions}>
      <Stack.Screen name="(tabs)" options={{ headerShown: false, title: 'Back' }} />
      <Stack.Screen name="facility/[id]/index" options={{ title: '' }} />
      <Stack.Screen name="facility/[id]/book" options={{ title: 'Pick a time' }} />
      <Stack.Screen name="facility/[id]/weekly" options={{ title: 'Weekly booking' }} />
      <Stack.Screen name="booking/[id]" options={{ title: 'Booking' }} />
      <Stack.Screen name="weekly/[id]" options={{ title: 'Weekly booking' }} />
      <Stack.Screen name="payment-return" options={{ title: 'Payment' }} />
      <Stack.Screen name="profile/edit" options={{ title: 'Edit profile' }} />
      <Stack.Screen name="profile/password" options={{ title: 'Change password' }} />
      <Stack.Screen name="manage/new" options={{ title: 'New facility' }} />
      <Stack.Screen name="manage/[facilityId]/index" options={{ title: '' }} />
      <Stack.Screen name="manage/[facilityId]/edit" options={{ title: 'Facility details' }} />
      <Stack.Screen name="manage/[facilityId]/courts" options={{ title: 'Courts' }} />
      <Stack.Screen name="manage/[facilityId]/photos" options={{ title: 'Photos' }} />
      <Stack.Screen name="manage/[facilityId]/hours" options={{ title: 'Opening hours' }} />
      <Stack.Screen name="manage/[facilityId]/new-booking" options={{ title: 'New booking' }} />
      <Stack.Screen name="manage/[facilityId]/block" options={{ title: 'Block courts' }} />
      <Stack.Screen name="manage/[facilityId]/reports" options={{ title: 'Reports' }} />
      <Stack.Screen name="manage/[facilityId]/activity" options={{ title: 'Activity' }} />
      <Stack.Screen name="manage/[facilityId]/customers/index" options={{ title: 'Customers' }} />
      <Stack.Screen name="manage/[facilityId]/customers/bookings" options={{ title: '' }} />
      <Stack.Screen name="manage/[facilityId]/staff/index" options={{ title: 'Staff' }} />
      <Stack.Screen name="manage/[facilityId]/staff/new" options={{ title: 'Add staff' }} />
      <Stack.Screen name="manage/[facilityId]/staff/[staffId]" options={{ title: '' }} />
      <Stack.Screen name="manage/court/[courtId]/pricing" options={{ title: 'Prices' }} />
    </Stack>
  );
}
