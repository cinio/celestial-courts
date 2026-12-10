import { Ionicons } from '@expo/vector-icons';
import { Image, Pressable, StyleSheet, View, type StyleProp, type ViewStyle } from 'react-native';

import { imageUrl } from '@/lib/format';
import { colors, radius } from '@/lib/theme';

/**
 * A court's photo, or a placeholder when it has none. With onPress (and a
 * photo) it is tappable, e.g. to open it full screen.
 */
export function CourtPhoto({
  url,
  size = 56,
  style,
  onPress,
  label = 'court',
}: {
  url: string | null | undefined;
  size?: number;
  style?: StyleProp<ViewStyle>;
  onPress?: () => void;
  label?: string;
}) {
  const box = { width: size * 1.4, height: size };

  if (!url) {
    return (
      <View style={[styles.box, box, style]}>
        <Ionicons name="grid-outline" size={size * 0.4} color={colors.muted} />
      </View>
    );
  }

  return (
    <Pressable
      onPress={onPress}
      disabled={!onPress}
      style={({ pressed }) => [styles.box, box, style, pressed && styles.pressed]}
      accessibilityRole={onPress ? 'imagebutton' : 'image'}
      accessibilityLabel={onPress ? `View photo of ${label}` : `Photo of ${label}`}
    >
      <Image source={{ uri: imageUrl(url) }} style={box} />
    </Pressable>
  );
}

const styles = StyleSheet.create({
  pressed: { opacity: 0.75 },
  box: { borderRadius: radius.md, overflow: 'hidden', backgroundColor: colors.border, alignItems: 'center', justifyContent: 'center' },
});
