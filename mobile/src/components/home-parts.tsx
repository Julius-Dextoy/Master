import type { ReactNode } from 'react';
import { Image, Pressable, StyleSheet, Text, View } from 'react-native';

import { Card } from '@/components/table';
import { colors } from '@/theme';

type WelcomeProps = {
  name: string;
  status: string;
  note?: string;
  link?: { label: string; onPress: () => void };
};

export function WelcomeCard({ name, status, note, link }: WelcomeProps) {
  return (
    <Card>
      <View style={styles.welcome}>
        <Image source={require('@/assets/lian-keona-logo.png')} style={styles.logo} accessibilityLabel="Lian Keona Lending and Finance" />
        <Text style={styles.welcomeText}>
          Welcome Back{'\n'}
          {name} !
        </Text>
      </View>
      <Text style={styles.status}>
        Status: <Text style={styles.bold}>{status}</Text>
      </Text>
      {note ? <Text style={styles.note}>{note}</Text> : null}
      {link ? (
        <Pressable accessibilityRole="button" hitSlop={8} onPress={link.onPress}>
          <Text style={[styles.note, styles.link]}>{link.label}</Text>
        </Pressable>
      ) : null}
    </Card>
  );
}

export function SummaryCards({ children }: { children: ReactNode }) {
  return <View style={styles.cards}>{children}</View>;
}

type SummaryCardProps = { title: string; icon?: ReactNode; value?: string; action?: ReactNode };

export function SummaryCard({ title, icon, value, action }: SummaryCardProps) {
  return (
    <View style={styles.summary}>
      <Text style={styles.summaryTitle}>{title}</Text>
      <View style={styles.summaryRow}>
        {icon}
        {value ? <Text style={[styles.value, !icon && styles.count]}>{value}</Text> : null}
        {action}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  welcome: { flexDirection: 'row', gap: 14 },
  logo: { width: 68, height: 68, marginTop: 4 },
  welcomeText: { flex: 1, color: colors.greenDark, fontSize: 25, fontWeight: '700', lineHeight: 34 },
  status: { marginTop: 10, marginRight: 10, color: colors.greenDark, fontSize: 17, textAlign: 'right' },
  note: { marginTop: 4, marginRight: 10, color: colors.greenDark, fontSize: 15, textAlign: 'right' },
  link: { color: colors.red, textDecorationLine: 'underline' },
  bold: { fontWeight: '700' },
  cards: { flexDirection: 'row', flexWrap: 'wrap', gap: 9, marginTop: 20 },
  summary: {
    flexBasis: '46%',
    flexGrow: 1,
    minHeight: 78,
    justifyContent: 'space-between',
    padding: 8,
    borderWidth: 1.5,
    borderColor: colors.line,
    borderRadius: 11,
    backgroundColor: colors.white,
  },
  summaryTitle: { color: colors.greenDark, fontSize: 17, fontWeight: '700' },
  summaryRow: { flexDirection: 'row', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: 4 },
  value: { color: colors.greenDark, fontSize: 20, fontWeight: '700' },
  count: { marginLeft: 24 },
});
