import { Ionicons } from '@expo/vector-icons';
import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import { api, errorMessage, fieldErrors } from '@/lib/api';
import { usePlaces } from '@/lib/queries';
import { colors, font, radius, spacing } from '@/lib/theme';
import { useDebounced } from '@/lib/useDebounced';
import type { Facility, Place } from '@/lib/types';

import { Button, Notice, Screen, SectionTitle, SwitchRow, TextField } from './ui';

type Form = Record<
  'name' | 'description' | 'address' | 'city' | 'province' | 'postal_code' | 'phone' | 'email' | 'latitude' | 'longitude',
  string
>;

/** What to look up on the map: street (and area), city, province. */
function addressQuery(form: Form): string {
  return [form.address, form.city, form.province].map((part) => part.trim()).filter(Boolean).join(', ');
}

const round = (value: number) => String(Math.round(value * 1e6) / 1e6);

function toForm(facility?: Facility): Form {
  return {
    name: facility?.name ?? '',
    description: facility?.description ?? '',
    address: facility?.address ?? '',
    city: facility?.city ?? '',
    province: facility?.province ?? '',
    postal_code: facility?.postal_code ?? '',
    phone: facility?.phone ?? '',
    email: facility?.email ?? '',
    latitude: facility?.latitude?.toString() ?? '',
    longitude: facility?.longitude?.toString() ?? '',
  };
}

