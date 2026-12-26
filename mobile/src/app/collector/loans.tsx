import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { ApiError, type AssignedLoan, errorMessage, type LoanList, newSubmissionKey } from '@/api';
import { Field, RedLink } from '@/components/controls';
import { Dialog } from '@/components/dialog';
import { FilterButton } from '@/components/filter-button';
import { Screen } from '@/components/screen';
import { Card, SectionBar, Table } from '@/components/table';
import { amountError, money, shortDate } from '@/format';
import { useSession } from '@/session';
import { colors } from '@/theme';
import { useApi } from '@/use-api';

type ReviewProps = { loan: AssignedLoan; onClose: () => void; onSaved: () => Promise<void> };

function PaymentReview({ loan, onClose, onSaved }: ReviewProps) {
  const { notify, request } = useSession();
  const [amount, setAmount] = useState(String(Math.min(Number(loan.weeklyFee), Number(loan.balance)).toFixed(2)));
  const [submissionKey] = useState(newSubmissionKey);
  const [error, setError] = useState('');
  const [isBusy, setIsBusy] = useState(false);
  /** After a lost connection the payment may already be saved, so only the same amount can be sent again. */
  const [isUnconfirmed, setIsUnconfirmed] = useState(false);

  const proceed = async () => {
    const problem = amountError(amount);

    if (problem) {
      setError(problem);
      return;
    }

    setIsBusy(true);

    try {
      const saved = await request<{ reference: string; balance: string }>('/collector/payments', {
        method: 'POST',
        body: { loan_id: loan.id, amount: amount.trim(), submission_key: submissionKey },
      });
      await onSaved();
      onClose();
      notify(
        `${money(amount)} was recorded for ${loan.borrower}.\nReference No.: ${saved.reference}\nRemaining balance: ${money(saved.balance)}`,
      );
    } catch (failure) {
      const isLost = failure instanceof ApiError && (failure.status === 0 || failure.status >= 500);
      setIsUnconfirmed(isLost || isUnconfirmed);
      setError(
        isLost
          ? 'The server did not confirm this payment. Tap Proceed to send it again; it will not be recorded twice.'
          : errorMessage(failure),
      );
      setIsBusy(false);
    }
  };

  return (
    <Dialog title="Payment Review" visible error={error} isBusy={isBusy} onCancel={onClose} onConfirm={proceed}>
      <Field label="Method" value="CASH" editable={false} />
      <Field label="Your Daily Fee ( Read Only )" value={money(loan.weeklyFee)} editable={false} />
      <Field label="Remaining Balance" value={money(loan.balance)} editable={false} />
      <Field
        label="Amount Paid"
        value={amount}
        onChangeText={setAmount}
        editable={!isBusy && !isUnconfirmed}
        keyboardType="decimal-pad"
      />
    </Dialog>
  );
}

export default function CollectorLoans() {
  const { review } = useLocalSearchParams<{ review?: string }>();
  const [status, setStatus] = useState('All');
  const source = useApi<LoanList<AssignedLoan>>('/collector/loans');
  const loans = source.data?.data ?? [];
  const selected = loans.find((loan) => String(loan.id) === review);
  const rows = loans.filter((loan) => status === 'All' || loan.isPaidThisWeek === (status === 'Paid'));
  const quota = loans.reduce((total, loan) => total + Number(loan.weeklyFee), 0);

  return (
    <Screen title="Manage Loan" source={source}>
      <Card>
        <View style={styles.quota}>
          <View>
            <Text style={styles.label}>Target Quota</Text>
            <Text style={styles.amount}>{money(quota)}</Text>
          </View>
          <View style={styles.today}>
            <Text style={styles.label}>Today</Text>
            <Text style={styles.date}>{source.data ? shortDate(source.data.today) : ''}</Text>
          </View>
        </View>
      </Card>
      <SectionBar title="Payment">
        <FilterButton options={['All', 'Paid', 'Unpaid']} value={status} onChange={setStatus} />
      </SectionBar>
      <Table
        rows={rows}
        columns={[
          { title: 'Fullname', flex: 1.3, render: (loan) => loan.borrower },
          { title: 'Weekly Fee', render: (loan) => money(loan.weeklyFee) },
          {
            title: 'Action',
            flex: 0.8,
            render: (loan) => (
              <RedLink label="Review" name={loan.borrower} onPress={() => router.setParams({ review: String(loan.id) })} />
            ),
          },
        ]}
      />
      {selected ? (
        <PaymentReview
          key={selected.id}
          loan={selected}
          onClose={() => router.setParams({ review: undefined })}
          onSaved={source.reload}
        />
      ) : null}
    </Screen>
  );
}

const styles = StyleSheet.create({
  quota: { flexDirection: 'row', justifyContent: 'space-between' },
  today: { alignItems: 'center', gap: 10, paddingRight: 18 },
  label: { color: colors.greenDark, fontSize: 16, fontWeight: '700' },
  amount: { marginTop: 5, marginLeft: 5, color: colors.red, fontSize: 17, fontWeight: '700' },
  date: { color: colors.greenDark, fontSize: 17, fontWeight: '700' },
});
