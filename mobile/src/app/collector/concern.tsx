import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import { type AssignedLoan, errorMessage, type LoanList } from '@/api';
import { Field, Select } from '@/components/controls';
import { Screen } from '@/components/screen';
import { Card } from '@/components/table';
import { useSession } from '@/session';
import { colors } from '@/theme';
import { useApi } from '@/use-api';

const concernTypes = ['Unable to Pay', 'Missed Due Date'];

export default function ReportConcern() {
  const { notify, request } = useSession();
  const source = useApi<LoanList<AssignedLoan>>('/collector/loans');
  const loans = source.data?.data ?? [];
  const [chosenLoan, setChosenLoan] = useState<string | null>(null);
  const [concernType, setConcernType] = useState(concernTypes[0]);
  const [remarks, setRemarks] = useState('');
  const [isBusy, setIsBusy] = useState(false);
  const loan = loans.find((item) => item.number === chosenLoan);
  const borrowerLoans = loans.filter((item) => item.borrower === loan?.borrower);

  const submit = async () => {
    if (!loan) {
      notify('Select a borrower.');
      return;
    }

    if (!remarks.trim()) {
      notify('Enter your remarks.');
      return;
    }

    setIsBusy(true);

    try {
      const report = await request<{ id: string }>('/concerns', {
        method: 'POST',
        body: { loan_id: loan.id, concern_type: concernType, remarks: remarks.trim() },
      });
      setRemarks('');
      setChosenLoan(null);
      notify(`Report ${report.id} was sent to the owner/Admin.`);
    } catch (error) {
      notify(errorMessage(error));
    } finally {
      setIsBusy(false);
    }
  };

  return (
    <Screen title="Report Concern" background="#008000" source={source}>
      <Card>
        <Select
          compact
          label="Borrower *"
          value={loan?.borrower ?? null}
          placeholder={loans.length > 0 ? 'Select Borrower' : 'No assigned borrowers'}
          options={[...new Set(loans.map((item) => item.borrower))]}
          onChange={(name) => setChosenLoan(loans.find((item) => item.borrower === name)?.number ?? null)}
        />
        <Select
          compact
          label="Loan Account *"
          value={loan?.number ?? null}
          options={borrowerLoans.map((item) => item.number)}
          onChange={setChosenLoan}
        />
        <Text style={styles.label}>Concern Type *</Text>
        <View style={styles.types} accessibilityRole="radiogroup">
          {concernTypes.map((type) => (
            <Pressable
              key={type}
              accessibilityRole="radio"
              aria-checked={type === concernType}
              hitSlop={10}
              onPress={() => setConcernType(type)}
              style={styles.type}
            >
              <View style={[styles.radio, type === concernType && styles.radioOn]} />
              <Text style={styles.typeText}>{type}</Text>
            </Pressable>
          ))}
        </View>
        <Field compact label="Remarks *" value={remarks} onChangeText={setRemarks} multiline maxLength={250} />
        <Pressable
          accessibilityRole="button"
          onPress={submit}
          disabled={isBusy}
          style={({ pressed }) => [styles.submit, pressed && styles.pressed]}
        >
          <Text style={styles.submitText}>{isBusy ? 'Please wait…' : 'Submit Report'}</Text>
        </Pressable>
        <Text style={styles.note}>The owner/Admin will be notified.</Text>
      </Card>
    </Screen>
  );
}

const styles = StyleSheet.create({
  label: { marginBottom: 6, color: colors.greenDark, fontSize: 14, fontWeight: '700' },
  types: { flexDirection: 'row', flexWrap: 'wrap', gap: 16, marginBottom: 14 },
  type: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  typeText: { color: colors.text, fontSize: 15 },
  radio: { width: 12, height: 12, borderWidth: 1.5, borderColor: colors.text, borderRadius: 6 },
  radioOn: { backgroundColor: colors.text },
  submit: {
    minHeight: 44,
    alignItems: 'center',
    justifyContent: 'center',
    borderRadius: 6,
    backgroundColor: colors.greenButton,
  },
  pressed: { opacity: 0.8 },
  submitText: { color: colors.white, fontSize: 16, fontWeight: '700' },
  note: { marginTop: 8, color: colors.muted, fontSize: 13, textAlign: 'center' },
});
