<?php

namespace App\Services;

/**
 * Sample records copied from the SRS prototypes (Figures 30 to 70). Each method is
 * replaced by a database query when the matching module's backend is built.
 */
class SampleData
{
    /**
     * @return list<array<string, string>>
     */
    public function reportTypes(): array
    {
        return $this->rows(['name', 'description'], [
            ['Loan Portfolio Summary', 'Active loans, balances, status'],
            ['Collection Report', 'Payments collected by period'],
            ['Overdue & Aging Report', '1-7, 8-30, 31+ days late'],
            ['Borrower Status Report', 'Active, paid, overdue, archived'],
            ['Payment History Report', 'All payments per borrower/loan'],
            ['Daily Cash Report', 'Counter payments per day'],
            ['Collector Performance', 'Collections and concern reports'],
            ['Archive Activity Log', 'Archived and restored records'],
        ]);
    }

    /**
     * @return list<array<string, string>>
     */
    public function generatedReports(): array
    {
        return $this->rows(['name', 'period', 'by', 'date', 'format'], [
            ['Loan Portfolio Summary', '10/01 – 10/31/2026', 'Admin/Owner', '11/03/2026', 'PDF'],
            ['Overdue & Aging Report', 'As of 11/03/2026', 'Staff 01', '11/03/2026', 'Excel'],
            ['Collection Report', '10/01 – 10/31/2026', 'Admin/Owner', '11/01/2026', 'PDF'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function reportSummary(): array
    {
        return [
            'Total Active Borrowers' => '128', 'Total Active Loans' => '142', 'Remaining Balances' => '1,245,600.00',
            'Outstanding Payments' => '86,400.00', 'Total Collected' => '206,500.00', 'Pending Remittance' => '9,000.00',
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    public function roles(): array
    {
        return $this->rows(['id', 'name', 'features', 'description'], [
            ['1001', 'Admin', 'Dashboard, Manage Record, Manage Loan', 'for specific purpose'],
            ['1002', 'Collector', 'Home, Manage Borrowers, Manage Loans', 'for specific purpose'],
            ['1003', 'Borrower', 'Home, My Loans, Payment History, Settings', 'for specific purpose'],
        ]);
    }

    /**
     * @return list<array<string, string>>
     */
    public function smsMatches(): array
    {
        return $this->rows(['date', 'time', 'borrower', 'loan', 'paid', 'collected', 'status'], [
            ['Apr 26, 2025', '10:24 AM', 'Jennifer Amorin', 'LN-2025-0012', '₱2,500.00', '₱2,500.00', 'Matched'],
            ['Apr 26, 2025', '09:58 AM', 'Gilbert Jandayan', 'LN-2025-0045', '₱1,800.00', '₱1,800.00', 'Matched'],
            ['Apr 26, 2025', '04:32 PM', 'Miguel Soto', 'LN-2025-0039', '₱3,000.00', '₱2,100.00', 'Mismatch'],
            ['Apr 26, 2025', '11:02 AM', 'Alfred Dolgan', 'LN-2025-0061', '₱1,600.00', '₱1,600.00', 'Matched'],
            ['Apr 26, 2025', '11:24 AM', 'Jasmin Pacubaba', 'LN-2025-0078', '₱2,800.00', '₱2,800.00', 'Matched'],
            ['Apr 26, 2025', '09:42 AM', 'Rizal Santos', 'LN-2025-0022', '₱1,500.00', '—', 'Pending'],
            ['Apr 25, 2025', '03:11 PM', 'Maria Lopez', 'LN-2025-0016', '₱1,800.00', '₱1,800.00', 'Matched'],
            ['Apr 25, 2025', '01:15 PM', 'Carla Dela Cruz', 'LN-2025-0047', '₱2,000.00', '₱2,000.00', 'Matched'],
        ]);
    }

    /**
     * @return list<array<string, string>>
     */
    public function dueSoon(): array
    {
        return $this->rows(['borrower', 'loan', 'amount', 'date', 'days', 'collector', 'notification'], [
            ['Maria Pentor', 'LN-0014', '500.00', '11/06/2026', 'In 3 days', 'Collector 02', 'Pending'],
            ['Aida Flores', 'LN-0019', '500.00', '11/05/2026', 'In 2 days', 'Collector 01', 'SMS Sent'],
            ['Jonald Cajes', 'LN-0008', '750.00', '11/05/2026', 'In 2 days', 'Collector 01', 'SMS Sent'],
            ['Dande Materde', 'LN-0011', '500.00', '11/04/2026', 'Tomorrow', 'Collector 03', 'SMS Sent'],
        ]);
    }

    /**
     * @return list<array<string, string>>
     */
    public function overdue(): array
    {
        return $this->rows(['borrower', 'loan', 'amount', 'date', 'days', 'collector', 'notification'], [
            ['Lito Navarro', 'LN-0025', '500.00', '10/29/2026', '5 days', 'Collector 01', 'SMS Sent'],
            ['Maria Pentor', 'LN-0014', '500.00', '10/31/2026', '3 days', 'Collector 02', 'SMS Sent'],
            ['Carla Bautista', 'LN-0030', '1,000.00', '11/02/2026', '1 day', 'Collector 01', 'Pending'],
        ]);
    }

    /**
     * @param  list<string>  $keys
     * @param  list<list<string>>  $rows
     * @return list<array<string, string>>
     */
    private function rows(array $keys, array $rows): array
    {
        return array_map(fn (array $row): array => array_combine($keys, $row), $rows);
    }
}
