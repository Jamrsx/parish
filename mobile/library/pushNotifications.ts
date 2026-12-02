import { Platform } from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import Constants from 'expo-constants';
import * as Device from 'expo-device';
import * as Notifications from 'expo-notifications';
import { api } from './api';

const STORED_TOKEN_KEY = 'expo_push_token';

// Show notifications as a banner with sound even while the app is open
Notifications.setNotificationHandler({
  handleNotification: async () => ({
    shouldShowBanner: true,
    shouldShowList: true,
    shouldPlaySound: true,
    shouldSetBadge: true,
  }),
});

/**
 * Ask for notification permission and register this phone so parish notifications
 * arrive even when the app is closed. Safe to call on every app start; it does nothing
 * on emulators, in Expo Go on Android, or when permission is denied.
 */
export async function registerForPushNotifications(): Promise<string | null> {
  try {
    if (Platform.OS === 'web' || !Device.isDevice) {
      console.log('[Push] Skipped: not a physical phone');
      return null;
    }

    if (Platform.OS === 'android') {
      await Notifications.setNotificationChannelAsync('default', {
        name: 'Parish notifications',
        importance: Notifications.AndroidImportance.MAX,
        vibrationPattern: [0, 250, 250, 250],
        lightColor: '#2563EB',
      });
    }

    const current = await Notifications.getPermissionsAsync();
    let status = current.status;
    if (status !== 'granted') {
      status = (await Notifications.requestPermissionsAsync()).status;
    }
    if (status !== 'granted') {
      console.log('[Push] Permission not granted');
      return null;
    }

    const projectId =
      Constants.expoConfig?.extra?.eas?.projectId ?? Constants.easConfig?.projectId;
    const token = (await Notifications.getExpoPushTokenAsync({ projectId })).data;
    console.log('[Push] Expo push token', token);

    const res = await api.savePushToken(token, Platform.OS);
    if (res.success) {
      await AsyncStorage.setItem(STORED_TOKEN_KEY, token);
    } else {
      console.warn('[Push] Could not save token', res.message);
    }
    return token;
  } catch (error) {
    // e.g. Expo Go on Android (no remote push) or missing Firebase setup in the build
    console.warn('[Push] Registration failed', error);
    return null;
  }
}

/** On logout: stop this phone from getting the old user's notifications. */
export async function unregisterPushNotifications(): Promise<void> {
  try {
    const token = await AsyncStorage.getItem(STORED_TOKEN_KEY);
    if (token) {
      await api.deletePushToken(token);
      await AsyncStorage.removeItem(STORED_TOKEN_KEY);
    }
  } catch (error) {
    console.warn('[Push] Unregister failed', error);
  }
}
