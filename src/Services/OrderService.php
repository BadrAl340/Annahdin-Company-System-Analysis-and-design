<?php
// src/Services/OrderService.php - دورة الطلبات UC-01 & UC-02 (BR-001..013, FR-030..046)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\OrderStatus;
use App\Domain\Security\UserPrincipal;
use App\Domain\Services\FreeGoodsCalculator;
use App\Repositories\CustomerOrderRepository;
use App\Repositories\OrderStatusHistoryRepository;
use App\Repositories\ProductRepository;

class OrderService
{
    private $orders;
    private $history;
    private $products;
    private $settings;
    private $audit;
    private $notifications;

    public function __construct()
    {
        $this->orders = new CustomerOrderRepository();
        $this->history = new OrderStatusHistoryRepository();
        $this->products = new ProductRepository();
        $this->settings = new SettingsService();
        $this->audit = new AuditService();
        $this->notifications = new NotificationService();
    }

    public function listFiltered(array $filter = []): array { return $this->orders->listFiltered($filter); }
    public function findById(string $id): ?array { return $this->orders->findById($id); }
    public function getItems(string $id): array { return $this->orders->getItems($id); }
    public function getHistory(string $id): array { return $this->history->forOrder($id); }

    private function freeGoodsCalc(): FreeGoodsCalculator
    {
        $rate = (float)$this->settings->get('free_goods_rate', 0.30);
        $rounding = (string)$this->settings->get('free_goods_rounding', 'FLOOR');
        return new FreeGoodsCalculator($rate, $rounding);
    }

