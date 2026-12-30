import { router, usePathname } from 'expo-router';
import { type PropsWithChildren, type ReactNode, useState } from 'react';
import { ActivityIndicator, Modal, Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { GreenButton } from '@/components/controls';
import { DialogLayer } from '@/components/dialog';
import { Icon } from '@/components/icon';
import { shortDateTime } from '@/format';
import { usePendingPayments } from '@/pending-payments';
import { type Role, useSession } from '@/session';
import { colors } from '@/theme';
import type { ApiSource } from '@/use-api';

const menus = {
  collector: [
    { label: 'Home', href: '/collector' },
    { label: 'Manage Loan', href: '/collector/loans' },
    { label: 'Manage Borrowers', href: '/collector/borrowers' },
    { label: 'Transactions', href: '/collector/transactions' },
    { label: 'Remittance', href: '/collector/remittances' },
    { label: 'Report Concern', href: '/collector/concern' },
    { label: 'Profile', href: '/collector/profile' },
  ],
  borrower: [
    { label: 'Home', href: '/borrower' },
    { label: 'My Loan', href: '/borrower/loan' },
    { label: 'Transaction', href: '/borrower/transactions' },
    { label: 'Notifications', href: '/borrower/notifications' },
    { label: 'Profile', href: '/borrower/profile' },
  ],
} as const satisfies Record<Role, readonly { label: string; href: string }[]>;

type MenuHref = (typeof menus)[Role][number]['href'];

function MenuButton({ label, onPress, plain = false }: { label: string; onPress: () => void; plain?: boolean }) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={label}
      onPress={onPress}
      hitSlop={8}
      style={!plain && styles.menuButton}
    >
      <Icon name="menu" size={30} color={colors.icon} />
    </Pressable>
  );
}

type Props = PropsWithChildren<{
  title: string;
  /** Replaces the profile shortcut on the right of the header. */
  right?: ReactNode;
  variant?: 'default' | 'bar' | 'centered';
  background?: string;
  /** Server data of the screen. The content is shown once it has loaded. */
  source: ApiSource;
}>;

