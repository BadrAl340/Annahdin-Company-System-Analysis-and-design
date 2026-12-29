<?php
// src/Services/SupplyRequestService.php - طلبات الإمداد من الإدارة العامة UC-09 (FR-182..190, BR-057..059)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\Security\UserPrincipal;
use App\Domain\Services\LocalHqIntegrationAdapter;
use App\Domain\SupplyStatus;
use App\Repositories\SupplyRequestRepository;

class SupplyRequestService
{
    private $repo;
    private $hqPort;
    private $notifications;
    private $audit;

    public function __construct()
    {
        $this->repo = new SupplyRequestRepository();
        $this->hqPort = new LocalHqIntegrationAdapter();
        $this->notifications = new NotificationService();
        $this->audit = new AuditService();
    }

    public function listAll(?string $branchId = null): array { return $this->repo->listAll($branchId); }
    public function findById(string $id): ?array { return $this->repo->findById($id); }
    public function getItems(string $id): array { return $this->repo->getItems($id); }

    public function create(array $d, UserPrincipal $actor): string
    {
        $items = $d['items'] ?? [];
        if (empty($items)) {
            throw new DomainException('أضف صنفاً واحداً على الأقل لطلب الإمداد.');
        }
        $reqId = Uuid::v4();
        $reqNo = Uuid::docNo('SUP');
        $empId = $actor->employeeId;
        if (!$empId) {
            throw new DomainException('لا يوجد موظف مرتبط بحساب المستخدم.');
        }

        Database::beginTransaction();
        try {
            $this->repo->create([
                'request_id' => $reqId,
                'request_no' => $reqNo,
                'branch_id' => $actor->branchId ?: $d['branch_id'],
                'requested_by' => $empId,
                'reason' => trim($d['reason'] ?? ''),
            ]);
            $count = 0;
            foreach ($items as $it) {
                $qty = (float)($it['qty'] ?? 0);
                if (empty($it['product_id']) || $qty <= 0) {
                    continue;
                }
                $this->repo->addItem([
                    'item_id' => Uuid::v4(),
                    'request_id' => $reqId,
                    'product_id' => $it['product_id'],
                    'requested_qty' => $qty,
                    'reason' => trim($it['reason'] ?? ''),
                ]);
                $count++;
            }
            if ($count === 0) {
                throw new DomainException('أضف كمية صالحة لصنف واحد على الأقل.');
            }
            $this->audit->record($actor, 'SUPPLY_REQUEST_CREATED', 'SupplyRequest', $reqId, $reqNo);
            Database::commit();
            return $reqId;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function submitToBranchManager(string $id, UserPrincipal $actor): void
    {
        $req = $this->repo->findById($id);
        if (!$req || !in_array($req['status'], [SupplyStatus::DRAFT, SupplyStatus::RETURNED_FOR_EDIT], true)) {
            throw new DomainException('لا يمكن إرسال طلب الإمداد في حالته الحالية.');
        }
        $this->repo->updateStatus($id, SupplyStatus::WITH_BRANCH_MANAGER);
        $this->notifications->notify(null, 'BM', 'طلب إمداد بانتظار اعتمادك', "طلب الإمداد {$req['request_no']} مرفوع للاعتماد.", "/supply/{$id}", 'INFO');
        $this->audit->record($actor, 'SUPPLY_SUBMITTED_TO_BM', 'SupplyRequest', $id, $req['request_no']);
    }

    public function branchDecision(string $id, string $decision, string $notes, UserPrincipal $actor): void
    {
        // BR-058: يعتمد مدير الفرع الطلب قبل إرساله إلى الإدارة العامة
        $req = $this->repo->findById($id);
        if (!$req || $req['status'] !== SupplyStatus::WITH_BRANCH_MANAGER) {
            throw new DomainException('الطلب ليس بانتظار قرار مدير الفرع.');
        }
        $map = [
            'APPROVE' => SupplyStatus::SENT_TO_HQ,
            'RETURN' => SupplyStatus::RETURNED_FOR_EDIT,
            'REJECT' => SupplyStatus::REJECTED_BY_BRANCH,
        ];
        if (!isset($map[$decision])) {
            throw new DomainException('قرار غير صالح.');
        }
        $newStatus = $map[$decision];
        $this->repo->updateStatus($id, $newStatus, [
            'branch_manager_id' => $actor->employeeId,
            'branch_decision_at' => date('Y-m-d H:i:s'),
            'branch_notes' => trim($notes),
        ]);
        if ($newStatus === SupplyStatus::SENT_TO_HQ) {
            $this->hqPort->sendSupplyRequest($req);
            $this->notifications->notify(null, 'HQ', 'طلب إمداد معتمد من الفرع', "طلب الإمداد {$req['request_no']} بانتظار قرار الإدارة العامة.", "/supply/{$id}", 'WARNING');
        }
        $this->audit->record($actor, 'SUPPLY_BRANCH_DECISION', 'SupplyRequest', $id, $req['request_no'], ['status' => $req['status']], ['status' => $newStatus, 'notes' => $notes]);
    }

    public function hqDecision(string $id, string $decision, string $notes, UserPrincipal $actor): void
    {
        // BR-059: قرار الإدارة العامة
        $req = $this->repo->findById($id);
        if (!$req || $req['status'] !== SupplyStatus::SENT_TO_HQ) {
            throw new DomainException('لا يمكن إصدار قرار الإدارة العامة قبل اعتماد مدير الفرع.');
        }
        if (!in_array($decision, ['ACCEPTED', 'REJECTED'], true)) {
            throw new DomainException('قرار غير صالح.');
        }
        $newStatus = $decision === 'ACCEPTED' ? SupplyStatus::ACCEPTED : SupplyStatus::REJECTED_BY_HQ;
        $this->repo->updateStatus($id, $newStatus, [
            'hq_decision' => $decision,
            'hq_decision_at' => date('Y-m-d H:i:s'),
            'hq_notes' => trim($notes),
        ]);
        $this->audit->record($actor, 'SUPPLY_HQ_DECISION', 'SupplyRequest', $id, $req['request_no'], ['status' => $req['status']], ['status' => $newStatus, 'notes' => $notes]);
    }
}
