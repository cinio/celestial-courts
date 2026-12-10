import { router, Stack, useLocalSearchParams } from 'expo-router';
import { Image, Linking, ScrollView, StyleSheet, Text, View } from 'react-native';

import { Button, Card, Chip, ErrorView, InfoRow, LoadingView, Screen, SectionTitle } from '@/components/ui';
import { errorMessage } from '@/lib/api';
import { describeRefundRules } from '@/lib/booking';
import { formatTime, imageUrl, peso, WEEKDAYS } from '@/lib/format';
import { useFacility } from '@/lib/queries';
import { colors, font, radius, spacing } from '@/lib/theme';

export default function FacilityScreen() {
  const id = Number(useLocalSearchParams<{ id: string }>().id);
  const facility = useFacility(id);

  if (facility.isPending) return <LoadingView />;
  if (facility.isError) return <ErrorView message={errorMessage(facility.error)} onRetry={() => facility.refetch()} />;

  const f = facility.data;
  const courts = (f.courts ?? []).filter((court) => court.is_active);
  const hours = [...(f.operating_hours ?? [])].sort((a, b) => a.day_of_week - b.day_of_week);

  return (
    <>
      <Stack.Screen options={{ title: f.name }} />
      <Screen
        refreshing={facility.isRefetching}
        onRefresh={() => facility.refetch()}
        footer={
          <Button
            title={courts.length ? 'Check availability' : 'No courts to book yet'}
            icon="calendar-outline"
            disabled={!courts.length || !f.is_active}
            onPress={() => router.push(`/facility/${f.id}/book`)}
          />
        }
      >
        {f.images?.length ? (
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.images}>
            {f.images.map((image) => (
              <Image key={image.id} source={{ uri: imageUrl(image.url) }} style={styles.image} accessibilityLabel={image.alt_text ?? f.name} />
            ))}
          </ScrollView>
        ) : null}

        <View style={styles.header}>
          <Text style={font.title}>{f.name}</Text>
          {f.price_range ? <Text style={styles.price}>From {peso(f.price_range.min)}/hr</Text> : null}
          {f.sports?.length ? (
            <View style={styles.wrap}>
              {f.sports.map((sport) => (
                <Chip key={sport.id} label={sport.name} />
              ))}
            </View>
          ) : null}
        </View>

        <Card>
          <InfoRow icon="location-outline">{[f.address, f.city, f.province].filter(Boolean).join(', ')}</InfoRow>
          {f.phone ? (
            <Text style={styles.link} onPress={() => Linking.openURL(`tel:${f.phone}`)}>
              Call {f.phone}
            </Text>
          ) : null}
          {f.latitude !== null && f.longitude !== null ? (
            <Text
              style={styles.link}
              onPress={() => Linking.openURL(`https://www.google.com/maps/search/?api=1&query=${f.latitude},${f.longitude}`)}
            >
              Open in Maps
            </Text>
          ) : null}
        </Card>

        {f.description ? <Text style={font.body}>{f.description}</Text> : null}

        {f.amenities?.length ? (
          <>
            <SectionTitle>Amenities</SectionTitle>
            <View style={styles.wrap}>
              {f.amenities.map((amenity) => (
                <Chip key={amenity.id} label={amenity.name} />
              ))}
            </View>
          </>
        ) : null}

        <SectionTitle>Courts</SectionTitle>
        <Card>
          {courts.length ? (
            courts.map((court) => (
              <Text key={court.id} style={font.body}>
                {court.name}
                {court.sport ? <Text style={font.small}> · {court.sport.name}</Text> : null}
              </Text>
            ))
          ) : (
            <Text style={font.small}>No courts yet.</Text>
          )}
        </Card>

        {hours.length ? (
          <>
            <SectionTitle>Opening hours</SectionTitle>
            <Card>
              {hours.map((day) => (
                <View key={day.id} style={styles.hourRow}>
                  <Text style={font.body}>{WEEKDAYS[day.day_of_week]}</Text>
                  <Text style={day.is_closed || !day.open_time ? styles.closed : font.body}>
                    {day.is_closed || !day.open_time ? 'Closed' : `${formatTime(day.open_time)} – ${formatTime(day.close_time)}`}
                  </Text>
                </View>
              ))}
            </Card>
          </>
        ) : null}

        <SectionTitle>Cancellation policy</SectionTitle>
        <Card>
          {describeRefundRules(f.cancellation_policy?.rules).map((line) => (
            <Text key={line} style={font.body}>
              • {line}
            </Text>
          ))}
          <Text style={font.small}>Unconfirmed holds can always be cancelled. Pay at the venue.</Text>
        </Card>
      </Screen>
    </>
  );
}

const styles = StyleSheet.create({
  images: { gap: spacing.sm },
  image: { width: 280, height: 170, borderRadius: radius.lg, backgroundColor: colors.border },
  header: { gap: spacing.sm },
  price: { fontSize: 16, fontWeight: '600', color: colors.primary },
  wrap: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.sm },
  link: { color: colors.primary, fontWeight: '600', fontSize: 15 },
  hourRow: { flexDirection: 'row', justifyContent: 'space-between' },
  closed: { fontSize: 15, color: colors.muted },
});
