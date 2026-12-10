import { useState } from 'react';

import { api, errorMessage, fieldErrors } from '@/lib/api';
import type { Facility } from '@/lib/types';

import { Button, Notice, Screen, SectionTitle, SwitchRow, TextField } from './ui';

type Form = Record<
  'name' | 'description' | 'address' | 'city' | 'province' | 'postal_code' | 'phone' | 'email' | 'latitude' | 'longitude',
  string
>;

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
      <TextField
        label="Latitude"
        value={form.latitude}
        onChangeText={set('latitude')}
        keyboardType="numbers-and-punctuation"
        hint="Optional. Lets customers find you with nearby search, e.g. 14.5547"
        error={errors.latitude}
      />
      <TextField label="Longitude" value={form.longitude} onChangeText={set('longitude')} keyboardType="numbers-and-punctuation" hint="e.g. 121.0244" error={errors.longitude} />

      <SectionTitle>Contact</SectionTitle>
      <TextField label="Phone" value={form.phone} onChangeText={set('phone')} keyboardType="phone-pad" error={errors.phone} />
      <TextField label="Email" value={form.email} onChangeText={set('email')} autoCapitalize="none" keyboardType="email-address" error={errors.email} />

      {facility ? <SwitchRow label="Visible to customers" value={isActive} onValueChange={setIsActive} /> : null}
    </Screen>
  );
}
