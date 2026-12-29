<?php
// src/Controllers/InventoryController.php

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Services\InventoryService;
use App\Services\ProductService;
use App\Services\SettingsService;
use App\Services\StockReceiptService;

class InventoryController extends BaseController
{
    public function balances(Request $req): void
    {
        $user = $this->requirePermission('INVENTORY_READ');
        // BR-063: عزل مخزون الفروع لغير الإدارة العامة ومدير النظام
        $branchId = $this->authz->branchFilterFor($user, 'INVENTORY_READ');
        $filter = [
            'branch_id' => $branchId,
            'q' => $req->get('q'),
            'status' => $req->get('status'),
        ];
        $invService = new InventoryService();
        $nearDays = (int)(new SettingsService())->get('near_expiry_days', 90);
        $this->render('inventory.balances', [
            'pageTitle' => 'أرصدة المخزون والتشغيلات',
            'balances' => $invService->balances($filter),
            'nearExpiry' => (new ProductService())->nearExpiry($nearDays, $branchId),
            'warehouses' => $invService->listWarehouses($branchId),
            'nearDays' => $nearDays,
            'filter' => $filter,
            'isBranchScoped' => $branchId !== null,
        ]);
    }

    public function movements(Request $req): void
    {
        $user = $this->requirePermission('INVENTORY_READ');
        $branchId = $this->authz->branchFilterFor($user, 'INVENTORY_READ');
        $this->render('inventory.movements', [
            'pageTitle' => 'سجل حركات المخزون',
            'movements' => (new InventoryService())->movements(['branch_id' => $branchId, 'movement_type' => $req->get('type')]),
            'typeFilter' => $req->get('type', ''),
        ]);
    }

    public function counts(Request $req): void
    {
        $user = $this->requirePermission('STOCK_COUNT');
        $branchId = $this->authz->branchFilterFor($user, 'STOCK_COUNT');
        $invService = new InventoryService();
        $this->render('inventory.counts', [
            'pageTitle' => 'جرد المخزون ومطابقة الفروقات',
            'counts' => $invService->listCounts($branchId),
            'warehouses' => $invService->listWarehouses($branchId),
        ]);
    }

    public function startCount(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('STOCK_COUNT');
        try {
            $id = (new InventoryService())->startCount((string)$req->post('warehouse_id'), (string)$req->post('notes'), $actor);
            $this->flash('success', 'تم بدء جلسة الجرد المخزني.');
            $this->redirect('/inventory/counts/' . $id);
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('/inventory/counts');
        }
    }

    public function showCount(Request $req, array $params): void
    {
        $this->requirePermission('STOCK_COUNT');
        $invService = new InventoryService();
        $count = $invService->findCount($params['id']);
        if (!$count) {
            throw new NotFoundException('جلسة الجرد غير موجودة.');
        }
        $this->render('inventory.count_show', [
            'pageTitle' => 'تفاصيل الجرد: ' . $count['count_no'],
            'count' => $count,
            'lines' => $invService->countLines($params['id']),
        ]);
    }

    public function saveCount(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('STOCK_COUNT');
        $invService = new InventoryService();
        try {
            $invService->recordCountLines($params['id'], $req->post('actual', []));
            if ($req->post('approve') === '1') {
                $invService->approveCount($params['id'], $actor);
                $this->flash('success', 'تم اعتماد الجرد وتسوية الفروقات في المخزون.');
            } else {
                $this->flash('success', 'تم حفظ الكميات الفعلية.');
            }
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/inventory/counts/' . $params['id']);
    }

    public function suppliers(Request $req): void
    {
        $this->requirePermission('STOCK_RECEIVE');
        $this->render('inventory.suppliers', [
            'pageTitle' => 'إدارة الموردين',
            'suppliers' => (new StockReceiptService())->listSuppliers(),
        ]);
    }

    public function storeSupplier(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('STOCK_RECEIVE');
        (new StockReceiptService())->createSupplier($req->allPost(), $actor);
        $this->flash('success', 'تم تسجيل المورد بنجاح.');
        $this->redirect('/inventory/suppliers');
    }
}
