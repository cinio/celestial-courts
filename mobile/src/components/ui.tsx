import { Ionicons } from '@expo/vector-icons';
import type { ComponentProps, ComponentRef, ReactNode, Ref } from 'react';
import {
  ActivityIndicator,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  View,
  type StyleProp,
  type TextInputProps,
  type ViewStyle,
} from 'react-native';

import { colors, font, radius, spacing } from '@/lib/theme';

export type IconName = ComponentProps<typeof Ionicons>['name'];

/** A scrolling screen body with optional pull-to-refresh. */
export function Screen({
  children,
  refreshing,
  onRefresh,
  footer,
}: {
  children: ReactNode;
  refreshing?: boolean;
  onRefresh?: () => void;
  footer?: ReactNode;
}) {
  return (
    <View style={styles.flex}>
      <ScrollView
        style={styles.flex}
        contentContainerStyle={styles.screen}
        keyboardShouldPersistTaps="handled"
        refreshControl={onRefresh ? <RefreshControl refreshing={!!refreshing} onRefresh={onRefresh} /> : undefined}
      >
        {children}
      </ScrollView>
      {footer ? <View style={styles.footer}>{footer}</View> : null}
    </View>
  );
}

type ButtonVariant = 'primary' | 'secondary' | 'danger' | 'ghost';

export function Button({
  title,
  onPress,
  variant = 'primary',
  loading,
  disabled,
  icon,
  style,
  compact,
}: {
  title: string;
  onPress: () => void;
  variant?: ButtonVariant;
  loading?: boolean;
  disabled?: boolean;
  icon?: IconName;
  style?: StyleProp<ViewStyle>;
  compact?: boolean;
}) {
  const inactive = disabled || loading;
  const textColor = variant === 'primary' || variant === 'danger' ? '#fff' : variant === 'secondary' ? colors.primary : colors.text;

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ disabled: !!inactive, busy: !!loading }}
      onPress={onPress}
      disabled={inactive}
      style={({ pressed }) => [
        styles.button,
        compact && styles.buttonCompact,
        styles[`button_${variant}`],
        inactive && styles.buttonDisabled,
        pressed && !inactive && styles.pressed,
        style,
      ]}
    >
      {loading ? (
        <ActivityIndicator color={textColor} />
      ) : (
        <View style={styles.row}>
          {icon ? <Ionicons name={icon} size={compact ? 16 : 18} color={textColor} style={styles.buttonIcon} /> : null}
          <Text style={[styles.buttonText, compact && styles.buttonTextCompact, { color: textColor }]}>{title}</Text>
        </View>
      )}
    </Pressable>
  );
}

/** What a TextField's ref points at: call .focus() on it. */
export type TextFieldHandle = ComponentRef<typeof TextInput>;

/**
 * A labelled input. error turns it red and shows the message under it;
 * invalid turns it red without a message (when the message sits elsewhere).
 * Pass ref to focus it, e.g. to take the user to the first invalid field.
 */
export function TextField({
  label,
  error,
  hint,
  invalid,
  ref,
  ...props
}: TextInputProps & { label: string; error?: string | null; hint?: string; invalid?: boolean; ref?: Ref<TextFieldHandle> }) {
  const bad = !!error || !!invalid;

  return (
    <View style={styles.field}>
      <Text style={[styles.label, bad && styles.labelError]}>{label}</Text>
      <TextInput
        ref={ref}
        placeholderTextColor={colors.muted}
        style={[styles.input, bad ? styles.inputError : null, props.multiline && styles.inputMultiline]}
        accessibilityLabel={label}
        aria-invalid={bad}
        {...props}
      />
      {error ? <FieldError message={error} /> : hint ? <Text style={styles.hint}>{hint}</Text> : null}
    </View>
  );
}

/** A field's error message, with an icon pointing it out. */
export function FieldError({ message }: { message?: string | null }) {
  if (!message) return null;

  return (
    <View style={styles.errorRow} accessibilityRole="alert">
      <Ionicons name="alert-circle" size={15} color={colors.danger} style={styles.errorIcon} />
      <Text style={[styles.errorText, styles.flexShrink]}>{message}</Text>
    </View>
  );
}

export function SwitchRow({ label, value, onValueChange, disabled }: { label: string; value: boolean; onValueChange: (v: boolean) => void; disabled?: boolean }) {
  return (
    <View style={[styles.row, styles.switchRow]}>
      <Text style={font.body}>{label}</Text>
      <Switch value={value} onValueChange={onValueChange} disabled={disabled} trackColor={{ true: colors.primary }} />
    </View>
  );
}

export function Card({ children, onPress, style }: { children: ReactNode; onPress?: () => void; style?: StyleProp<ViewStyle> }) {
  if (!onPress) {
    return <View style={[styles.card, style]}>{children}</View>;
  }

  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={({ pressed }) => [styles.card, pressed && styles.pressed, style]}>
      {children}
    </Pressable>
  );
}

export function SectionTitle({ children, action }: { children: ReactNode; action?: ReactNode }) {
  return (
    <View style={[styles.row, styles.sectionTitle]}>
      <Text style={font.heading}>{children}</Text>
      {action}
    </View>
  );
}

export function Chip({
  label,
  selected,
  onPress,
  icon,
}: {
  label: string;
  selected?: boolean;
  onPress?: () => void;
  icon?: ComponentProps<typeof Ionicons>['name'];
}) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ selected: !!selected }}
      onPress={onPress}
      disabled={!onPress}
      style={[styles.chip, selected && styles.chipSelected, icon && styles.chipWithIcon]}
    >
      {icon ? <Ionicons name={icon} size={14} color={selected ? '#fff' : colors.text} /> : null}
      <Text style={[styles.chipText, selected && styles.chipTextSelected]}>{label}</Text>
    </Pressable>
  );
}

