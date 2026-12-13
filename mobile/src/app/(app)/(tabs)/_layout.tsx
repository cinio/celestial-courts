import { Ionicons } from '@expo/vector-icons';
import { Tabs } from 'expo-router';
import type { ComponentProps } from 'react';
import type { ColorValue } from 'react-native';

import { isManager, seesOnlyOwnFacilities, useAuth } from '@/lib/auth';
import { colors } from '@/lib/theme';

type IconName = ComponentProps<typeof Ionicons>['name'];

function icon(name: IconName) {
  return function TabIcon({ color, size }: { color: ColorValue; size: number }) {
    return <Ionicons name={name} color={color as string} size={size} />;
  };
}

export default function TabsLayout() {
  const { user } = useAuth();
  // Owners and staff: Bookings (customers' bookings at their venues), Manage, Profile.
  const manager = seesOnlyOwnFacilities(user);

  return (
    <Tabs
      screenOptions={{
        tabBarActiveTintColor: colors.primary,
        headerTitleStyle: { color: colors.text },
        sceneStyle: { backgroundColor: colors.background },
      }}
    >
      <Tabs.Screen name="index" options={{ title: 'Explore', tabBarIcon: icon('search'), href: manager ? null : undefined }} />
      <Tabs.Screen
        name="bookings"
        options={{ title: manager ? 'Customer bookings' : 'My bookings', tabBarLabel: 'Bookings', tabBarIcon: icon('calendar') }}
      />
      <Tabs.Screen
        name="manage"
        options={{ title: 'Manage', tabBarLabel: 'Manage', tabBarIcon: icon('business'), href: isManager(user) ? undefined : null }}
      />
      <Tabs.Screen name="profile" options={{ title: 'Profile', tabBarIcon: icon('person-circle') }} />
    </Tabs>
  );
}
