import { Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';

import { PendingPaymentsProvider } from '@/pending-payments';
import { SessionProvider, useSession } from '@/session';

function RootNavigator() {
  const { isLoading, role } = useSession();

  if (isLoading) {
    return null;
  }

  return (
    <>
      <StatusBar style={role ? 'light' : 'dark'} />
      <Stack screenOptions={{ headerShown: false }}>
        <Stack.Protected guard={role === null}>
          <Stack.Screen name="index" options={{ title: 'Login' }} />
        </Stack.Protected>
        <Stack.Protected guard={role === 'collector'}>
          <Stack.Screen name="collector" options={{ title: 'Lian Keona' }} />
        </Stack.Protected>
        <Stack.Protected guard={role === 'borrower'}>
          <Stack.Screen name="borrower" options={{ title: 'Lian Keona' }} />
        </Stack.Protected>
      </Stack>
    </>
  );
}

export default function RootLayout() {
  return (
    <SessionProvider>
      <PendingPaymentsProvider>
        <RootNavigator />
      </PendingPaymentsProvider>
    </SessionProvider>
  );
}
