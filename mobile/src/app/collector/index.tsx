import { router } from 'expo-router';
import { useState } from 'react';
import { Text } from 'react-native';

import type { AssignedLoan, CollectorHome as Home, LoanList } from '@/api';
import { RedLink } from '@/components/controls';
import { Details } from '@/components/details';
import { Dialog } from '@/components/dialog';
import { SummaryCard, SummaryCards, WelcomeCard } from '@/components/home-parts';
import { CoinsIcon, CollectedIcon } from '@/components/icon';
import { Screen } from '@/components/screen';
import { SectionBar, Table } from '@/components/table';
import { money } from '@/format';
import { useApi } from '@/use-api';

export default function CollectorHome() {
  const home = useApi<Home>('/home');
  const loans = useApi<LoanList<AssignedLoan>>('/collector/loans');
  const [isReloanOpen, setIsReloanOpen] = useState(false);

  const source = {
    isReady: home.isReady && loans.isReady,
    error: home.error ?? loans.error,
    savedAt: home.savedAt ?? loans.savedAt,
    reload: async () => {
      await Promise.all([home.reload(), loans.reload()]);
    },
  };

  if (!home.data || !loans.data) {
    return <Screen title="LIAN KEONA" source={source} />;
  }

  const { loanRequests } = home.data;

  return (
    <Screen title="LIAN KEONA" source={source}>
      <WelcomeCard name={home.data.name} status={home.data.status} />
      <SectionBar title="Master List" />
      <Table
        rows={loans.data.data}
        columns={[
          { title: 'Fullname', flex: 1.3, render: (loan) => loan.borrower },
          { title: 'Weekly Fee', render: (loan) => money(loan.weeklyFee) },
          {
            title: 'Action',
            flex: 0.8,
            render: (loan) => (
              <RedLink
                label="Manage"
                name={loan.borrower}
                onPress={() => router.navigate({ pathname: '/collector/loans', params: { review: String(loan.id) } })}
              />
            ),
          },
        ]}
      />
      <SummaryCards>
        <SummaryCard title="Target Quota" icon={<CoinsIcon />} value={money(home.data.quota)} />
        <SummaryCard title="Total Collected" icon={<CollectedIcon />} value={money(home.data.collected)} />
        <SummaryCard
          title="GCash Payment"
          value={String(home.data.gcashPayments)}
          action={
            <RedLink label="Check" name="GCash payments" onPress={() => router.navigate('/collector/transactions')} />
          }
        />
        <SummaryCard
          title="Request Reloan"
          value={String(loanRequests.length)}
          action={<RedLink label="Check" name="reloan requests" onPress={() => setIsReloanOpen(true)} />}
        />
      </SummaryCards>
      <Dialog title="Request Reloan" visible={isReloanOpen} onCancel={() => setIsReloanOpen(false)} cancelLabel="Close">
        {loanRequests.length > 0 ? (
          <Details
            items={Object.fromEntries(loanRequests.map((item) => [`${item.borrower} (${item.id})`, money(item.amount)]))}
          />
        ) : (
          <Text>No requests are waiting for review.</Text>
        )}
      </Dialog>
    </Screen>
  );
}
