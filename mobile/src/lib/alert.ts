import { Alert as NativeAlert, Platform, type AlertButton } from 'react-native';

/**
 * Drop-in for React Native's Alert. react-native-web's Alert.alert is a no-op,
 * so in the browser (used for quick testing in Chrome) confirmations and error
 * messages never showed and their buttons never ran. On web this falls back to
 * window.confirm / window.alert; on iOS and Android it is the native Alert.
 */
function alert(title: string, message?: string, buttons?: AlertButton[]): void {
  if (Platform.OS !== 'web') {
    NativeAlert.alert(title, message, buttons);
    return;
  }

  const text = message ? `${title}\n\n${message}` : title;
  const cancel = buttons?.find((button) => button.style === 'cancel');
  const actions = buttons?.filter((button) => button !== cancel) ?? [];

  if (cancel || actions.length > 1) {
    // A choice: OK runs the first non-cancel button, Cancel runs the cancel one.
    if (globalThis.confirm?.(text)) {
      actions[0]?.onPress?.();
    } else {
      cancel?.onPress?.();
    }
    return;
  }

  globalThis.alert?.(text);
  actions[0]?.onPress?.();
}

export const Alert = { alert };
