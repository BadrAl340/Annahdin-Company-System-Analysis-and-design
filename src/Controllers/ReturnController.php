<?php
// src/Controllers/ReturnController.php - UC-07

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Services\InvoiceService;
use App\Services\ProductService;
use App\Services\ReturnService;

class ReturnController extends BaseController
{
    public function index(Request $req): void
    {
        $user = $this->requireAnyPermission(['RETURN_REQUEST', 'RETURN_INSPECT', 'RETURN_SETTLE']);
        $colFilter = ($user->hasRole('COL') && !$user->isHq() && !$user->hasRole('ACC') && !$user->hasRole('WH')) ? $user->employeeId : null;
        $this->render('returns.index', [
            'pageTitle' => 'إدارة المرتجعات (UC-07)',
            'returns' => (new ReturnService())->listAll($colFilter),
            'invoices' => (new InvoiceService())->listFiltered([]),
        ]);
    }

    public function create(Request $req): void
    {
        $this->requirePermission('RETURN_REQUEST');
        $invId = $req->get('invoice_id', '');
        $invService = new InvoiceService();
        $selectedInv = $invId ? $invService->findById($invId) : null;
        $invItems = $selectedInv ? $invService->getItems($invId) : [];

        $this->render('returns.create', [
            'pageTitle' => 'تسجيل طلب مرتجع جديد',
            'invoices' => $invService->listFiltered([]),
            'selectedInvoice' => $selectedInv,
            'invoiceItems' => $invItems,
            'batches' => (new ProductService())->allBatches(),
        ]);
    }

    public function store(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('RETURN_REQUEST');
        try {
            $id = (new ReturnService())->createRequest([
                'invoice_id' => $req->post('invoice_id'),
                'reason' => $req->post('reason'),
                'items' => $req->post('items', []),
            ], $actor);
            $this->flash('success', 'تم تسجيل طلب المرتجع وربطه بالفاتورة الأصلية دون تعديلها (BR-056).');
            $this->redirect('/returns/' . $id);
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('/returns/create?invoice_id=' . urlencode((string)$req->post('invoice_id')));
        }
    }

    public function show(Request $req, array $params): void
    {
        $this->requireAnyPermission(['RETURN_REQUEST', 'RETURN_INSPECT', 'RETURN_SETTLE']);
        $service = new ReturnService();
        $ret = $service->findById($params['id']);
        if (!$ret) {
            throw new NotFoundException('المرتجع غير موجود.');
        }
        $this->render('returns.show', [
            'pageTitle' => 'المرتجع: ' . $ret['return_no'],
            'ret' => $ret,
            'items' => $service->getItems($params['id']),
            'settlement' => $service->getSettlement($params['id']),
        ]);
    }

    public function hand(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('RETURN_REQUEST');
        try {
            (new ReturnService())->handToWarehouse($params['id'], $actor);
            $this->flash('success', 'تم تسليم البضاعة المرتجعة إلى المخزن للفحص (BR-049).');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/returns/' . $params['id']);
    }

    public function inspect(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('RETURN_INSPECT');
        try {
            (new ReturnService())->inspect($params['id'], $req->post('inspect', []), $actor);
            $this->flash('success', 'تم اعتماد نتيجة فحص المرتجع وتحديث المخزون للكميات الصالحة فقط.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/returns/' . $params['id']);
    }

    public function settle(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('RETURN_SETTLE');
        try {
            (new ReturnService())->settle($params['id'], (string)$req->post('method'), (string)$req->post('notes'), $actor);
            $this->flash('success', 'تمت التسوية المالية للمرتجع مع مراعاة البضاعة الإضافية وتحديث الرصيد.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/returns/' . $params['id']);
    }
}
