import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import type { Payment, PaymentPage } from '@/api';
import { GreenButton } from '@/components/controls';
import { Details } from '@/components/details';
import { Dialog } from '@/components/dialog';
import { Screen } from '@/components/screen';
import { Table } from '@/components/table';
import { money, shortDate } from '@/format';
import { colors } from '@/theme';
import { useApi } from '@/use-api';

const filters = ['Today', 'This Week', 'This Month'] as const;
type Filter = (typeof filters)[number];

export function TransactionsScreen() {
  const [filter, setFilter] = useState<Filter | null>(null);
  const [isOpen, setIsOpen] = useState(false);
  const [selected, setSelected] = useState<Payment | null>(null);
  const [page, setPage] = useState(1);
  const list = useApi<PaymentPage>(`/transactions?page=${page}${filter ? `&date=${encodeURIComponent(filter)}` : ''}`);
  const pages = list.data?.meta;

  const filterButton = (
    <Pressable
      accessibilityRole="button"
      aria-expanded={isOpen}
      onPress={() => setIsOpen(!isOpen)}
      style={styles.filter}
    >
      <Text style={styles.filterText}>{filter ?? 'Filter By'}</Text>
    </Pressable>
  );

  return (
    <Screen title="Transactions" variant="bar" right={filterButton} source={list}>
      <Table
        rows={list.data?.data ?? []}
        columns={[
          { title: 'Date', render: (item) => shortDate(item.date) },
          { title: 'Amount', render: (item) => money(item.amount) },
          {
            title: 'Transact By',
            flex: 1.2,
            render: (item) => (
              <Pressable
                accessibilityRole="button"
                accessibilityLabel={`View payment ${item.id}`}
                hitSlop={12}
                onPress={() => setSelected(item)}
              >
                <Text style={styles.name}>{item.by}</Text>
              </Pressable>
            ),
          },
        ]}
      />
      {pages && pages.last_page > 1 ? (
        <View style={styles.pages}>
          <GreenButton small label="Previous" disabled={page <= 1} onPress={() => setPage(page - 1)} />
          <Text style={styles.pageText}>
            {pages.current_page} of {pages.last_page}
          </Text>
          <GreenButton small label="Next" disabled={page >= pages.last_page} onPress={() => setPage(page + 1)} />
        </View>
      ) : null}
      {isOpen ? (
        <View style={styles.options}>
          {filters.map((option) => (
            <Pressable
              key={option}
              accessibilityRole="button"
              aria-selected={option === filter}
              onPress={() => {
                setFilter(option === filter ? null : option);
                setPage(1);
                setIsOpen(false);
              }}
              style={[styles.option, option === filter && styles.optionSelected]}
            >
              <Text style={styles.name}>{option}</Text>
            </Pressable>
          ))}
        </View>
      ) : null}
      <Dialog title="Payment Details" visible={selected !== null} onCancel={() => setSelected(null)} cancelLabel="Close">
        {selected ? (
          <Details
            items={{
              'Reference No.': selected.id,
              Borrower: selected.borrower,
              'Loan No.': selected.loan,
              Date: shortDate(selected.date),
              Amount: money(selected.amount),
              Method: selected.method,
              'Transact By': selected.by,
            }}
          />
        ) : null}
      </Dialog>
    </Screen>
  );
}

const styles = StyleSheet.create({
  filter: {
    minWidth: 130,
    minHeight: 38,
    alignItems: 'center',
    justifyContent: 'center',
    borderWidth: 1.5,
    borderColor: colors.greenLine,
    borderRadius: 6,
  },
  filterText: { color: colors.yellow, fontSize: 17, fontWeight: '700' },
  pages: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 14, marginTop: 14 },
  pageText: { color: colors.white, fontSize: 15 },
  options: {
    position: 'absolute',
    top: 0,
    right: 12,
    minWidth: 116,
    borderWidth: 1,
    borderColor: colors.line,
    backgroundColor: colors.white,
  },
  option: { minHeight: 44, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 10 },
  optionSelected: { backgroundColor: colors.tableHead },
  name: { color: colors.text, fontSize: 15 },
});
