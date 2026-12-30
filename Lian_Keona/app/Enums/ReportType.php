<?php

namespace App\Enums;

enum ReportType: string
{
    case LoanPortfolio = 'loan-portfolio';
    case Collection = 'collection';
    case OverdueAging = 'overdue-aging';
    case BorrowerStatus = 'borrower-status';
    case PaymentHistory = 'payment-history';
    case DailyCash = 'daily-cash';
    case CollectorPerformance = 'collector-performance';
    case ArchiveActivity = 'archive-activity';

    public function label(): string
    {
        return match ($this) {
            self::LoanPortfolio => 'Loan Portfolio Summary',
            self::Collection => 'Collection Report',
            self::OverdueAging => 'Overdue & Aging Report',
            self::BorrowerStatus => 'Borrower Status Report',
            self::PaymentHistory => 'Payment History Report',
            self::DailyCash => 'Daily Cash Report',
            self::CollectorPerformance => 'Collector Performance',
            self::ArchiveActivity => 'Archive Activity Log',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::LoanPortfolio => 'Active loans, balances, status',
            self::Collection => 'Payments collected by period',
            self::OverdueAging => '1-7, 8-30, 31+ days late',
            self::BorrowerStatus => 'Active, paid, overdue, archived',
            self::PaymentHistory => 'All payments per borrower/loan',
            self::DailyCash => 'Counter payments per day',
            self::CollectorPerformance => 'Collections and concern reports',
            self::ArchiveActivity => 'Archived and restored records',
        };
    }

    /**
     * The filters that change the result of the report, besides its dates.
     *
     * @return list<string>
     */
    public function filters(): array
    {
        return match ($this) {
            self::LoanPortfolio, self::BorrowerStatus => ['loan_status', 'collector_id'],
            self::Collection, self::PaymentHistory => ['loan_status', 'channel', 'collector_id'],
            self::OverdueAging, self::CollectorPerformance => ['collector_id'],
            self::DailyCash, self::ArchiveActivity => [],
        };
    }
}
