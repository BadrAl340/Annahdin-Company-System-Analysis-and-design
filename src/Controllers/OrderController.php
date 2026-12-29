<?php
// src/Controllers/OrderController.php - UC-01 & UC-02

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\ForbiddenException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Services\BonusService;
use App\Services\CustomerService;
use App\Services\EmployeeService;
use App\Services\OrderService;
use App\Services\ProductService;
use App\Services\SettingsService;

class OrderController extends BaseController
{
    public function index(Request $req): void
    {
        $user = $this->requirePermission('ORDER_READ');
        $filter = [];
        if ($req->get('status')) {
            $filter['status'] = $req->get('status');
        }
        $scope = $this->authz->scopeOf($user, 'ORDER_READ');
        if ($scope === 'OWN') {
            $filter['sales_rep_id'] = $user->employeeId;
        } elseif ($scope === 'ASSIGNED') {
            $filter['collector_id'] = $user->employeeId;
        } elseif ($scope === 'BRANCH') {
            $filter['branch_id'] = $user->branchId;
        }
        $this->render('orders.index', [
            'pageTitle' => 'طلبات العملاء',
            'orders' => (new OrderService())->listFiltered($filter),
            'statusFilter' => $req->get('status', ''),
        ]);
    }

    public function inbox(Request $req): void
    {
        $user = $this->requirePermission('ORDER_REVIEW');
        $filter = ['statuses' => ['SUBMITTED', 'UNDER_REVIEW']];
        if (!$user->isAdmin() && $user->hasRole('COL')) {
            $filter['collector_id'] = $user->employeeId;
        }
        $this->render('orders.inbox', [
            'pageTitle' => 'صندوق الطلبات الواردة للمراجعة',
            'orders' => (new OrderService())->listFiltered($filter),
        ]);
    }

    public function create(Request $req): void
    {
        $this->requirePermission('ORDER_CREATE');
        $empService = new EmployeeService();
        $this->render('orders.create', [
            'pageTitle' => 'إنشاء طلبية جديدة (UC-01)',
            'customers' => (new CustomerService())->search(),
            'collectors' => $empService->activeCollectors(),
            'branches' => $empService->listBranches(),
            'doctors' => (new BonusService())->listDoctors(),
            'products' => (new ProductService())->search(),
            'freeGoodsRate' => (float)(new SettingsService())->get('free_goods_rate', 0.30),
            'freeGoodsRounding' => (string)(new SettingsService())->get('free_goods_rounding', 'FLOOR'),
        ]);
    }

    public function store(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('ORDER_CREATE');
        try {
            $items = [];
            $pids = $req->post('product_id', []);
            $qtys = $req->post('qty', []);
            if (is_array($pids)) {
                foreach ($pids as $idx => $pid) {
                    if (!empty($pid) && !empty($qtys[$idx])) {
                        $items[] = ['product_id' => $pid, 'qty' => (int)$qtys[$idx]];
                    }
                }
            }
            $data = $req->allPost();
            $data['items'] = $items;
            $orderId = (new OrderService())->createDraft($data, $actor);

            if ($req->post('submit_now') === '1') {
                (new OrderService())->submit($orderId, $actor);
                $this->flash('success', 'تم إنشاء الطلبية وإرسالها إلى المحصّل بنجاح (تم إقفال التعديل BR-003).');
            } else {
                $this->flash('success', 'تم حفظ مسودة الطلبية بنجاح.');
            }
            $this->redirect('/orders/' . $orderId);
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('/orders/create');
        }
    }

    public function show(Request $req, array $params): void
    {
        $user = $this->requirePermission('ORDER_READ');
        $service = new OrderService();
        $order = $service->findById($params['id']);
        if (!$order) {
            throw new NotFoundException('الطلبية غير موجودة.');
        }
        if (!$this->authz->canAccessOrder($user, $order)) {
            throw new ForbiddenException('لا تملك صلاحية عرض هذه الطلبية.');
        }
        $custWarnings = (new CustomerService())->warnings($order['customer_id']);
        $this->render('orders.show', [
            'pageTitle' => 'تفاصيل الطلبية: ' . $order['order_no'],
            'order' => $order,
            'items' => $service->getItems($params['id']),
            'history' => $service->getHistory($params['id']),
            'products' => (new ProductService())->search(),
            'warnings' => $custWarnings,
        ]);
    }

    public function addItem(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('ORDER_CREATE');
        try {
            (new OrderService())->addItem($params['id'], (string)$req->post('product_id'), (int)$req->post('qty'), $actor);
            $this->flash('success', 'تم إضافة الصنف للطلبية.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/orders/' . $params['id']);
    }

    public function removeItem(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('ORDER_CREATE');
        try {
            (new OrderService())->removeItem($params['id'], (string)$req->post('item_id'), $actor);
            $this->flash('success', 'تم حذف الصنف من المسودة.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/orders/' . $params['id']);
    }

    public function submit(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('ORDER_CREATE');
        try {
            (new OrderService())->submit($params['id'], $actor);
            $this->flash('success', 'تم إرسال الطلبية إلى المحصّل وإقفال التعديل عليها (BR-003).');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/orders/' . $params['id']);
    }

    public function approve(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('ORDER_REVIEW');
        try {
            (new OrderService())->approve($params['id'], $actor);
            $this->flash('success', 'تم اعتماد الطلبية وإرسالها للمحاسب لإصدار الفاتورة.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/orders/' . $params['id']);
    }

    public function cancel(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requireAnyPermission(['ORDER_REVIEW', 'ORDER_CREATE']);
        try {
            (new OrderService())->cancel($params['id'], (string)$req->post('cancel_reason'), $actor);
            $this->flash('warning', 'تم إلغاء الطلبية وتوثيق السبب. لا يمكن إعادة فتح الطلبية الملغاة (BR-012).');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/orders/' . $params['id']);
    }

    public function reissue(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('ORDER_CREATE');
        try {
            $newId = (new OrderService())->reissue($params['id'], $actor);
            $this->flash('success', 'تم إنشاء طلبية جديدة مع الاحتفاظ بمرجع الطلبية الملغاة.');
            $this->redirect('/orders/' . $newId);
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect('/orders/' . $params['id']);
        }
    }
}
