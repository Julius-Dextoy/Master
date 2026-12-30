import { useState } from 'react';
import { StyleSheet, Text } from 'react-native';

import { ApiError, errorMessage, newSubmissionKey, type Remittances } from '@/api';
import { Field, GreenButton } from '@/components/controls';
import { Dialog } from '@/components/dialog';
import { Screen } from '@/components/screen';
import { Card, SectionBar, Table } from '@/components/table';
import { amountError, money, shortDate } from '@/format';
import { useSession } from '@/session';
import { colors } from '@/theme';
import { useApi } from '@/use-api';

type FormProps = { unremitted: string; onClose: () => void; onSaved: () => Promise<void> };

function RemittanceForm({ unremitted, onClose, onSaved }: FormProps) {
  const { notify, request } = useSession();
  const [amount, setAmount] = useState(unremitted);
  const [remarks, setRemarks] = useState('');
  const [submissionKey] = useState(newSubmissionKey);
  const [error, setError] = useState('');
  const [isBusy, setIsBusy] = useState(false);
  /** After a lost connection the remittance may already be saved, so only the same one can be sent again. */
  const [isUnconfirmed, setIsUnconfirmed] = useState(false);

  const submit = async () => {
    const problem = amountError(amount);

    if (problem) {
      setError(problem);
      return;
    }

    setIsBusy(true);

    try {
      await request('/remittances', {
        method: 'POST',
        body: { amount: amount.trim(), remarks: remarks.trim() || null, submission_key: submissionKey },
      });
      await onSaved();
      onClose();
      notify(`Your remittance of ${money(amount)} was submitted. The office will verify it.`);
    } catch (failure) {
      const isLost = failure instanceof ApiError && (failure.status === 0 || failure.status >= 500);
      setIsUnconfirmed(isLost || isUnconfirmed);
      setError(
        isLost
          ? 'The server did not confirm this remittance. Tap Submit to send it again; it will not be recorded twice.'
          : errorMessage(failure),
      );
      setIsBusy(false);
    }
  };

  return (
    <Dialog
      title="Submit Remittance"
      visible
      error={error}
      isBusy={isBusy}
      onCancel={onClose}
      onConfirm={submit}
      confirmLabel="Submit"
    >
      <Field label="Unremitted Collections" value={money(unremitted)} editable={false} />
      <Field
        label="Amount to Remit"
        value={amount}
        onChangeText={setAmount}
        editable={!isBusy && !isUnconfirmed}
        keyboardType="decimal-pad"
      />
      <Field
        label="Remarks"
        value={remarks}
        onChangeText={setRemarks}
        editable={!isBusy && !isUnconfirmed}
        multiline
        maxLength={250}
      />
    </Dialog>
  );
}

export default function CollectorRemittances() {
  const source = useApi<Remittances>('/collector/remittances');
  const [isFormOpen, setIsFormOpen] = useState(false);
  const unremitted = source.data?.unremitted ?? '0';

  return (
    <Screen title="Remittance" source={source}>
      <Card>
        <Text style={styles.label}>Unremitted Collections</Text>
        <Text style={styles.amount}>{money(unremitted)}</Text>
        <GreenButton label="Submit Remittance" onPress={() => setIsFormOpen(true)} disabled={Number(unremitted) <= 0} />
      </Card>
      <SectionBar title="Submitted" />
      <Table
        rows={source.data?.data ?? []}
        columns={[
          { title: 'Date', render: (remittance) => shortDate(remittance.date) },
          { title: 'Amount', render: (remittance) => money(remittance.amount) },
          {
            title: 'Status',
            flex: 1.3,
            render: (remittance) =>
              remittance.status === 'Rejected' && remittance.remarks ? `Rejected: ${remittance.remarks}` : remittance.status,
          },
        ]}
      />
      {isFormOpen ? (
        <RemittanceForm unremitted={unremitted} onClose={() => setIsFormOpen(false)} onSaved={source.reload} />
      ) : null}
    </Screen>
  );
}

const styles = StyleSheet.create({
  label: { color: colors.greenDark, fontSize: 16, fontWeight: '700' },
  amount: { marginVertical: 8, marginLeft: 5, color: colors.red, fontSize: 20, fontWeight: '700' },
});
