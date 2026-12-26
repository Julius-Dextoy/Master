import { useState } from 'react';

import type { AssignedLoan, LoanList } from '@/api';
import { RedLink } from '@/components/controls';
import { FilterButton } from '@/components/filter-button';
import { Screen } from '@/components/screen';
import { SectionBar, Table } from '@/components/table';
import { money } from '@/format';
import { useSession } from '@/session';
import { useApi } from '@/use-api';

export default function CollectorBorrowers() {
  const { notify } = useSession();
  const loans = useApi<LoanList<AssignedLoan>>('/collector/loans');
  const [status, setStatus] = useState('All');
  const rows = (loans.data?.data ?? []).filter((loan) => status === 'All' || loan.isPaidThisWeek === (status === 'Paid'));

  return (
    <Screen title="Manage Borrower" source={loans}>
      <SectionBar title="Borrower List">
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
              <RedLink
                label="Remove"
                name={loan.borrower}
                onPress={() =>
                  notify(`${loan.borrower} has an open loan. Ask Admin/Staff to assign it to another collector.`)
                }
              />
            ),
          },
        ]}
      />
    </Screen>
  );
}
