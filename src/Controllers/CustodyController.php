<?php
// src/Controllers/CustodyController.php - UC-05

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Services\CustodyService;

class CustodyController extends BaseController
{
    public function index(Request $req): void
    {
        $user = $this->requirePermission('CUSTODY_READ');
        $filter = [];
        if ($req->get('overdue') === '1') {
            $filter['overdue_only'] = true;
        }
        $scope = $this->authz->scopeOf($user, 'CUSTODY_READ');
        if ($scope === 'OWN') {
            $filter['collector_id'] = $user->employeeId;
        } elseif ($scope === 'BRANCH') {
            $filter['branch_id'] = $user->branchId;
        }
        $this->render('custody.index', [
            'pageTitle' => 'عهدة المحصلين ومتابعة مهلة اليومين (UC-05)',
            'custodies' => (new CustodyService())->listFiltered($filter),
            'overdueOnly' => $req->get('overdue') === '1',
        ]);
    }

    public function show(Request $req, array $params): void
    {
        $this->requirePermission('CUSTODY_READ');
        $service = new CustodyService();
        $custody = $service->findById($params['id']);
        if (!$custody) {
            throw new NotFoundException('سجل العهدة غير موجود.');
        }
        $this->render('custody.show', [
            'pageTitle' => 'عهدة المحصّل: ' . $custody['custody_no'],
            'custody' => $custody,
            'lines' => $service->getLines($params['id']),
            'proofs' => $service->getProofs($params['id']),
        ]);
    }

    public function recordDelivery(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('DELIVERY_PROOF_RECORD');
        try {
            $path = $this->handleUpload($req->file('attachment'), 'proofs');
            (new CustodyService())->recordDelivery($params['id'], $req->allPost(), $path, $actor);
            $this->flash('success', 'تم تسجيل إثبات استلام العميل وتحديث حالة الفاتورة إلى (مثبتة الاستلام).');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/custody/' . $params['id']);
    }

    public function returnGoods(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requireAnyPermission(['STOCK_RECEIVE', 'DELIVERY_PROOF_RECORD']);
        try {
            $returned = $req->post('returned', []);
            (new CustodyService())->returnAllToStore($params['id'], is_array($returned) ? $returned : [], $actor);
            $this->flash('warning', 'تم تسجيل إعادة البضاعة ومطابقتها وإرجاعها إلى المخزون.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/custody/' . $params['id']);
    }

    public function close(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requireAnyPermission(['STOCK_ISSUE', 'DELIVERY_PROOF_RECORD']);
        try {
            (new CustodyService())->close($params['id'], $actor);
            $this->flash('success', 'تم إغلاق سجل العهدة بعد اكتمال تسوية كامل الكميات.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/custody/' . $params['id']);
    }
}
