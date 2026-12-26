import type { ReactNode } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { colors } from '@/theme';

export function Card({ children }: { children: ReactNode }) {
  return <View style={styles.card}>{children}</View>;
}

/** Green bar with a yellow title, used above the mobile tables. */
export function SectionBar({ title, children }: { title: string; children?: ReactNode }) {
  return (
    <View style={styles.section}>
      <Text style={styles.sectionTitle}>{title}</Text>
      {children}
    </View>
  );
}

type Column<Row> = { title: string; flex?: number; render: (row: Row) => ReactNode };

export function Table<Row extends { id: string | number }>({ columns, rows }: { columns: Column<Row>[]; rows: Row[] }) {
  return (
    <View style={styles.table}>
      <View style={[styles.row, styles.head]}>
        {columns.map((column) => (
          <Text key={column.title} style={[styles.headText, { flex: column.flex ?? 1 }]}>
            {column.title}
          </Text>
        ))}
      </View>
      {rows.map((row) => (
        <View key={row.id} style={styles.row}>
          {columns.map((column) => {
            const cell = column.render(row);

            return (
              <View key={column.title} style={[styles.cellBox, { flex: column.flex ?? 1 }]}>
                {typeof cell === 'string' ? <Text style={styles.cell}>{cell}</Text> : cell}
              </View>
            );
          })}
        </View>
      ))}
      {rows.length === 0 ? (
        <View style={styles.row}>
          <Text style={styles.cell}>No matching records.</Text>
        </View>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  card: { padding: 10, borderWidth: 1.5, borderColor: colors.line, borderRadius: 13, backgroundColor: colors.white },
  section: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    minHeight: 48,
    marginTop: 6,
    paddingLeft: 10,
    borderWidth: 1.5,
    borderColor: colors.greenLine,
    borderRadius: 6,
  },
  sectionTitle: { color: colors.yellow, fontSize: 19, fontWeight: '700' },
  table: { gap: 5, marginTop: 5 },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    minHeight: 42,
    paddingHorizontal: 9,
    paddingVertical: 5,
    borderRadius: 5,
    backgroundColor: colors.white,
  },
  head: { borderWidth: 1.5, borderColor: '#82B366', backgroundColor: colors.tableHead },
  headText: { color: colors.greenDark, fontSize: 16 },
  cellBox: { alignItems: 'flex-start' },
  cell: { color: colors.text, fontSize: 15 },
});
