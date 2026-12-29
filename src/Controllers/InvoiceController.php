<?php
// src/Controllers/InvoiceController.php - UC-03

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\ForbiddenException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Services\BonusService;
use App\Services\InvoiceService;
use App\Services\OrderService;
use App\Services\PaymentService;

class InvoiceController extends BaseController
{
    public function index(Request $req): void
    {
        $user = $this->requirePermission('INVOICE_READ');
        $filter = [];
        if ($req->get('status')) {
            $filter['status'] = $req->get('status');
        }
        if ($req->get('unpaid') === '1') {
            $filter['unpaid_only'] = true;
        }
        $scope = $this->authz->scopeOf($user, 'INVOICE_READ');
        if ($scope === 'OWN') {
            if ($user->hasRole('REP')) {
                $filter['sales_rep_id'] = $user->employeeId;
            } elseif ($user->hasRole('COL')) {
                $filter['collector_id'] = $user->employeeId;
            }
        } elseif ($scope === 'BRANCH') {
            $filter['branch_id'] = $user->branchId;
        }
        $approvedOrders = $this->authz->hasPermission($user, 'INVOICE_ISSUE')
            ? (new OrderService())->listFiltered(['status' => 'APPROVED'])
            : [];

        $this->render('invoices.index', [
            'pageTitle' => 'الفواتير',
            'invoices' => (new InvoiceService())->listFiltered($filter),
            'approvedOrders' => $approvedOrders,
        ]);
    }

    public function issueFromOrder(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('INVOICE_ISSUE');
        try {
            $invoiceId = (new InvoiceService())->issueFromOrder($params['orderId'], $actor);
            $this->flash('success', 'تم إصدار الفاتورة بنجاح مع احتساب البضاعة الإضافية (30%) وإصدار النسخ الأربع ومستند البونص إن وجد.');
            $this->redirect('/invoices/' . $invoiceId);
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('/orders/' . $params['orderId']);
        }
    }

    public function show(Request $req, array $params): void
    {
        $user = $this->requirePermission('INVOICE_READ');
        $service = new InvoiceService();
        $inv = $service->findById($params['id']);
        if (!$inv) {
            throw new NotFoundException('الفاتورة غير موجودة.');
        }
        if (!$this->authz->canAccessInvoice($user, $inv)) {
            throw new ForbiddenException('لا تملك صلاحية عرض هذه الفاتورة.');
        }
        $bonuses = (new BonusService())->listBonuses([]);
        $invoiceBonus = null;
        foreach ($bonuses as $b) {
            if ($b['invoice_id'] === $inv['invoice_id']) {
                $invoiceBonus = $b;
                break;
            }
        }
        $this->render('invoices.show', [
            'pageTitle' => 'الفاتورة: ' . $inv['invoice_no'],
            'invoice' => $inv,
            'items' => $service->getItems($params['id']),
            'copies' => $service->getCopies($params['id']),
            'allocations' => (new PaymentService())->forInvoice($params['id']),
            'bonus' => $invoiceBonus,
        ]);
    }

    public function printView(Request $req, array $params): void
    {
        $user = $this->requirePermission('INVOICE_READ');
        $service = new InvoiceService();
        $inv = $service->findById($params['id']);
        if (!$inv || !$this->authz->canAccessInvoice($user, $inv)) {
            throw new NotFoundException('الفاتورة غير موجودة.');
        }
        $copyMode = $req->get('copy', 'ALL4');
        $this->render('invoices.print', [
            'pageTitle' => 'طباعة الفاتورة ' . $inv['invoice_no'],
            'invoice' => $inv,
            'items' => $service->getItems($params['id']),
            'copyMode' => $copyMode,
        ], 'none');
    }

    public function handCopy(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('INVOICE_ISSUE');
        (new InvoiceService())->markCopyHandedOver((string)$req->post('copy_id'), $actor);
        $this->flash('success', 'تم توثيق تسليم نسخة الفاتورة.');
        $this->redirect('/invoices/' . $params['id']);
    }

    public function cancel(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('INVOICE_CANCEL');
        try {
            (new InvoiceService())->cancel($params['id'], (string)$req->post('reason'), $actor);
            $this->flash('warning', 'تم إلغاء الفاتورة وعكس قيدها مع الاحتفاظ بالسجل التاريخي (FR-065).');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/invoices/' . $params['id']);
    }
}
