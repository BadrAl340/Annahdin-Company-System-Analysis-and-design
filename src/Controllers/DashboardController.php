<?php
// src/Controllers/DashboardController.php

namespace App\Controllers;

use App\Core\Request;
use App\Services\CustodyService;
use App\Services\OrderService;
use App\Services\ReportService;

class DashboardController extends BaseController
{
    public function index(Request $req): void
    {
        $user = $this->requireAuth();
        $reportService = new ReportService();
        $custodyService = new CustodyService();
        $orderService = new OrderService();

        // فحص العهد المتجاوزة لمهلة اليومين وتحديث التنبيهات تلقائياً (FR-127)
        $custodyService->notifyOverdue();

        $stats = $reportService->dashboardStats($user);
        $orderFilter = [];
        if (!$user->isHq() && !$user->hasRole('ACC')) {
            if ($user->hasRole('REP')) {
                $orderFilter['sales_rep_id'] = $user->employeeId;
            } elseif ($user->hasRole('COL')) {
                $orderFilter['collector_id'] = $user->employeeId;
            } else {
                $orderFilter['branch_id'] = $user->branchId;
            }
        }
        $recentOrders = array_slice($orderService->listFiltered($orderFilter), 0, 8);
        $overdueFilter = ['overdue_only' => true];
        if (!$user->isHq()) {
            if ($user->hasRole('COL')) {
                $overdueFilter['collector_id'] = $user->employeeId;
            } else {
                $overdueFilter['branch_id'] = $user->branchId;
            }
        }
        $overdueCustodies = $custodyService->listFiltered($overdueFilter);

        $this->render('dashboard.index', [
            'pageTitle' => 'لوحة المتابعة الرئيسية',
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'overdueCustodies' => $overdueCustodies,
        ]);
    }
}
