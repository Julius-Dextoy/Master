<?php

namespace App\Enums;

enum Module: string
{
    case Dashboard = 'dashboard';
    case Borrowers = 'borrowers';
    case Collectors = 'collectors';
    case Loans = 'loans';
    case Transactions = 'transactions';
    case Reports = 'reports';
    case Archive = 'archive';
    case Restore = 'restore';
    case Concerns = 'concerns';
    case Users = 'users';
    case Roles = 'roles';
    case Settings = 'settings';
    case Sms = 'sms';
    /** Granted only to the mobile app roles (Collector and Borrower). */
    case Home = 'home';
}
