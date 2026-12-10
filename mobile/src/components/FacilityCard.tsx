import { Ionicons } from '@expo/vector-icons';
import type { ReactNode } from 'react';
import { Image, StyleSheet, Text, View } from 'react-native';

import { imageUrl, peso } from '@/lib/format';
import { colors, font, radius, spacing } from '@/lib/theme';
import type { Facility } from '@/lib/types';

import { Card } from './ui';

export function FacilityCard({ facility, onPress, badge, children }: { facility: Facility; onPress: () => void; badge?: string; children?: ReactNode }) {
  const image = facility.cover_image ?? facility.images?.find((i) => i.is_primary) ?? facility.images?.[0];

  return (
    <Card onPress={onPress} style={styles.card}>
      {image ? (
        <Image source={{ uri: imageUrl(image.url) }} style={styles.image} accessibilityLabel={image.alt_text ?? facility.name} />
      ) : (
        <View style={[styles.image, styles.placeholder]}>
          <Ionicons name="image-outline" size={28} color={colors.muted} />
        </View>
      )}
      <View style={styles.body}>
        <View style={styles.titleRow}>
          <Text style={[font.heading, styles.title]} numberOfLines={1}>
            {facility.name}
          </Text>
          {badge ? <Text style={styles.badge}>{badge}</Text> : null}
        </View>
        <Text style={font.small} numberOfLines={1}>
          {[facility.address, facility.city].filter(Boolean).join(', ')}
        </Text>
        <View style={styles.meta}>
          {facility.price_range ? (
            <Text style={styles.price}>
              {facility.price_range.min === facility.price_range.max
                ? `${peso(facility.price_range.min)}/hr`
                : `${peso(facility.price_range.min)} – ${peso(facility.price_range.max)}/hr`}
            </Text>
          ) : null}
          {facility.distance_km !== undefined ? <Text style={font.small}>{facility.distance_km} km away</Text> : null}
          {!facility.is_active ? <Text style={styles.inactive}>Hidden from customers</Text> : null}
        </View>
      </View>
      {children}
    </Card>
  );
}

const styles = StyleSheet.create({
  card: { padding: 0, overflow: 'hidden' },
  image: { width: '100%', height: 150, backgroundColor: colors.border },
  placeholder: { alignItems: 'center', justifyContent: 'center' },
  body: { padding: spacing.lg, gap: spacing.xs },
  titleRow: { flexDirection: 'row', alignItems: 'center', gap: spacing.sm },
  title: { flex: 1 },
  badge: {
    fontSize: 12,
    fontWeight: '600',
    color: colors.primary,
    backgroundColor: colors.primarySoft,
    borderRadius: radius.pill,
    paddingHorizontal: spacing.sm,
    paddingVertical: 2,
    overflow: 'hidden',
  },
  meta: { flexDirection: 'row', gap: spacing.md, marginTop: spacing.xs, flexWrap: 'wrap' },
  price: { fontSize: 14, fontWeight: '600', color: colors.text },
  inactive: { fontSize: 13, color: colors.warning },
});
