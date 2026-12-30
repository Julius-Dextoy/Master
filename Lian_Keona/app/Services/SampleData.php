<?php

namespace App\Services;

/**
 * Sample records of the SMS Module copied from the SRS prototype. They are replaced
 * by database records when the SMS gateway is connected.
 */
class SampleData
{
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
     * @param  list<string>  $keys
     * @param  list<list<string>>  $rows
     * @return list<array<string, string>>
     */
    private function rows(array $keys, array $rows): array
    {
        return array_map(fn (array $row): array => array_combine($keys, $row), $rows);
    }
}
