import { Pressable, StyleSheet, Text, View } from 'react-native';

import { type AppNotification, errorMessage } from '@/api';
import { Screen } from '@/components/screen';
import { useSession } from '@/session';
import { colors } from '@/theme';
import { useApi } from '@/use-api';

const looks: Record<string, { color: string; title: string }> = {
  Overdue: { color: colors.danger, title: 'Payment is overdue' },
  'Due Soon': { color: colors.orange, title: 'Payment due soon' },
  Paid: { color: colors.greenButton, title: 'Payment received' },
};

export default function BorrowerNotifications() {
  const { notify, request } = useSession();
  const list = useApi<{ data: AppNotification[] }>('/notifications');
  const items = list.data?.data ?? [];
  const unread = items.filter((item) => item.isUnread).length;

  const markRead = async (item: AppNotification) => {
    try {
      await request(`/notifications/${item.id}/read`, { method: 'PUT' });
      await list.reload();
    } catch (error) {
      notify(errorMessage(error));
    }
  };

  return (
    <Screen title={unread > 0 ? `Notifications (${unread})` : 'Notifications'} background="#008000" source={list}>
      {items.map((item) => (
        <View key={item.id} style={styles.card}>
          <View style={styles.top}>
            <Text style={[styles.tag, { backgroundColor: looks[item.type]?.color ?? colors.muted }]}>
              {item.type.toUpperCase()}
            </Text>
            <Text style={styles.time}>{item.time}</Text>
          </View>
          <Text style={styles.title}>{looks[item.type]?.title ?? item.type}</Text>
          <Text style={styles.message}>{item.message}</Text>
          {item.isUnread ? (
            <Pressable accessibilityRole="button" hitSlop={10} onPress={() => markRead(item)} style={styles.read}>
              <Text style={styles.readText}>Mark as read</Text>
            </Pressable>
          ) : null}
        </View>
      ))}
      {items.length === 0 ? <Text style={styles.empty}>No notifications yet.</Text> : null}
    </Screen>
  );
}

const styles = StyleSheet.create({
  card: {
    marginBottom: 9,
    padding: 11,
    borderWidth: 1,
    borderColor: colors.line,
    borderRadius: 9,
    backgroundColor: colors.white,
  },
  top: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  tag: {
    overflow: 'hidden',
    paddingHorizontal: 10,
    paddingVertical: 2,
    borderRadius: 10,
    color: colors.white,
    fontSize: 12,
    fontWeight: '700',
  },
  time: { color: colors.muted, fontSize: 13 },
  title: { marginTop: 6, color: colors.greenDark, fontSize: 15, fontWeight: '700' },
  message: { marginTop: 3, color: colors.text, fontSize: 14, lineHeight: 18 },
  read: { alignSelf: 'flex-end', marginTop: 6 },
  readText: { color: colors.greenDark, fontSize: 13, fontWeight: '700', textDecorationLine: 'underline' },
  empty: { marginTop: 24, color: colors.white, fontSize: 16, textAlign: 'center' },
});
