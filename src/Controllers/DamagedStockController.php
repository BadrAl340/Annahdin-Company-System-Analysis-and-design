<?php
// src/Controllers/DamagedStockController.php

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Services\DamagedStockService;
use App\Services\InventoryService;
use App\Services\ProductService;

class DamagedStockController extends BaseController
{
    public function index(Request $req): void
    {
        $user = $this->requirePermission('DAMAGED_MANAGE');
        $branchId = $this->authz->branchFilterFor($user, 'DAMAGED_MANAGE');
        $this->render('damaged.index', [
            'pageTitle' => 'إدارة البضاعة التالفة المعزولة (BR-047)',
            'records' => (new DamagedStockService())->listAll($branchId),
            'warehouses' => (new InventoryService())->listWarehouses($branchId),
            'products' => (new ProductService())->search(),
            'batches' => (new ProductService())->allBatches(),
        ]);
    }

    public function store(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('DAMAGED_MANAGE');
        try {
            $photos = $this->handleMultiUpload($req->file('photos'), 'damaged');
            $id = (new DamagedStockService())->register($req->allPost(), $photos, $actor, true);
            $this->flash('success', 'تم تسجيل البضاعة التالفة وعزلها عن المخزون المتاح للبيع.');
            $this->redirect('/damaged/' . $id);
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('/damaged');
        }
    }

    public function show(Request $req, array $params): void
    {
        $this->requirePermission('DAMAGED_MANAGE');
        $rec = (new DamagedStockService())->findById($params['id']);
        if (!$rec) {
            throw new NotFoundException('سجل التالف غير موجود.');
        }
        $this->render('damaged.show', [
            'pageTitle' => 'سجل تالف: ' . $rec['damaged_no'],
            'record' => $rec,
            'photos' => json_decode($rec['photos_json'] ?? '[]', true) ?: [],
        ]);
    }

    public function decide(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('DAMAGED_MANAGE');
        try {
            (new DamagedStockService())->decide($params['id'], (string)$req->post('status'), (string)$req->post('final_decision'), $actor);
            $this->flash('success', 'تم توثيق قرار التصرف النهائي في البضاعة التالفة.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/damaged/' . $params['id']);
    }
}
