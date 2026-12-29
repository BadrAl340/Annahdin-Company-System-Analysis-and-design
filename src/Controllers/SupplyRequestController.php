<?php
// src/Controllers/SupplyRequestController.php - UC-09

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Services\ProductService;
use App\Services\SupplyRequestService;

class SupplyRequestController extends BaseController
{
    public function index(Request $req): void
    {
        $user = $this->requireAnyPermission(['SUPPLY_CREATE', 'SUPPLY_BRANCH_DECIDE', 'SUPPLY_HQ_DECIDE']);
        $branchId = $user->isHq() ? null : $user->branchId;
        $this->render('supply.index', [
            'pageTitle' => 'طلبات الإمداد من الإدارة العامة (UC-09)',
            'requests' => (new SupplyRequestService())->listAll($branchId),
            'products' => (new ProductService())->search(),
        ]);
    }

    public function store(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('SUPPLY_CREATE');
        try {
            $pids = $req->post('product_id', []);
            $qtys = $req->post('qty', []);
            $reasons = $req->post('item_reason', []);
            $items = [];
            if (is_array($pids)) {
                foreach ($pids as $i => $pid) {
                    if (!empty($pid) && !empty($qtys[$i])) {
                        $items[] = ['product_id' => $pid, 'qty' => $qtys[$i], 'reason' => $reasons[$i] ?? ''];
                    }
                }
            }
            $id = (new SupplyRequestService())->create(['reason' => $req->post('reason'), 'items' => $items], $actor);
            if ($req->post('submit_now') === '1') {
                (new SupplyRequestService())->submitToBranchManager($id, $actor);
                $this->flash('success', 'تم إنشاء طلب الإمداد ورفعه إلى مدير الفرع للاعتماد.');
            } else {
                $this->flash('success', 'تم حفظ مسودة طلب الإمداد.');
            }
            $this->redirect('/supply/' . $id);
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('/supply');
        }
    }

    public function show(Request $req, array $params): void
    {
        $this->requireAnyPermission(['SUPPLY_CREATE', 'SUPPLY_BRANCH_DECIDE', 'SUPPLY_HQ_DECIDE']);
        $service = new SupplyRequestService();
        $sr = $service->findById($params['id']);
        if (!$sr) {
            throw new NotFoundException('طلب الإمداد غير موجود.');
        }
        $this->render('supply.show', [
            'pageTitle' => 'طلب إمداد: ' . $sr['request_no'],
            'sr' => $sr,
            'items' => $service->getItems($params['id']),
        ]);
    }

    public function submit(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('SUPPLY_CREATE');
        try {
            (new SupplyRequestService())->submitToBranchManager($params['id'], $actor);
            $this->flash('success', 'تم رفع الطلب إلى مدير الفرع.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/supply/' . $params['id']);
    }

    public function branchDecision(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('SUPPLY_BRANCH_DECIDE');
        try {
            (new SupplyRequestService())->branchDecision($params['id'], (string)$req->post('decision'), (string)$req->post('notes'), $actor);
            $this->flash('success', 'تم تسجيل قرار مدير الفرع بنجاح.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/supply/' . $params['id']);
    }

    public function hqDecision(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('SUPPLY_HQ_DECIDE');
        try {
            (new SupplyRequestService())->hqDecision($params['id'], (string)$req->post('decision'), (string)$req->post('notes'), $actor);
            $this->flash('success', 'تم تسجيل قرار الإدارة العامة.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/supply/' . $params['id']);
    }
}
