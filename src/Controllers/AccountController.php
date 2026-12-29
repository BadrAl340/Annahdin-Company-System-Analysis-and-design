<?php
// src/Controllers/AccountController.php

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Services\AccountService;
use App\Services\CustomerService;
use App\Services\EmployeeService;

class AccountController extends BaseController
{
    public function index(Request $req): void
    {
        $user = $this->requirePermission('ACCOUNT_READ');
        $service = new AccountService();
        $collectors = $service->listByType('COLLECTOR');
        $customers = $service->listByType('CUSTOMER');
        if ($user->hasRole('COL') && !$user->isHq() && !$user->hasRole('ACC')) {
            $collectors = array_values(array_filter($collectors, function ($c) use ($user) {
                return $c['owner_id'] === $user->employeeId;
            }));
        }
        $this->render('accounts.index', [
            'pageTitle' => 'حسابات العملاء والمحصلين',
            'collectorAccounts' => $collectors,
            'customerAccounts' => $customers,
            'settlements' => $service->listSettlements(),
            'activeCollectors' => (new EmployeeService())->activeCollectors(),
        ]);
    }

    public function statement(Request $req, array $params): void
    {
        $this->requirePermission('ACCOUNT_READ');
        $service = new AccountService();
        $acc = $service->findById($params['id']);
        if (!$acc) {
            throw new NotFoundException('الحساب غير موجود.');
        }
        $ownerName = $acc['account_code'];
        if ($acc['account_type'] === 'CUSTOMER') {
            $c = (new CustomerService())->findById($acc['owner_id']);
            $ownerName = $c ? $c['name'] : $ownerName;
        } else {
            foreach ((new EmployeeService())->listAll('COLLECTOR') as $e) {
                if ($e['employee_id'] === $acc['owner_id']) {
                    $ownerName = $e['full_name'];
                    break;
                }
            }
        }
        $from = $req->get('from');
        $to = $req->get('to');
        $this->render('accounts.statement', [
            'pageTitle' => 'كشف حساب: ' . $ownerName,
            'account' => $acc,
            'ownerName' => $ownerName,
            'transactions' => $service->statement($params['id'], $from, $to),
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function reconcile(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('ACCOUNT_SETTLE');
        try {
            (new AccountService())->reconcileCollector(
                (string)$req->post('collector_id'),
                (string)$req->post('period_start'),
                (string)$req->post('period_end'),
                (string)$req->post('notes'),
                $actor
            );
            $this->flash('success', 'تم إنشاء تسوية حساب المحصّل ومقارنة السندات مع الرصيد الدفتري.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/accounts');
    }

    public function approveSettlement(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('ACCOUNT_SETTLE');
        try {
            (new AccountService())->approveSettlement($params['id'], $actor);
            $this->flash('success', 'تم اعتماد التسوية المالية.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/accounts');
    }
}
