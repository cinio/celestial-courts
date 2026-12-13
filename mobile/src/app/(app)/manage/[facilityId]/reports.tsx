import { useQuery } from '@tanstack/react-query';
import { useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { Card, Chip, ChipRow, EmptyState, ErrorView, LoadingView, Screen, SectionTitle } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { addDays, facilityToday, formatDate, formatTime, peso, WEEKDAYS_SHORT } from '@/lib/format';
import { colors, font, radius, spacing } from '@/lib/theme';
import type { FacilityReport } from '@/lib/types';

const RANGES = [
  { days: 7, label: '7 days' },
  { days: 30, label: '30 days' },
  { days: 90, label: '90 days' },
  { days: 365, label: 'Year' },
] as const;

/** Owner report: bookings, money and how busy the courts are. */
export default function ReportsScreen() {
  const facilityId = Number(useLocalSearchParams<{ facilityId: string }>().facilityId);
  const [days, setDays] = useState<number>(30);
  const to = facilityToday();
  const from = addDays(to, -(days - 1));

  const report = useQuery({
    queryKey: ['facility-report', facilityId, from, to],
    queryFn: async () => (await api.get<FacilityReport>(`/facilities/${facilityId}/reports`, { from, to })).data,
  });

  const header = (
    <>
      <ChipRow>
        {RANGES.map((range) => (
          <Chip key={range.days} label={range.label} selected={days === range.days} onPress={() => setDays(range.days)} />
        ))}
      </ChipRow>
      <Text style={font.small}>
        {formatDate(from, false)} – {formatDate(to, false)}
      </Text>
    </>
  );

  if (report.isPending) {
    return (
      <Screen>
        {header}
        <LoadingView />
      </Screen>
    );
  }

  if (report.isError) {
    return (
      <Screen>
        {header}
        <ErrorView message={errorMessage(report.error)} onRetry={() => report.refetch()} />
      </Screen>
    );
  }

  const r = report.data;
  const s = r.summary;
  const busiestHours = r.by_hour.filter((row) => row.bookings > 0);
  // Long ranges: one bar per week keeps the chart readable.
  const dayBars = days > 31 ? byWeek(r.by_day) : r.by_day.map((row) => ({ label: formatDate(row.date, false).replace(/^\w+, /, ''), value: row.revenue, bookings: row.bookings }));

  return (
    <Screen refreshing={report.isRefetching} onRefresh={() => report.refetch()}>
      {header}

      <View style={styles.tiles}>
        <Tile label="Revenue" value={peso(s.revenue)} />
        <Tile label="Bookings" value={String(s.bookings)} />
        <Tile label="Hours booked" value={String(s.hours_booked)} />
        <Tile label="Courts in use" value={`${s.utilization}%`} hint="of open hours" />
        <Tile label="Average booking" value={peso(s.average_booking)} />
        <Tile label="Cancelled" value={String(s.cancelled)} hint={`${s.cancellation_rate}% of bookings`} />
        <Tile label="No-shows" value={String(s.no_shows)} hint={`${s.no_show_rate}%`} />
        <Tile label="Walk-ins" value={String(s.walk_ins)} hint={`${s.booked_by_staff} by staff · ${s.booked_online} online`} />
      </View>

      {s.bookings === 0 && s.cancelled === 0 ? (
        <EmptyState icon="bar-chart-outline" title="No bookings in this period" message="Pick a longer range." />
      ) : (
        <>
          <SectionTitle>Revenue {days > 31 ? 'by week' : 'by day'}</SectionTitle>
          <Card>
            <Bars rows={dayBars} format={(value) => peso(value)} vertical />
          </Card>

          <SectionTitle>Courts</SectionTitle>
          <Card>
            {r.by_court.map((court) => (
              <View key={court.court_id} style={styles.row}>
                <View style={styles.flex}>
                  <Text style={font.body}>{court.name}</Text>
                  <Text style={font.small}>
                    {court.bookings} bookings · {court.hours_booked} h · {peso(court.revenue)}
                  </Text>
                </View>
                <Meter percent={court.utilization} />
              </View>
            ))}
          </Card>

          {busiestHours.length ? (
            <>
              <SectionTitle>Busiest times</SectionTitle>
              <Card>
                <Bars rows={busiestHours.map((row) => ({ label: formatTime(`${String(row.hour).padStart(2, '0')}:00`), value: row.bookings }))} format={(value) => `${value}`} />
              </Card>
              <Card>
                <Bars rows={r.by_weekday.map((row) => ({ label: WEEKDAYS_SHORT[row.day_of_week], value: row.bookings }))} format={(value) => `${value}`} />
              </Card>
            </>
          ) : null}

          {r.top_customers.length ? (
            <>
              <SectionTitle>Top customers</SectionTitle>
              <Card>
                {r.top_customers.map((customer, index) => (
                  <View key={`${customer.user_id ?? customer.name}-${index}`} style={styles.row}>
                    <View style={styles.flex}>
                      <Text style={font.body}>
                        {customer.name}
                        {customer.walk_in ? <Text style={font.small}> · walk-in</Text> : null}
                      </Text>
                      <Text style={font.small}>
                        {customer.bookings} bookings
                        {customer.no_shows ? ` · ${customer.no_shows} no-show` : ''}
                        {customer.cancelled ? ` · ${customer.cancelled} cancelled` : ''}
                      </Text>
                    </View>
                    <Text style={font.body}>{peso(customer.revenue)}</Text>
                  </View>
                ))}
              </Card>
            </>
          ) : null}
        </>
      )}
    </Screen>
  );
}

function byWeek(rows: FacilityReport['by_day']) {
  const weeks: { label: string; value: number; bookings: number }[] = [];

  rows.forEach((row, index) => {
    if (index % 7 === 0) weeks.push({ label: formatDate(row.date, false).replace(/^\w+, /, ''), value: 0, bookings: 0 });
    const week = weeks[weeks.length - 1];
    week.value += row.revenue;
    week.bookings += row.bookings;
  });

  return weeks;
}

function Tile({ label, value, hint }: { label: string; value: string; hint?: string }) {
  return (
    <View style={styles.tile}>
      <Text style={font.small}>{label}</Text>
      <Text style={styles.tileValue}>{value}</Text>
      {hint ? <Text style={font.small}>{hint}</Text> : null}
    </View>
  );
}

function Meter({ percent }: { percent: number }) {
  return (
    <View style={styles.meterBox}>
      <View style={styles.meterTrack}>
        <View style={[styles.meterFill, { width: `${Math.min(percent, 100)}%` }]} />
      </View>
      <Text style={font.small}>{percent}%</Text>
    </View>
  );
}

/** Horizontal bars (label, bar, value), or vertical columns when there are many. */
function Bars({ rows, format, vertical }: { rows: { label: string; value: number }[]; format: (value: number) => string; vertical?: boolean }) {
  const max = Math.max(1, ...rows.map((row) => row.value));

  if (vertical) {
    const best = rows.reduce((top, row) => (row.value > top.value ? row : top), rows[0]);

    return (
      <View>
        <View style={styles.columns}>
          {rows.map((row, index) => (
            <View key={`${row.label}-${index}`} style={styles.column}>
              <View style={[styles.columnFill, { height: `${(row.value / max) * 100}%` }]} />
            </View>
          ))}
        </View>
        <View style={styles.rowBetween}>
          <Text style={font.small}>{rows[0]?.label}</Text>
          <Text style={font.small}>{rows[rows.length - 1]?.label}</Text>
        </View>
        {best && best.value > 0 ? (
          <Text style={font.small}>
            Best: {best.label} · {format(best.value)}
          </Text>
        ) : null}
      </View>
    );
  }

  return (
    <View style={styles.bars}>
      {rows.map((row) => (
        <View key={row.label} style={styles.barRow}>
          <Text style={[font.small, styles.barLabel]}>{row.label}</Text>
          <View style={styles.barTrack}>
            <View style={[styles.barFill, { width: `${(row.value / max) * 100}%` }]} />
          </View>
          <Text style={[font.small, styles.barValue]}>{format(row.value)}</Text>
        </View>
      ))}
    </View>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  tiles: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.sm },
  tile: {
    flexBasis: '47%',
    flexGrow: 1,
    backgroundColor: colors.card,
    borderRadius: radius.md,
    borderWidth: 1,
    borderColor: colors.border,
    padding: spacing.md,
    gap: 2,
  },
  tileValue: { fontSize: 20, fontWeight: '700', color: colors.text },
  row: { flexDirection: 'row', alignItems: 'center', gap: spacing.md, paddingVertical: spacing.xs },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between' },
  meterBox: { width: 90, alignItems: 'flex-end', gap: 2 },
  meterTrack: { width: '100%', height: 8, borderRadius: radius.pill, backgroundColor: colors.primarySoft, overflow: 'hidden' },
  meterFill: { height: '100%', backgroundColor: colors.primary },
  columns: { flexDirection: 'row', alignItems: 'flex-end', height: 120, gap: 2 },
  column: { flex: 1, height: '100%', justifyContent: 'flex-end' },
  columnFill: { backgroundColor: colors.primary, borderTopLeftRadius: 2, borderTopRightRadius: 2, minHeight: 1 },
  bars: { gap: spacing.xs },
  barRow: { flexDirection: 'row', alignItems: 'center', gap: spacing.sm },
  barLabel: { width: 64 },
  barTrack: { flex: 1, height: 10, borderRadius: radius.pill, backgroundColor: colors.primarySoft, overflow: 'hidden' },
  barFill: { height: '100%', backgroundColor: colors.primary },
  barValue: { width: 40, textAlign: 'right' },
});