/** Create (no facility) or edit a facility's details. */
export function FacilityForm({ facility, onSaved }: { facility?: Facility; onSaved: (facility: Facility) => void }) {
  const [form, setForm] = useState<Form>(() => toForm(facility));
  const [isActive, setIsActive] = useState(facility?.is_active ?? true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<unknown>(null);

  const set = (key: keyof Form) => (value: string) => setForm((f) => ({ ...f, [key]: value }));
  const errors = fieldErrors(error);

  // The map position follows the address: once the owner stops typing, look
  // it up and fill in latitude and longitude with the best match. A facility
  // that already has coordinates keeps them until its address changes, and
  // coordinates the owner typed themselves are never overwritten.
  const query = useDebounced(addressQuery(form), 700);
  const hasStreetAndCity = form.address.trim() !== '' && form.city.trim() !== '';
  const [lookedUp, setLookedUp] = useState(() => (facility?.latitude != null ? addressQuery(toForm(facility)) : ''));
  const [typedCoordinates, setTypedCoordinates] = useState(false);
  const places = usePlaces(query, hasStreetAndCity && query !== lookedUp && !typedCoordinates);
  const [matchedFor, setMatchedFor] = useState<string | null>(null);

  const choosePlace = (place: Place) => {
    setForm((f) => ({ ...f, latitude: round(place.lat), longitude: round(place.lng) }));
    setLookedUp(query);
    setMatchedFor(place.label);
  };

  // Adjusting state while rendering (not in an effect): apply the first match once per address.
  if (places.data && query !== lookedUp && !typedCoordinates && hasStreetAndCity) {
    setLookedUp(query);
    if (places.data[0]) {
      setForm((f) => ({ ...f, latitude: round(places.data[0].lat), longitude: round(places.data[0].lng) }));
      setMatchedFor(places.data[0].label);
    } else {
      setMatchedFor(null);
    }
  }

  const setCoordinate = (key: 'latitude' | 'longitude') => (value: string) => {
    setTypedCoordinates(true);
    setMatchedFor(null);
    set(key)(value);
  };
  const otherMatches = (places.data ?? []).filter((place) => place.label !== matchedFor).slice(0, 3);
  const searching = places.isFetching || (hasStreetAndCity && query !== addressQuery(form) && !typedCoordinates);

  const save = async () => {
    setSaving(true);
    setError(null);

    const blankToNull = (value: string) => (value.trim() === '' ? null : value.trim());
    const body = {
      ...Object.fromEntries(Object.entries(form).map(([key, value]) => [key, blankToNull(value)])),
      name: form.name.trim(),
      latitude: blankToNull(form.latitude) === null ? null : Number(form.latitude),
      longitude: blankToNull(form.longitude) === null ? null : Number(form.longitude),
      ...(facility ? { is_active: isActive } : {}),
    };

    try {
      const { data } = facility ? await api.put<Facility>(`/facilities/${facility.id}`, body) : await api.post<Facility>('/facilities', body);
      onSaved(data);
    } catch (e) {
      setError(e);
      setSaving(false);
    }
  };

  return (
    <Screen footer={<Button title={facility ? 'Save' : 'Create facility'} onPress={save} loading={saving} disabled={!form.name} />}>
      <Notice message={error && !Object.keys(errors).length ? errorMessage(error) : null} />
      {Object.keys(errors).length ? <Notice message="Please check the highlighted fields." /> : null}
      <TextField label="Name" value={form.name} onChangeText={set('name')} error={errors.name} />
      <TextField label="Description" value={form.description} onChangeText={set('description')} multiline error={errors.description} />

      <SectionTitle>Address</SectionTitle>
      <TextField label="Street address" value={form.address} onChangeText={set('address')} error={errors.address} />
      <TextField label="City" value={form.city} onChangeText={set('city')} error={errors.city} />
      <TextField label="Province" value={form.province} onChangeText={set('province')} error={errors.province} />
      <TextField label="Postal code" value={form.postal_code} onChangeText={set('postal_code')} keyboardType="number-pad" error={errors.postal_code} />
      <SectionTitle>Map location</SectionTitle>
      <View style={styles.located}>
        <Ionicons
          name={matchedFor ? 'location' : 'location-outline'}
          size={18}
          color={matchedFor ? colors.primary : colors.muted}
        />
        <Text style={[font.small, styles.flex]}>
          {!hasStreetAndCity
            ? 'Enter the street and city: the map position fills in from them.'
            : searching
              ? 'Finding the address on the map…'
              : matchedFor
                ? `Found: ${matchedFor}`
                : places.isError
                  ? 'The map search is not available right now. Enter the coordinates yourself, or try again later.'
                  : places.data && !places.data.length
                    ? 'Couldn’t find this address on the map. Check the street and city, or enter the coordinates yourself.'
                    : typedCoordinates
                      ? 'Using the coordinates you entered.'
                      : form.latitude && form.longitude
                        ? 'Saved map position.'
                        : ''}
        </Text>
      </View>
      {otherMatches.length ? (
        <View style={styles.matches}>
          <Text style={font.small}>Not right? Other matches:</Text>
          {otherMatches.map((place) => (
            <Pressable
              key={place.label}
              accessibilityRole="button"
              onPress={() => choosePlace(place)}
              style={({ pressed }) => [styles.match, pressed && styles.matchPressed]}
            >
              <Ionicons name="location-outline" size={16} color={colors.primary} />
              <Text style={[font.body, styles.flex]} numberOfLines={1}>
                {place.label}
              </Text>
            </Pressable>
          ))}
        </View>
      ) : null}
      <TextField
        label="Latitude"
        value={form.latitude}
        onChangeText={setCoordinate('latitude')}
        keyboardType="numbers-and-punctuation"
        hint="Filled in from the address. Lets customers find you with nearby search."
        error={errors.latitude}
      />
      <TextField
        label="Longitude"
        value={form.longitude}
        onChangeText={setCoordinate('longitude')}
        keyboardType="numbers-and-punctuation"
        error={errors.longitude}
      />

      <SectionTitle>Contact</SectionTitle>
      <TextField label="Phone" value={form.phone} onChangeText={set('phone')} keyboardType="phone-pad" error={errors.phone} />
      <TextField label="Email" value={form.email} onChangeText={set('email')} autoCapitalize="none" keyboardType="email-address" error={errors.email} />

      {facility ? <SwitchRow label="Visible to customers" value={isActive} onValueChange={setIsActive} /> : null}
    </Screen>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  located: { flexDirection: 'row', alignItems: 'center', gap: spacing.sm },
  matches: { gap: spacing.xs },
  match: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.sm,
    minHeight: 40,
    paddingHorizontal: spacing.md,
    borderRadius: radius.md,
    borderWidth: 1,
    borderColor: colors.border,
    backgroundColor: colors.card,
  },
  matchPressed: { backgroundColor: colors.border },
});
