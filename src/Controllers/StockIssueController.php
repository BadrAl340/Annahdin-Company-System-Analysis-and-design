<?php
// src/Controllers/StockIssueController.php - UC-04

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Services\InventoryService;
use App\Services\InvoiceService;
use App\Services\StockIssueService;

class StockIssueController extends BaseController
{
    public function index(Request $req): void
    {
        $user = $this->requirePermission('STOCK_ISSUE');
        $branchId = $this->authz->branchFilterFor($user, 'STOCK_ISSUE');
        $service = new StockIssueService();
        $this->render('issues.index', [
            'pageTitle' => 'تجهيز الطلبات وصرف البضاعة (UC-04)',
            'pendingInvoices' => $service->pendingInvoices($branchId),
            'issues' => $service->listAll($branchId),
        ]);
    }

    public function prepare(Request $req, array $params): void
    {
        $user = $this->requirePermission('STOCK_ISSUE');
        $invoiceId = $params['invoiceId'];
        $inv = (new InvoiceService())->findById($invoiceId);
        if (!$inv) {
            throw new NotFoundException('الفاتورة غير موجودة.');
        }
        $invService = new InventoryService();
        $branchId = $this->authz->branchFilterFor($user, 'STOCK_ISSUE') ?: $inv['branch_id'];
        $warehouses = $invService->listWarehouses($branchId);
        $whId = $req->get('warehouse_id') ?: ($warehouses[0]['warehouse_id'] ?? '');
        $proposal = $whId ? (new StockIssueService())->proposeForInvoice($invoiceId, $whId) : ['strategy' => 'FEFO', 'items' => []];

        $this->render('issues.prepare', [
            'pageTitle' => 'تجهيز وصرف الفاتورة: ' . $inv['invoice_no'],
            'invoice' => $inv,
            'warehouses' => $warehouses,
            'selectedWarehouseId' => $whId,
            'proposal' => $proposal,
        ]);
    }

    public function confirm(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('STOCK_ISSUE');
        $invoiceId = $params['invoiceId'];
        $whId = (string)$req->post('warehouse_id');
        $rows = $req->post('rows', []);
        try {
            $custodyId = (new StockIssueService())->prepareAndConfirm($invoiceId, $whId, is_array($rows) ? $rows : [], (string)$req->post('notes'), $actor);
            $this->flash('success', 'تم صرف البضاعة وتحديث المخزون وفتح عهدة المحصّل وبدء مهلة اليومين لإثبات الاستلام (BR-025/028).');
            $this->redirect('/custody/' . $custodyId);
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('/issues/prepare/' . $invoiceId);
        }
    }

    public function show(Request $req, array $params): void
    {
        $this->requirePermission('STOCK_ISSUE');
        $service = new StockIssueService();
        $issue = $service->findById($params['id']);
        if (!$issue) {
            throw new NotFoundException('مستند الصرف غير موجود.');
        }
        $this->render('issues.show', [
            'pageTitle' => 'مستند صرف: ' . $issue['issue_no'],
            'issue' => $issue,
            'items' => $service->getItems($params['id']),
        ]);
    }
}
