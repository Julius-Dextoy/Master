<?php

namespace App\Services;

use App\Enums\Module;
use App\Models\User;

class NavigationMenu
{
    private const ITEMS = [
        [Module::Dashboard, 'Dashboard', 'dashboard', 'dashboard'],
        [Module::Borrowers, 'Manage Record', 'record', 'borrowers.index'],
        [Module::Loans, 'Manage Loan', 'loan', 'loans.index'],
        [Module::Transactions, 'Transaction', 'transaction', 'transactions.index'],
        [Module::Reports, 'Reports', 'reports', 'reports.index'],
        [Module::Archive, 'Archive', 'archive', 'archive.index'],
        [Module::Users, 'Manage User', 'user', 'users.index'],
        [Module::Roles, 'Manage Role', 'role', 'roles.index'],
        [Module::Settings, 'System Settings', 'settings', 'settings.edit'],
        [Module::Sms, 'Manage SMS', 'sms', 'sms.index'],
    ];

    private const RECORD_ITEMS = [
        [Module::Borrowers, 'Borrower', 'borrowers.index'],
        [Module::Collectors, 'Collector', 'collectors.index'],
        [Module::Concerns, 'Concern Reports', 'concerns.index'],
    ];

    /**
     * @return list<array{module: string, label: string, icon: string, url: string, active: bool, children: list<array{label: string, url: string, active: bool}>}>
     */
    public function for(User $user): array
    {
        $menu = [];

        foreach (self::ITEMS as [$module, $label, $icon, $route]) {
            $children = $module === Module::Borrowers ? $this->recordItems($user) : [];

            if ($children !== [] || $user->canAccess($module)) {
                $menu[] = [
                    'module' => $module->value,
                    'label' => $label,
                    'icon' => $icon,
                    'url' => $children[0]['url'] ?? route($route),
                    'active' => request()->routeIs(explode('.', $route)[0].'*') || in_array(true, array_column($children, 'active'), true),
                    'children' => $children,
                ];
            }
        }

        return $menu;
    }

    /**
     * @return list<array{label: string, url: string, active: bool}>
     */
    private function recordItems(User $user): array
    {
        $items = [];

        foreach (self::RECORD_ITEMS as [$module, $label, $route]) {
            if ($user->canAccess($module)) {
                $items[] = [
                    'label' => $label,
                    'url' => route($route),
                    'active' => request()->routeIs(explode('.', $route)[0].'.*'),
                ];
            }
        }

        return $items;
    }
}