export function ChipRow({ children }: { children: ReactNode }) {
  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chipRow}>
      {children}
    </ScrollView>
  );
}

export function LoadingView({ label }: { label?: string }) {
  return (
    <View style={styles.center}>
      <ActivityIndicator size="large" color={colors.primary} />
      {label ? <Text style={[font.small, styles.centerText]}>{label}</Text> : null}
    </View>
  );
}

export function ErrorView({ message, onRetry }: { message: string; onRetry?: () => void }) {
  return (
    <View style={styles.center}>
      <Ionicons name="cloud-offline-outline" size={40} color={colors.muted} />
      <Text style={[font.body, styles.centerText]}>{message}</Text>
      {onRetry ? <Button title="Try again" variant="secondary" onPress={onRetry} style={styles.retry} /> : null}
    </View>
  );
}

export function EmptyState({ icon = 'search-outline', title, message, action }: { icon?: IconName; title: string; message?: string; action?: ReactNode }) {
  return (
    <View style={styles.empty}>
      <Ionicons name={icon} size={40} color={colors.muted} />
      <Text style={[font.heading, styles.centerText]}>{title}</Text>
      {message ? <Text style={[font.small, styles.centerText]}>{message}</Text> : null}
      {action}
    </View>
  );
}

/** A banner for an error that isn't tied to one field. */
export function Notice({ message, tone = 'danger' }: { message?: string | null; tone?: 'danger' | 'warning' | 'success' | 'info' }) {
  if (!message) return null;

  const palette = {
    danger: [colors.dangerSoft, colors.danger],
    warning: [colors.warningSoft, colors.warning],
    success: [colors.successSoft, colors.success],
    info: [colors.primarySoft, colors.primary],
  }[tone];

  return (
    <View accessibilityRole="alert" style={[styles.notice, { backgroundColor: palette[0] }]}>
      <Text style={{ color: palette[1], fontSize: 14 }}>{message}</Text>
    </View>
  );
}

export function InfoRow({ icon, children }: { icon: IconName; children: ReactNode }) {
  return (
    <View style={[styles.row, styles.infoRow]}>
      <Ionicons name={icon} size={18} color={colors.muted} style={styles.infoIcon} />
      <Text style={[font.body, styles.flex]}>{children}</Text>
    </View>
  );
}

export const styles = StyleSheet.create({
  flex: { flex: 1 },
  row: { flexDirection: 'row', alignItems: 'center' },
  screen: { padding: spacing.lg, paddingBottom: spacing.xxl, gap: spacing.md },
  footer: {
    padding: spacing.lg,
    backgroundColor: colors.card,
    borderTopWidth: StyleSheet.hairlineWidth,
    borderTopColor: colors.border,
    gap: spacing.sm,
  },
  pressed: { opacity: 0.75 },
  button: {
    minHeight: 48,
    borderRadius: radius.md,
    paddingHorizontal: spacing.lg,
    alignItems: 'center',
    justifyContent: 'center',
  },
  buttonCompact: { minHeight: 36, paddingHorizontal: spacing.md },
  button_primary: { backgroundColor: colors.primary },
  button_secondary: { backgroundColor: colors.primarySoft },
  button_danger: { backgroundColor: colors.danger },
  button_ghost: { backgroundColor: 'transparent' },
  buttonDisabled: { opacity: 0.5 },
  buttonText: { fontSize: 16, fontWeight: '600' },
  buttonTextCompact: { fontSize: 14 },
  buttonIcon: { marginRight: spacing.xs },
  field: { gap: spacing.xs },
  label: { fontSize: 14, fontWeight: '500', color: colors.text },
  input: {
    minHeight: 46,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: radius.md,
    paddingHorizontal: spacing.md,
    backgroundColor: colors.card,
    fontSize: 16,
    color: colors.text,
  },
  inputMultiline: { minHeight: 90, paddingTop: spacing.md, textAlignVertical: 'top' },
  inputError: { borderColor: colors.danger, borderWidth: 2, backgroundColor: colors.dangerSoft },
  labelError: { color: colors.danger },
  errorRow: { flexDirection: 'row', alignItems: 'flex-start', gap: 4 },
  errorIcon: { marginTop: 1 },
  flexShrink: { flexShrink: 1 },
  errorText: { color: colors.danger, fontSize: 13 },
  hint: { color: colors.muted, fontSize: 13 },
  switchRow: { justifyContent: 'space-between', minHeight: 44 },
  card: {
    backgroundColor: colors.card,
    borderRadius: radius.lg,
    padding: spacing.lg,
    gap: spacing.sm,
    borderWidth: StyleSheet.hairlineWidth,
    borderColor: colors.border,
  },
  sectionTitle: { justifyContent: 'space-between', marginTop: spacing.sm },
  chipRow: { gap: spacing.sm, paddingVertical: spacing.xs },
  chip: {
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.sm,
    borderRadius: radius.pill,
    borderWidth: 1,
    borderColor: colors.border,
    backgroundColor: colors.card,
  },
  chipSelected: { backgroundColor: colors.primary, borderColor: colors.primary },
  chipWithIcon: { flexDirection: 'row', alignItems: 'center', gap: 4 },
  chipText: { fontSize: 14, color: colors.text },
  chipTextSelected: { color: '#fff', fontWeight: '600' },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: spacing.xl, gap: spacing.md },
  centerText: { textAlign: 'center' },
  retry: { alignSelf: 'center', minWidth: 140 },
  empty: { alignItems: 'center', padding: spacing.xl, gap: spacing.sm },
  notice: { borderRadius: radius.md, padding: spacing.md },
  infoRow: { alignItems: 'flex-start', gap: spacing.sm },
  infoIcon: { marginTop: 2 },
});
