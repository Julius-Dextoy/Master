import { StyleSheet, Text, View } from 'react-native';

import { colors } from '@/theme';

export function Details({ items }: { items: Record<string, string> }) {
  return (
    <View style={styles.list}>
      {Object.entries(items).map(([label, value]) => (
        <View key={label} style={styles.item}>
          <Text style={styles.label}>{label}</Text>
          <Text style={styles.value}>{value}</Text>
        </View>
      ))}
    </View>
  );
}

const styles = StyleSheet.create({
  list: { gap: 10 },
  item: { flexDirection: 'row', justifyContent: 'space-between', gap: 12 },
  label: { color: colors.greenDark, fontSize: 15, fontWeight: '700' },
  value: { flexShrink: 1, color: colors.text, fontSize: 15, textAlign: 'right' },
});