    public function createDraft(array $d, UserPrincipal $actor): string
    {
        if (empty($d['customer_id']) || empty($d['collector_id'])) {
            throw new DomainException('يجب تحديد العميل والمحصّل المسؤول عن الطلبية (BR-004).');
        }
        $repId = $actor->employeeId ?: ($d['sales_rep_id'] ?? null);
        if (!$repId) {
            throw new DomainException('لا يوجد موظف مندوب مرتبط بهذا المستخدم.');
        }

        $orderId = Uuid::v4();
        $orderNo = Uuid::docNo('ORD');

        Database::beginTransaction();
        try {
            $this->orders->create([
                'order_id' => $orderId,
                'order_no' => $orderNo,
                'branch_id' => $actor->branchId ?: $d['branch_id'],
                'customer_id' => $d['customer_id'],
                'sales_rep_id' => $repId,
                'collector_id' => $d['collector_id'],
                'doctor_id' => !empty($d['doctor_id']) ? $d['doctor_id'] : null,
                'reissued_from_order_id' => $d['reissued_from_order_id'] ?? null,
                'status' => OrderStatus::DRAFT,
                'estimated_total' => 0,
                'notes' => trim($d['notes'] ?? ''),
            ]);

            if (!empty($d['items']) && is_array($d['items'])) {
                $calc = $this->freeGoodsCalc();
                foreach ($d['items'] as $row) {
                    $pid = $row['product_id'] ?? '';
                    $qty = (int)($row['qty'] ?? 0);
                    if ($pid === '' || $qty <= 0) {
                        continue;
                    }
                    $prod = $this->products->findById($pid);
                    if (!$prod) {
                        continue;
                    }
                    $freeQty = $calc->calculate($qty, (int)$prod['pack_size']);
                    $this->orders->addItem([
                        'order_item_id' => Uuid::v4(),
                        'order_id' => $orderId,
                        'product_id' => $pid,
                        'requested_qty' => $qty,
                        'unit_price' => (float)$prod['unit_price'],
                        'estimated_free_qty' => $freeQty,
                    ]);
                }
            }

            $this->recalculateTotal($orderId);
            $this->logStatus($orderId, null, OrderStatus::DRAFT, 'إنشاء مسودة طلبية', $actor->userId);
            $this->audit->record($actor, 'ORDER_CREATED', 'CustomerOrder', $orderId, $orderNo, null, ['customer_id' => $d['customer_id'], 'collector_id' => $d['collector_id']]);

            Database::commit();
            return $orderId;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function addItem(string $orderId, string $productId, int $qty, UserPrincipal $actor): void
    {
        $order = $this->orders->findById($orderId);
        if (!$order) {
            throw new DomainException('الطلبية غير موجودة.');
        }
        // BR-003 / FR-036: منع التعديل بعد الإرسال للمحصّل
        if ($order['status'] !== OrderStatus::DRAFT) {
            throw new DomainException('لا يمكن تعديل الطلبية بعد إرسالها إلى المحصّل (BR-003). يمكنك إلغاؤها وإنشاء طلبية جديدة عند الحاجة.');
        }
        if ($qty <= 0) {
            throw new DomainException('الكمية المطلوبة يجب أن تكون أكبر من صفر.');
        }
        $prod = $this->products->findById($productId);
        if (!$prod) {
            throw new DomainException('الصنف غير موجود.');
        }
        $freeQty = $this->freeGoodsCalc()->calculate($qty, (int)$prod['pack_size']);
        $this->orders->addItem([
            'order_item_id' => Uuid::v4(),
            'order_id' => $orderId,
            'product_id' => $productId,
            'requested_qty' => $qty,
            'unit_price' => (float)$prod['unit_price'],
            'estimated_free_qty' => $freeQty,
        ]);
        $this->recalculateTotal($orderId);
        $this->audit->record($actor, 'ORDER_ITEM_ADDED', 'CustomerOrder', $orderId, $order['order_no'], null, ['product' => $prod['name'], 'qty' => $qty, 'est_free' => $freeQty]);
    }

    public function removeItem(string $orderId, string $itemId, UserPrincipal $actor): void
    {
        $order = $this->orders->findById($orderId);
        if (!$order || $order['status'] !== OrderStatus::DRAFT) {
            throw new DomainException('لا يمكن حذف صنف من طلبية ليست في حالة مسودة (BR-003).');
        }
        $this->orders->removeItem($orderId, $itemId);
        $this->recalculateTotal($orderId);
    }

    public function submit(string $orderId, UserPrincipal $actor): void
    {
        $order = $this->orders->findById($orderId);
        if (!$order) {
            throw new DomainException('الطلبية غير موجودة.');
        }
        if ($order['status'] !== OrderStatus::DRAFT) {
            throw new DomainException('الطلبية مرسلة مسبقاً ولا يمكن إعادة إرسالها.');
        }
        $items = $this->orders->getItems($orderId);
        if (empty($items)) {
            throw new DomainException('لا يمكن إرسال طلبية فارغة. أضف صنفاً واحداً على الأقل.');
        }

        Database::beginTransaction();
        try {
            $this->orders->updateStatus($orderId, OrderStatus::SUBMITTED, ['submitted_at' => date('Y-m-d H:i:s')]);
            $this->logStatus($orderId, OrderStatus::DRAFT, OrderStatus::SUBMITTED, 'إرسال الطلبية إلى المحصّل وإقفال التعديل (BR-003)', $actor->userId);
            $this->audit->record($actor, 'ORDER_SUBMITTED', 'CustomerOrder', $orderId, $order['order_no'], ['status' => 'DRAFT'], ['status' => 'SUBMITTED']);
            $this->notifications->notify(null, 'COL', 'طلبية جديدة للمراجعة', "وصلت الطلبية رقم {$order['order_no']} للمراجعة والاعتماد.", "/orders/{$orderId}", 'INFO');
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function approve(string $orderId, UserPrincipal $actor): void
    {
        // BR-009 / FR-052: يستطيع المحصّل اعتماد الطلبية حتى لو تجاوزت مديونية العميل
        $order = $this->orders->findById($orderId);
        if (!$order) {
            throw new DomainException('الطلبية غير موجودة.');
        }
        if (!in_array($order['status'], [OrderStatus::SUBMITTED, OrderStatus::UNDER_REVIEW], true)) {
            throw new DomainException('لا يمكن اعتماد الطلبية في حالتها الحالية.');
        }

        Database::beginTransaction();
        try {
            $this->orders->updateStatus($orderId, OrderStatus::APPROVED, [
                'decided_at' => date('Y-m-d H:i:s'),
                'decided_by' => $actor->userId,
            ]);
            $this->logStatus($orderId, $order['status'], OrderStatus::APPROVED, 'اعتماد الطلبية من المحصّل', $actor->userId);
            $this->audit->record($actor, 'ORDER_APPROVED', 'CustomerOrder', $orderId, $order['order_no'], ['status' => $order['status']], ['status' => 'APPROVED']);
            $this->notifications->notify(null, 'ACC', 'طلبية معتمدة لإصدار فاتورة', "الطلبية {$order['order_no']} جاهزة لإصدار الفاتورة.", "/orders/{$orderId}", 'SUCCESS');
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function cancel(string $orderId, string $reason, UserPrincipal $actor): void
    {
        // BR-013 / FR-044: إلزامية توثيق سبب الإلغاء، ولا يُعاد فتحها أبداً (BR-012)
        $order = $this->orders->findById($orderId);
        if (!$order) {
            throw new DomainException('الطلبية غير موجودة.');
        }
        if (!in_array($order['status'], [OrderStatus::DRAFT, OrderStatus::SUBMITTED, OrderStatus::UNDER_REVIEW], true)) {
            throw new DomainException('لا يمكن إلغاء الطلبية بعد اعتمادها أو فوترتها.');
        }
        if (trim($reason) === '') {
            throw new DomainException('سبب الإلغاء إلزامي لأغراض الرقابة والتدقيق (BR-013).');
        }

        Database::beginTransaction();
        try {
            $this->orders->updateStatus($orderId, OrderStatus::CANCELLED, [
                'decided_at' => date('Y-m-d H:i:s'),
                'decided_by' => $actor->userId,
                'cancel_reason' => trim($reason),
            ]);
            $this->logStatus($orderId, $order['status'], OrderStatus::CANCELLED, 'إلغاء الطلبية: ' . trim($reason), $actor->userId);
            $this->audit->record($actor, 'ORDER_CANCELLED', 'CustomerOrder', $orderId, $order['order_no'], ['status' => $order['status']], ['status' => 'CANCELLED', 'reason' => trim($reason)]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function reissue(string $cancelledOrderId, UserPrincipal $actor): string
    {
        // BR-012 / FR-046: إنشاء طلبية جديدة مع الاحتفاظ بمرجع الطلب الملغى
        $old = $this->orders->findById($cancelledOrderId);
        if (!$old || $old['status'] !== OrderStatus::CANCELLED) {
            throw new DomainException('إعادة الإصدار متاحة فقط للطلبيات الملغاة.');
        }
        $oldItems = $this->orders->getItems($cancelledOrderId);
        $itemsPayload = [];
        foreach ($oldItems as $it) {
            $itemsPayload[] = ['product_id' => $it['product_id'], 'qty' => (int)$it['requested_qty']];
        }
        return $this->createDraft([
            'branch_id' => $old['branch_id'],
            'customer_id' => $old['customer_id'],
            'sales_rep_id' => $old['sales_rep_id'],
            'collector_id' => $old['collector_id'],
            'doctor_id' => $old['doctor_id'],
            'reissued_from_order_id' => $cancelledOrderId,
            'notes' => 'معاد إصدارها من الطلبية الملغاة رقم: ' . $old['order_no'],
            'items' => $itemsPayload,
        ], $actor);
    }

    public function markStatus(string $orderId, string $newStatus, string $note, string $userId): void
    {
        $order = $this->orders->findById($orderId);
        if (!$order) {
            return;
        }
        $this->orders->updateStatus($orderId, $newStatus);
        $this->logStatus($orderId, $order['status'], $newStatus, $note, $userId);
    }

    private function recalculateTotal(string $orderId): void
    {
        $items = $this->orders->getItems($orderId);
        $total = 0.0;
        foreach ($items as $it) {
            $total += (int)$it['requested_qty'] * (float)$it['unit_price'];
        }
        $this->orders->updateTotal($orderId, round($total, 2));
    }

    private function logStatus(string $orderId, ?string $from, string $to, string $note, string $userId): void
    {
        $this->history->append([
            'history_id' => Uuid::v4(),
            'order_id' => $orderId,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
            'changed_by' => $userId,
        ]);
    }
}
