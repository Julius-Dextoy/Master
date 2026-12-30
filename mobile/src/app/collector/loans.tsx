import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { type AssignedLoan, errorMessage, isLost, type LoanList, newSubmissionKey } from '@/api';
import { Field, RedLink } from '@/components/controls';
import { Details } from '@/components/details';
import { Dialog } from '@/components/dialog';
import { FilterButton } from '@/components/filter-button';
import { Screen } from '@/components/screen';
import { Card, SectionBar, Table } from '@/components/table';
import { amountError, money, phoneDate, shortDate } from '@/format';
import type { PendingPayment } from '@/payment-queue';
import { usePendingPayments } from '@/pending-payments';
import { useSession } from '@/session';
import { colors } from '@/theme';
import { useApi } from '@/use-api';

type ReviewProps = { loan: AssignedLoan; onClose: () => void; onSaved: () => Promise<void> };

function PaymentReview({ loan, onClose, onSaved }: ReviewProps) {
  const { notify, request } = useSession();
  const { add } = usePendingPayments();
  const [amount, setAmount] = useState(String(Math.min(Number(loan.weeklyFee), Number(loan.balance)).toFixed(2)));
  const [submissionKey] = useState(newSubmissionKey);
  const [error, setError] = useState('');
  const [isBusy, setIsBusy] = useState(false);
  /** The server may already have the payment and the phone could not keep it, so only the same amount can be sent again. */
  const [isUnconfirmed, setIsUnconfirmed] = useState(false);

  const proceed = async () => {
    const problem =
      amountError(amount) ??
      (Number(amount) > Number(loan.balance) ? 'The payment is higher than the remaining balance.' : null);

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
      const isWaiting = isLost(failure);
      const payment = { id: submissionKey, loanId: loan.id, borrower: loan.borrower, amount: amount.trim(), date: phoneDate() };

      if (isWaiting && (await add({ ...payment, problem: null }))) {
        onClose();
        notify(
          `No connection. The payment of ${money(amount)} for ${loan.borrower} is saved on this phone and will be sent when the connection is back.`,
        );
        return;
      }

      setIsUnconfirmed(isWaiting || isUnconfirmed);
      setError(
        isWaiting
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

/** Payments recorded without a connection. Shown only while there are any. */
function WaitingPayments() {
  const { payments, remove, retry } = usePendingPayments();
  const [selectedId, setSelectedId] = useState<string | null>(null);
  const [isRemoving, setIsRemoving] = useState(false);
  const selected = payments.find(({ id }) => id === selectedId);

  const close = () => {
    setSelectedId(null);
    setIsRemoving(false);
  };

  const confirm = (payment: PendingPayment) => {
    close();
    (isRemoving ? remove : retry)(payment.id);
  };

  if (payments.length === 0) {
    return null;
  }

  return (
    <>
      <SectionBar title="Not Yet Sent" />
      <Table
        rows={[...payments]}
        columns={[
          { title: 'Fullname', flex: 1.3, render: (payment) => payment.borrower },
          { title: 'Amount', render: (payment) => money(payment.amount) },
          {
            title: 'Status',
            flex: 0.8,
            render: (payment) =>
              payment.problem ? (
                <RedLink label="Refused" name={payment.borrower} onPress={() => setSelectedId(payment.id)} />
              ) : (
                'Waiting'
              ),
          },
        ]}
      />
      {selected?.problem ? (
        <Dialog
          title={isRemoving ? 'Remove Payment' : 'Refused Payment'}
          visible
          error={
            isRemoving
              ? 'This payment is not recorded in the office. Remove it only after Admin/Staff has settled it.'
              : selected.problem
          }
          onCancel={close}
          cancelLabel="Close"
          onConfirm={() => confirm(selected)}
          confirmLabel={isRemoving ? 'Remove' : 'Send Again'}
        >
          <Details
            items={{ Borrower: selected.borrower, Date: shortDate(selected.date), Amount: money(selected.amount) }}
          />
          {isRemoving ? null : (
            <RedLink label="Remove from this phone" name={selected.borrower} onPress={() => setIsRemoving(true)} />
          )}
        </Dialog>
      ) : null}
    </>
  );
}

export default function CollectorLoans() {
  const { review } = useLocalSearchParams<{ review?: string }>();
  const [status, setStatus] = useState('All');
  const source = useApi<LoanList<AssignedLoan>>('/collector/loans');
  const { payments } = usePendingPayments();
  /** A payment that still waits on the phone is already taken off the balance, so it is not collected twice. */
  const waitingFor = (loanId: number) =>
    payments.reduce((total, payment) => total + (payment.loanId === loanId && !payment.problem ? Number(payment.amount) : 0), 0);
  const loans = (source.data?.data ?? []).map((loan) => ({
    ...loan,
    balance: Math.max(Number(loan.balance) - waitingFor(loan.id), 0).toFixed(2),
  }));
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
      <WaitingPayments />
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
