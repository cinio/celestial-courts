import { Ionicons } from '@expo/vector-icons';
import { useState } from 'react';
import { FlatList, Image, Modal, Pressable, ScrollView, StatusBar, StyleSheet, Text, useWindowDimensions, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { imageUrl } from '@/lib/format';
import { spacing } from '@/lib/theme';

export interface ViewerPhoto {
  url: string;
  caption?: string | null;
}

/** What a screen keeps in state to open the viewer; null when closed. */
export type ViewerState = { photos: ViewerPhoto[]; index: number } | null;

/**
 * Full-screen photos: swipe between them, pinch to zoom (iOS), close
 * with the button or the back gesture.
 */
export function PhotoViewer({ state, onClose }: { state: ViewerState; onClose: () => void }) {
  return (
    <Modal visible={!!state} transparent animationType="fade" onRequestClose={onClose} statusBarTranslucent supportedOrientations={['portrait', 'landscape']}>
      {state ? <Gallery key={`${state.index}-${state.photos.length}`} photos={state.photos} initialIndex={state.index} onClose={onClose} /> : null}
    </Modal>
  );
}

function Gallery({ photos, initialIndex, onClose }: { photos: ViewerPhoto[]; initialIndex: number; onClose: () => void }) {
  const { width, height } = useWindowDimensions();
  const insets = useSafeAreaInsets();
  const [index, setIndex] = useState(initialIndex);
  const current = photos[index];

  return (
    <View style={styles.backdrop}>
      <StatusBar barStyle="light-content" />
      <FlatList
        data={photos}
        horizontal
        pagingEnabled
        showsHorizontalScrollIndicator={false}
        initialScrollIndex={initialIndex}
        getItemLayout={(_, i) => ({ length: width, offset: width * i, index: i })}
        keyExtractor={(photo, i) => `${i}-${photo.url}`}
        onMomentumScrollEnd={(event) => setIndex(Math.round(event.nativeEvent.contentOffset.x / width))}
        renderItem={({ item }) => (
          // A zoomable ScrollView per photo: pinch-to-zoom works on iOS.
          <ScrollView
            style={{ width, height }}
            contentContainerStyle={styles.center}
            maximumZoomScale={4}
            minimumZoomScale={1}
            centerContent
            showsHorizontalScrollIndicator={false}
            showsVerticalScrollIndicator={false}
          >
            <Image source={{ uri: imageUrl(item.url) }} style={{ width, height }} resizeMode="contain" accessibilityLabel={item.caption ?? 'Photo'} />
          </ScrollView>
        )}
      />

      <View style={[styles.topBar, { paddingTop: insets.top + spacing.sm }]} pointerEvents="box-none">
        <Text style={styles.counter}>{photos.length > 1 ? `${index + 1} / ${photos.length}` : ''}</Text>
        <Pressable onPress={onClose} hitSlop={12} style={styles.close} accessibilityRole="button" accessibilityLabel="Close photo">
          <Ionicons name="close" size={26} color="#fff" />
        </Pressable>
      </View>

      {current?.caption ? (
        <View style={[styles.captionBar, { paddingBottom: insets.bottom + spacing.lg }]} pointerEvents="none">
          <Text style={styles.caption}>{current.caption}</Text>
        </View>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  backdrop: { flex: 1, backgroundColor: '#000' },
  center: { flexGrow: 1, alignItems: 'center', justifyContent: 'center' },
  topBar: {
    position: 'absolute',
    top: 0,
    left: 0,
    right: 0,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: spacing.lg,
  },
  counter: { color: '#fff', fontSize: 15, fontWeight: '600' },
  close: { width: 40, height: 40, borderRadius: 20, backgroundColor: 'rgba(255,255,255,0.18)', alignItems: 'center', justifyContent: 'center' },
  captionBar: { position: 'absolute', left: 0, right: 0, bottom: 0, paddingHorizontal: spacing.lg, paddingTop: spacing.xl, backgroundColor: 'rgba(0,0,0,0.45)' },
  caption: { color: '#fff', fontSize: 16, fontWeight: '500', textAlign: 'center' },
});