export function Screen({ title, right, variant = 'default', background = colors.green, source, children }: Props) {
  const { role, signOut } = useSession();
  const { payments } = usePendingPayments();
  const pathname = usePathname();
  const [isMenuOpen, setIsMenuOpen] = useState(false);
  const [isLogoutOpen, setIsLogoutOpen] = useState(false);
  const [isRefreshing, setIsRefreshing] = useState(false);
  const items = role ? menus[role] : [];

  const open = (href: MenuHref) => {
    setIsMenuOpen(false);

    if (href === pathname) {
      return;
    }

    // Keep Home at the bottom of the history so Back always returns to it.
    if (pathname === `/${role}`) {
      router.navigate(href);
    } else {
      router.dismissTo(href);
    }
  };

  const notice =
    source.error ?? (source.savedAt ? `No connection. Showing the data saved on ${shortDateTime(source.savedAt)}.` : null);

  const refresh = async () => {
    setIsRefreshing(true);
    await source.reload();
    setIsRefreshing(false);
  };

  return (
    <SafeAreaView style={[styles.page, { backgroundColor: background }]}>
      <View style={[styles.header, variant !== 'default' && styles.headerBar]}>
        <MenuButton label="Open menu" plain={variant === 'centered'} onPress={() => setIsMenuOpen(true)} />
        <Text
          accessibilityRole="header"
          numberOfLines={1}
          style={[
            styles.title,
            variant !== 'default' && styles.titleYellow,
            variant === 'centered' && styles.titleCentered,
          ]}
        >
          {title}
        </Text>
        {right ?? (
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Open profile"
            hitSlop={8}
            onPress={() => open(role === 'collector' ? '/collector/profile' : '/borrower/profile')}
          >
            <Icon name="profile" size={36} color={colors.icon} />
          </Pressable>
        )}
      </View>
      <ScrollView
        contentContainerStyle={styles.content}
        keyboardShouldPersistTaps="handled"
        refreshControl={<RefreshControl refreshing={isRefreshing} onRefresh={refresh} tintColor={colors.white} />}
      >
        {notice ? (
          <View style={styles.problem} accessibilityRole="alert">
            <Text style={styles.problemText}>{notice}</Text>
            <GreenButton small label={isRefreshing ? 'Please wait…' : 'Try again'} onPress={refresh} disabled={isRefreshing} />
          </View>
        ) : null}
        {source.isReady ? children : null}
        {!source.isReady && !source.error ? (
          <ActivityIndicator size="large" color={colors.white} style={styles.loading} accessibilityLabel="Loading" />
        ) : null}
      </ScrollView>
      <Modal visible={isMenuOpen} transparent animationType="fade" onRequestClose={() => (isLogoutOpen ? setIsLogoutOpen(false) : setIsMenuOpen(false))}>
        <View style={styles.menuShade}>
          <SafeAreaView style={styles.menu}>
            <View style={styles.menuHeader}>
              <Text style={styles.title}>LIAN KEONA</Text>
              <MenuButton label="Close menu" onPress={() => setIsMenuOpen(false)} />
            </View>
            <ScrollView contentContainerStyle={styles.menuItems}>
              {items.map((item) => (
                <Pressable
                  key={item.label}
                  accessibilityRole="button"
                  aria-selected={item.href === pathname}
                  onPress={() => open(item.href)}
                  style={({ pressed }) => [styles.menuItem, pressed && styles.menuItemPressed]}
                >
                  <Text style={styles.menuItemText}>{item.label}</Text>
                </Pressable>
              ))}
              <Pressable
                accessibilityRole="button"
                onPress={() => setIsLogoutOpen(true)}
                style={({ pressed }) => [styles.menuItem, pressed && styles.menuItemPressed]}
              >
                <Text style={styles.menuItemText}>Logout</Text>
              </Pressable>
            </ScrollView>
          </SafeAreaView>
          <Pressable accessibilityLabel="Close menu area" style={styles.menuOutside} onPress={() => setIsMenuOpen(false)} />
        </View>
        {isLogoutOpen ? (
          <DialogLayer
            title="Logout"
            message={
              payments.length > 0
                ? `${payments.length} payment(s) are not sent to the office yet. They stay on this phone and are sent after you log in again. Are you sure you want to log out?`
                : 'Are you sure you want to log out?'
            }
            onCancel={() => setIsLogoutOpen(false)}
            onConfirm={() => {
              setIsLogoutOpen(false);
              setIsMenuOpen(false);
              signOut();
            }}
            confirmLabel="Logout"
          />
        ) : null}
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  page: { flex: 1 },
  header: { flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 50, paddingHorizontal: 6, paddingVertical: 4 },
  headerBar: { margin: 4, borderWidth: 1.5, borderColor: colors.greenLine, borderRadius: 7 },
  title: { flex: 1, color: colors.white, fontSize: 21, fontWeight: '700' },
  titleYellow: { color: colors.yellow, fontSize: 20 },
  titleCentered: { color: colors.icon, fontSize: 24, textAlign: 'center' },
  menuButton: {
    padding: 3,
    borderWidth: 2,
    borderColor: '#3B6B3B',
    borderRightColor: '#0B3B0B',
    borderBottomColor: '#0B3B0B',
    backgroundColor: '#00660A',
  },
  content: { flexGrow: 1, width: '100%', maxWidth: 560, alignSelf: 'center', paddingHorizontal: 6, paddingBottom: 12 },
  problem: {
    alignItems: 'center',
    gap: 10,
    marginVertical: 8,
    padding: 14,
    borderWidth: 1.5,
    borderColor: colors.line,
    borderRadius: 7,
    backgroundColor: colors.white,
  },
  problemText: { color: colors.danger, fontSize: 15, textAlign: 'center' },
  loading: { marginTop: 60 },
  menuShade: { flex: 1, flexDirection: 'row' },
  menu: { width: '69%', maxWidth: 340, borderWidth: 1.5, borderColor: colors.white, backgroundColor: colors.green },
  menuOutside: { flex: 1 },
  menuHeader: { flexDirection: 'row', alignItems: 'center', padding: 12 },
  menuItems: { gap: 7, padding: 6, paddingTop: 14 },
  menuItem: {
    alignItems: 'center',
    justifyContent: 'center',
    minHeight: 52,
    borderWidth: 1,
    borderColor: '#8A8A00',
    borderRadius: 7,
    backgroundColor: colors.yellow,
  },
  menuItemPressed: { backgroundColor: '#E6E600' },
  menuItemText: { color: colors.greenDark, fontSize: 17, fontWeight: '700' },
});
