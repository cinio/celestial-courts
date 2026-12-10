import * as ImagePicker from 'expo-image-picker';

import type { PickedPhoto } from './api';

/**
 * Let the user pick one photo from their library. Resolves to null if
 * they cancel. Choosing from the library needs no permission prompt.
 *
 * quality < 1 makes the picker re-encode to a smaller JPEG, so phone
 * photos stay under the API's 5 MB limit.
 */
export async function pickPhoto(): Promise<PickedPhoto | null> {
  const result = await ImagePicker.launchImageLibraryAsync({
    mediaTypes: ['images'],
    quality: 0.6,
  });

  if (result.canceled || !result.assets[0]) {
    return null;
  }

  const asset = result.assets[0];
  const type = asset.mimeType ?? 'image/jpeg';
  const extension = type.split('/')[1]?.replace('jpeg', 'jpg') ?? 'jpg';

  return { uri: asset.uri, name: asset.fileName ?? `photo.${extension}`, type };
}
