<?php
// src/Services/AuthorizationService.php - التحقق من الصلاحيات ونطاق البيانات وعزل مخزون الفروع (FR-004/005, BR-063)

namespace App\Services;

use App\Domain\Security\UserPrincipal;

class AuthorizationService
{
    public function hasPermission(UserPrincipal $user, string $code): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        return $user->hasPermission($code);
    }

    public function scopeOf(UserPrincipal $user, string $code): string
    {
        if ($user->isAdmin()) {
            return 'ALL';
        }
        return $user->scopeOf($code) ?? 'NONE';
    }

    public function canViewBranchStock(UserPrincipal $user, string $branchId): bool
    {
        // BR-063: لا يستطيع مدير الفرع أو موظفو الفرع الاطلاع على مخزون الفروع الأخرى
        if ($user->isHq()) {
            return true;
        }
        return $user->branchId === $branchId;
    }

    public function branchFilterFor(UserPrincipal $user, string $permissionCode): ?string
    {
        $scope = $this->scopeOf($user, $permissionCode);
        if ($scope === 'ALL' || $user->isHq()) {
            return null;
        }
        return $user->branchId;
    }

    public function canAccessOrder(UserPrincipal $user, array $order): bool
    {
        if ($user->isHq() || $user->hasRole('ACC')) {
            return true;
        }
        if ($user->hasRole('BM') && $order['branch_id'] === $user->branchId) {
            return true;
        }
        if ($user->hasRole('REP') && $order['sales_rep_id'] === $user->employeeId) {
            return true;
        }
        if ($user->hasRole('COL') && $order['collector_id'] === $user->employeeId) {
            return true;
        }
        return false;
    }

    public function canAccessInvoice(UserPrincipal $user, array $invoice): bool
    {
        if ($user->isHq() || $user->hasRole('ACC') || $user->hasRole('WH')) {
            return true;
        }
        if ($user->hasRole('BM') && $invoice['branch_id'] === $user->branchId) {
            return true;
        }
        if ($user->hasRole('REP') && $invoice['sales_rep_id'] === $user->employeeId) {
            return true;
        }
        if ($user->hasRole('COL') && $invoice['collector_id'] === $user->employeeId) {
            return true;
        }
        return false;
    }
}
