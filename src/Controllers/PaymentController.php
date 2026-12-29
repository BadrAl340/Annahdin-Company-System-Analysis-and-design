<?php
// src/Controllers/PaymentController.php - UC-06

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Services\CustomerService;
use App\Services\EmployeeService;
use App\Services\InvoiceService;
use App\Services\PaymentService;

class PaymentController extends BaseController
{
    public function index(Request $req): void
    {
        $user = $this->requireAnyPermission(['PAYMENT_COLLECT', 'PAYMENT_RECEIVE', 'ACCOUNT_READ']);
        $filter = ['from' => $req->get('from'), 'to' => $req->get('to')];
        if (!$user->isHq() && !$user->hasRole('ACC') && $user->hasRole('COL')) {
            $filter['collector_id'] = $user->employeeId;
        }
        $this->render('payments.index', [
            'pageTitle' => 'المدفوعات وسندات القبض (UC-06)',
            'payments' => (new PaymentService())->listFiltered($filter),
            'customers' => (new CustomerService())->search(),
            'collectors' => (new EmployeeService())->activeCollectors(),
        ]);
    }

    public function store(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requireAnyPermission(['PAYMENT_COLLECT', 'PAYMENT_RECEIVE']);
        try {
            $id = (new PaymentService())->collect($req->allPost(), $actor);
            $this->flash('success', 'تم تسجيل سند القبض بنجاح (بانتظار استلامه وتوزيعه لدى المحاسب).');
            $this->redirect('/payments/' . $id);
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('/payments');
        }
    }

    public function show(Request $req, array $params): void
    {
        $this->requireAnyPermission(['PAYMENT_COLLECT', 'PAYMENT_RECEIVE', 'ACCOUNT_READ']);
        $service = new PaymentService();
        $payment = $service->findById($params['id']);
        if (!$payment) {
            throw new NotFoundException('سند القبض غير موجود.');
        }
        $unpaidInvoices = (new InvoiceService())->listFiltered([
            'customer_id' => $payment['customer_id'],
            'unpaid_only' => true,
        ]);
        $this->render('payments.show', [
            'pageTitle' => 'سند القبض: ' . $payment['receipt_no'],
            'payment' => $payment,
            'allocations' => $service->getAllocations($params['id']),
            'unpaidInvoices' => $unpaidInvoices,
        ]);
    }

    public function receive(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('PAYMENT_RECEIVE');
        try {
            (new PaymentService())->receiveByAccountant($params['id'], $actor);
            $this->flash('success', 'تم تسجيل استلام المبلغ لدى المحاسب وتحديث حساب العميل والمحصّل.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/payments/' . $params['id']);
    }

    public function allocate(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('PAYMENT_RECEIVE');
        $map = $req->post('alloc', []);
        if (!is_array($map)) {
            $map = [];
        }
        try {
            (new PaymentService())->allocateToInvoices($params['id'], $map, $actor);
            $this->flash('success', 'تم توزيع الدفعة على الفواتير المحددة وتحديث الأرصدة المتبقية ذرياً.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/payments/' . $params['id']);
    }
}
