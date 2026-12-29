<?php
// src/Controllers/StockTransferController.php - UC-10

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Services\EmployeeService;
use App\Services\ProductService;
use App\Services\StockTransferService;

class StockTransferController extends BaseController
{
    public function index(Request $req): void
    {
        $user = $this->requireAnyPermission(['TRANSFER_REQUEST', 'TRANSFER_APPROVE']);
        $branchId = $user->isHq() ? null : $user->branchId;
        $this->render('transfers.index', [
            'pageTitle' => 'التحويل بين الفروع (UC-10)',
            'transfers' => (new StockTransferService())->listAll($branchId),
            'branches' => (new EmployeeService())->listBranches(),
            'products' => (new ProductService())->search(),
            'batches' => (new ProductService())->allBatches(),
        ]);
    }

    public function store(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requireAnyPermission(['TRANSFER_REQUEST', 'TRANSFER_APPROVE']);
        try {
            $pids = $req->post('product_id', []);
            $bids = $req->post('batch_id', []);
            $qtys = $req->post('sent_qty', []);
            $items = [];
            if (is_array($pids)) {
                foreach ($pids as $i => $pid) {
                    if (!empty($pid) && !empty($qtys[$i])) {
                        $items[] = ['product_id' => $pid, 'batch_id' => $bids[$i] ?? null, 'sent_qty' => $qtys[$i]];
                    }
                }
            }
            $id = (new StockTransferService())->request([
                'from_branch_id' => $req->post('from_branch_id'),
                'to_branch_id' => $req->post('to_branch_id'),
                'notes' => $req->post('notes'),
                'items' => $items,
            ], $actor);
            $this->flash('success', 'تم تسجيل طلب التحويل (بانتظار موافقة الإدارة العامة قبل الإخراج - BR-060).');
            $this->redirect('/transfers/' . $id);
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('/transfers');
        }
    }

    public function show(Request $req, array $params): void
    {
        $this->requireAnyPermission(['TRANSFER_REQUEST', 'TRANSFER_APPROVE']);
        $service = new StockTransferService();
        $t = $service->findById($params['id']);
        if (!$t) {
            throw new NotFoundException('طلب التحويل غير موجود.');
        }
        $this->render('transfers.show', [
            'pageTitle' => 'تحويل مخزني: ' . $t['transfer_no'],
            'transfer' => $t,
            'items' => $service->getItems($params['id']),
        ]);
    }

    public function hqApprove(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('TRANSFER_APPROVE');
        try {
            (new StockTransferService())->hqApprove($params['id'], (string)$req->post('approval_ref'), $actor);
            $this->flash('success', 'تمت موافقة الإدارة العامة على التحويل. يمكن الآن إصدار مستند الإخراج.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/transfers/' . $params['id']);
    }

    public function issue(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('TRANSFER_REQUEST');
        try {
            (new StockTransferService())->issueFromSender($params['id'], $actor);
            $this->flash('success', 'تم إصدار مستند الإخراج من الفرع المرسل وخصم الكميات.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/transfers/' . $params['id']);
    }

    public function receive(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('TRANSFER_REQUEST');
        try {
            (new StockTransferService())->receiveAtDestination($params['id'], $req->post('rec', []), $actor);
            $this->flash('success', 'تم إصدار مستند الإدخال في الفرع المستلم ومطابقة الكميات.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/transfers/' . $params['id']);
    }
}
