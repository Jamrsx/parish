import { Stack, useRouter } from 'expo-router';
import React, { useEffect } from 'react';
import * as Notifications from 'expo-notifications';
import { AuthGuard } from '../../../components/AuthGuard';
import { NotificationProvider } from '../../../context/NotificationContext';
import { registerForPushNotifications } from '../../../library/pushNotifications';

export default function ProtectedLayout() {
  const router = useRouter();

  // Register this phone for parish notifications, and open Notifications when one is tapped
  useEffect(() => {
    registerForPushNotifications();

    const openNotifications = () => router.push('/Parishioner/(protected)/notification');
    const sub = Notifications.addNotificationResponseReceivedListener(openNotifications);

    // App was opened by tapping a notification while it was closed
    Notifications.getLastNotificationResponseAsync()
      .then((response) => {
        if (response) openNotifications();
      })
      .catch(() => {});

    return () => sub.remove();
  }, [router]);

  return (
    <AuthGuard>
      <NotificationProvider>
        <Stack>
          <Stack.Screen name="(tabs)" options={{ headerShown: false }} />
          <Stack.Screen name="notification" options={{ headerShown: false }} />
          <Stack.Screen name="certificate_request" options={{ headerShown: false }} />
          <Stack.Screen name="forms_request" options={{ headerShown: false }} />
        </Stack>
      </NotificationProvider>
    </AuthGuard>
  );
}
