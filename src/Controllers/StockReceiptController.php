<?php
// src/Controllers/StockReceiptController.php - UC-08

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Services\InventoryService;
use App\Services\ProductService;
use App\Services\StockReceiptService;
use App\Services\SupplyRequestService;

class StockReceiptController extends BaseController
{
    public function index(Request $req): void
    {
        $user = $this->requirePermission('STOCK_RECEIVE');
        $branchId = $this->authz->branchFilterFor($user, 'STOCK_RECEIVE');
        $service = new StockReceiptService();
        $this->render('receipts.index', [
            'pageTitle' => 'استلام البضاعة الواردة (UC-08)',
            'receipts' => $service->listAll($branchId),
            'warehouses' => (new InventoryService())->listWarehouses($branchId),
            'suppliers' => $service->listSuppliers(),
            'supplyRequests' => (new SupplyRequestService())->listAll($branchId),
        ]);
    }

    public function store(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('STOCK_RECEIVE');
        try {
            $id = (new StockReceiptService())->create($req->allPost(), $actor);
            $this->flash('success', 'تم إنشاء محضر الاستلام. أضف الأصناف والكميات المستلمة فعلياً.');
            $this->redirect('/receipts/' . $id);
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('/receipts');
        }
    }

    public function show(Request $req, array $params): void
    {
        $this->requirePermission('STOCK_RECEIVE');
        $service = new StockReceiptService();
        $receipt = $service->findById($params['id']);
        if (!$receipt) {
            throw new NotFoundException('مستند الاستلام غير موجود.');
        }
        $this->render('receipts.show', [
            'pageTitle' => 'مستند استلام: ' . $receipt['receipt_no'],
            'receipt' => $receipt,
            'items' => $service->getItems($params['id']),
            'products' => (new ProductService())->search(),
        ]);
    }

    public function addItem(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('STOCK_RECEIVE');
        try {
            (new StockReceiptService())->addItem($params['id'], $req->allPost(), $actor);
            $this->flash('success', 'تم تسجيل الصنف ومقارنته بمستند التوريد.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/receipts/' . $params['id']);
    }

    public function approve(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('STOCK_RECEIVE');
        try {
            (new StockReceiptService())->approve($params['id'], $actor);
            $this->flash('success', 'تم اعتماد الاستلام وتثبيت الكمية الفعلية فقط في المخزون (BR-043).');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/receipts/' . $params['id']);
    }
}
