import { router } from 'expo-router';
import { useState } from 'react';

import { type BorrowerHome as Home, errorMessage } from '@/api';
import { Field, GreenButton } from '@/components/controls';
import { Dialog } from '@/components/dialog';
import { SummaryCard, SummaryCards, WelcomeCard } from '@/components/home-parts';
import { CoinsIcon, CollectedIcon, Icon } from '@/components/icon';
import { Screen } from '@/components/screen';
import { SectionBar, Table } from '@/components/table';
import { amountError, money, shortDate } from '@/format';
import { useSession } from '@/session';
import { useApi } from '@/use-api';

const DEFAULT_TERM_WEEKS = 10;

function ReloanDialog({ home, onClose, onSent }: { home: Home; onClose: () => void; onSent: () => Promise<void> }) {
  const { notify, request } = useSession();
  const [amount, setAmount] = useState('');
  const [weeks, setWeeks] = useState(String(home.termWeeks ?? DEFAULT_TERM_WEEKS));
  const [error, setError] = useState('');
  const [isBusy, setIsBusy] = useState(false);

  const send = async () => {
    const problem = amountError(amount) ?? (/^\d+$/.test(weeks.trim()) ? null : 'Enter the number of weeks.');

    if (problem) {
      setError(problem);
      return;
    }

    setIsBusy(true);

    try {
      await request('/loan-requests', { method: 'POST', body: { amount: amount.trim(), term_weeks: Number(weeks) } });
      await onSent();
      onClose();
      notify('Your request was sent. Admin/Staff will review it.');
    } catch (failure) {
      setError(errorMessage(failure));
      setIsBusy(false);
    }
  };

  return (
    <Dialog
      title="Request Reloan"
      visible
      error={error}
      isBusy={isBusy}
      onCancel={onClose}
      onConfirm={send}
      confirmLabel="Request"
    >
      <Field label="Loan Amount" value={amount} onChangeText={setAmount} keyboardType="decimal-pad" />
      <Field label="Weeks to Pay" value={weeks} onChangeText={setWeeks} keyboardType="number-pad" />
    </Dialog>
  );
}

export default function BorrowerHome() {
  const { notify } = useSession();
  const home = useApi<Home>('/home');
  const [isRequestOpen, setIsRequestOpen] = useState(false);

  if (!home.data) {
    return <Screen title="LIAN KEONA" source={home} />;
  }

  const { nextPayment, lastRequest, unreadNotifications } = home.data;
  const pay = () => router.navigate({ pathname: '/borrower/loan', params: { pay: '1' } });

  const openRequest = () => {
    if (lastRequest?.status === 'Pending') {
      notify(`Your request for ${money(lastRequest.amount)} is waiting for review by Admin/Staff.`);
    } else {
      setIsRequestOpen(true);
    }
  };

  return (
    <Screen title="LIAN KEONA" source={home}>
      <WelcomeCard
        name={home.data.name}
        status={home.data.status}
        note={
          nextPayment ? `Next payment: ${money(nextPayment.amount)} on ${shortDate(nextPayment.date)}` : undefined
        }
        link={
          unreadNotifications > 0
            ? {
                label: `${unreadNotifications} unread notification${unreadNotifications === 1 ? '' : 's'}`,
                onPress: () => router.navigate('/borrower/notifications'),
              }
            : undefined
        }
      />
      <SectionBar title="Recent Payment" />
      <Table
        rows={home.data.payments}
        columns={[
          { title: 'Date', render: (item) => shortDate(item.date) },
          { title: 'Amount', render: (item) => money(item.amount) },
          { title: 'Transact By', flex: 1.2, render: (item) => item.by },
        ]}
      />
      <SummaryCards>
        <SummaryCard title="Remaining Balance" icon={<CoinsIcon />} value={money(home.data.balance)} />
        <SummaryCard title="Total Paid" icon={<CollectedIcon />} value={money(home.data.paid)} />
        <SummaryCard
          title="Make Payment"
          icon={<Icon name="wallet" size={32} color="#222222" />}
          action={<GreenButton small label="+ Pay" onPress={pay} />}
        />
        <SummaryCard
          title="Request Reloan"
          icon={<Icon name="request" size={32} color="#222222" />}
          action={<GreenButton small label="Request" onPress={openRequest} />}
        />
      </SummaryCards>
      {isRequestOpen ? (
        <ReloanDialog home={home.data} onClose={() => setIsRequestOpen(false)} onSent={home.reload} />
      ) : null}
    </Screen>
  );
}
