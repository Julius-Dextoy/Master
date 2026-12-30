import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import type { LoanList, OwnLoan, Payment, PaymentPage } from '@/api';
import { type DayMark, PaymentCalendar } from '@/components/calendar';
import { Field, GreenButton, Select } from '@/components/controls';
import { Details } from '@/components/details';
import { Dialog } from '@/components/dialog';
import { Screen } from '@/components/screen';
import { Card, Table } from '@/components/table';
import { amountError, money, shortDate } from '@/format';
import { useSession } from '@/session';
import { colors } from '@/theme';
import { useApi } from '@/use-api';

const RECENT_PAYMENTS = 5;
const statusLabel = (payment: Payment) => (payment.status === 'Posted' ? 'Success' : payment.status);

/** Marks each due date for the calendar. Today always keeps its own colour. */
function marksOf(loan: OwnLoan, today: string): Record<string, DayMark> {
  const marks: Record<string, DayMark> = {};

  loan.schedules.forEach(({ date, isPaid }) => {
    marks[date] = isPaid ? 'paid' : date < today ? 'missed' : 'upcoming';
  });

  return { ...marks, [today]: 'today' };
}

function AddPayment({ loan, onClose }: { loan: OwnLoan; onClose: () => void }) {
  const { notify } = useSession();
  const [method, setMethod] = useState<string | null>(null);
  const [amount, setAmount] = useState(loan.weeklyFee);
  const [error, setError] = useState('');

  const proceed = () => {
    const problem = method ? amountError(amount) : 'Select a payment method.';

    if (problem) {
      setError(problem);
    } else {
      onClose();
      notify('Online payment is not available yet, so nothing was charged. Please pay your collector or at the office.');
    }
  };

  return (
    <Dialog title="Add Payment" visible error={error} onCancel={onClose} onConfirm={proceed}>
      <Select
        label="Method"
        value={method}
        placeholder="Select Payment Method"
        options={['GCash', 'Maya']}
        onChange={setMethod}
      />
      <Field label="Your Daily Fee ( Read Only )" value={money(loan.weeklyFee)} editable={false} />
      <Field label="Amount Paid" value={amount} onChangeText={setAmount} keyboardType="decimal-pad" />
    </Dialog>
  );
}

export default function BorrowerLoan() {
  const { pay } = useLocalSearchParams<{ pay?: string }>();
  const source = useApi<LoanList<OwnLoan>>('/borrower/loans');
  const history = useApi<PaymentPage>('/transactions?page=1');
  const [chosenLoan, setChosenLoan] = useState<string | null>(null);
  const [selected, setSelected] = useState<Payment | null>(null);
  const loans = source.data?.data ?? [];
  const loan = loans.find((item) => item.number === chosenLoan) ?? loans[0];

  const screen = {
    isReady: source.isReady && history.isReady,
    error: source.error ?? history.error,
    savedAt: source.savedAt ?? history.savedAt,
    reload: async () => {
      await Promise.all([source.reload(), history.reload()]);
    },
  };

  if (!source.data || !history.data || !loan) {
    return (
      <Screen title="Manage Loan" source={screen}>
        <Card>
          <Text style={styles.label}>You have no loan yet.</Text>
        </Card>
      </Screen>
    );
  }

  const { today } = source.data;
  const [year, month] = today.split('-').map(Number);
  const payments = history.data.data.filter((payment) => payment.loanId === loan.id).slice(0, RECENT_PAYMENTS);

  return (
    <Screen title="Manage Loan" source={screen}>
      {loans.length > 1 ? (
        <Card>
          <Select
            compact
            label="Loan Account"
            value={loan.number}
            options={loans.map((item) => item.number)}
            onChange={setChosenLoan}
          />
        </Card>
      ) : null}
      <Card>
        <View style={styles.balance}>
          <View>
            <Text style={styles.label}>Remaining Balance</Text>
            <Text style={styles.amount}>{money(loan.balance)}</Text>
          </View>
          <View style={styles.side}>
            <Text style={styles.status}>
              Status: <Text style={styles.bold}>{loan.status}</Text>
            </Text>
            <Pressable
              accessibilityRole="button"
              hitSlop={6}
              onPress={() => router.navigate('/borrower/transactions')}
              style={styles.history}
            >
              <Text style={styles.historyText}>Payment History</Text>
            </Pressable>
          </View>
        </View>
        <Text style={styles.terms}>
          {loan.number}: {money(loan.amount)} at {Number(loan.interestRate)}% interest, {loan.termWeeks} weeks of{' '}
          {money(loan.weeklyFee)}
        </Text>
      </Card>
      <View style={styles.recent}>
        <Text style={styles.recentText}>Recent Payment</Text>
        <GreenButton label="+ Pay" onPress={() => router.setParams({ pay: '1' })} />
      </View>
      <Table
        rows={payments}
        columns={[
          { title: 'Date', render: (payment) => shortDate(payment.date) },
          {
            title: 'Status',
            render: (payment) => (
              <Text style={payment.status === 'Posted' ? styles.success : styles.pending}>{statusLabel(payment)}</Text>
            ),
          },
          {
            title: 'Action',
            render: (payment) => <GreenButton small label="View" onPress={() => setSelected(payment)} />,
          },
        ]}
      />
      <PaymentCalendar key={loan.id} year={year} month={month - 1} marks={marksOf(loan, today)} />
      {pay ? <AddPayment loan={loan} onClose={() => router.setParams({ pay: undefined })} /> : null}
      <Dialog title="Payment Details" visible={selected !== null} onCancel={() => setSelected(null)} cancelLabel="Close">
        {selected ? (
          <Details
            items={{
              'Reference No.': selected.id,
              Date: shortDate(selected.date),
              Amount: money(selected.amount),
              Method: selected.method,
              Status: statusLabel(selected),
            }}
          />
        ) : null}
      </Dialog>
    </Screen>
  );
}

const styles = StyleSheet.create({
  balance: { flexDirection: 'row', justifyContent: 'space-between' },
  label: { color: colors.greenDark, fontSize: 16, fontWeight: '700' },
  amount: { color: colors.red, fontSize: 25 },
  terms: { marginTop: 8, color: colors.greenDark, fontSize: 13 },
  side: { alignItems: 'flex-end', gap: 6 },
  status: { color: colors.greenDark, fontSize: 16 },
  bold: { fontWeight: '700' },
  history: {
    minHeight: 34,
    justifyContent: 'center',
    paddingHorizontal: 8,
    borderWidth: 1.5,
    borderColor: colors.greenDark,
    borderRadius: 4,
  },
  historyText: { color: colors.greenDark, fontSize: 13, fontWeight: '700' },
  recent: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginTop: 5,
    paddingLeft: 12,
    borderWidth: 1.5,
    borderColor: '#82B366',
    borderRadius: 5,
    backgroundColor: colors.tableHead,
  },
  recentText: { color: colors.greenDark, fontSize: 19, fontWeight: '700' },
  pending: { color: '#FF8A3C', fontSize: 16 },
  success: { color: '#14A014', fontSize: 16 },
});
