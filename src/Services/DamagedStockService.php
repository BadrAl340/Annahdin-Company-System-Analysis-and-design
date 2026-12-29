<?php
// src/Services/DamagedStockService.php - إدارة البضاعة التالفة وعزلها (FR-175..181, BR-047/048)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\MovementType;
use App\Domain\Security\UserPrincipal;
use App\Domain\StockStatus;
use App\Repositories\DamagedStockRepository;

class DamagedStockService
{
    private $repo;
    private $inventoryService;
    private $audit;

    public function __construct()
    {
        $this->repo = new DamagedStockRepository();
        $this->inventoryService = new InventoryService();
        $this->audit = new AuditService();
    }

    public function listAll(?string $branchId = null): array { return $this->repo->listAll($branchId); }
    public function findById(string $id): ?array { return $this->repo->findById($id); }

    public function register(array $d, array $photoPaths, UserPrincipal $actor, bool $deductFromAvailable = true): string
    {
        $qty = (float)($d['quantity'] ?? 0);
        if ($qty <= 0 || empty($d['warehouse_id']) || empty($d['product_id']) || empty($d['batch_id'])) {
            throw new DomainException('يرجى تحديد المخزن والصنف والتشغيلة وكمية التالف.');
        }

        $id = Uuid::v4();
        $no = Uuid::docNo('DMG');

        Database::beginTransaction();
        try {
            if ($deductFromAvailable) {
                $this->inventoryService->issue(
                    $d['warehouse_id'],
                    $d['product_id'],
                    $d['batch_id'],
                    $qty,
                    MovementType::DAMAGE,
                    'DamagedStock',
                    $id,
                    $no,
                    'عزل بضاعة تالفة: ' . ($d['reason'] ?? ''),
                    $actor->userId,
                    false // يسمح بعزل المنتهي الصلاحية
                );
            }
            // BR-047: نقل البضاعة التالفة إلى حالة معزولة لا يمكن بيعها أبداً
            $this->inventoryService->receive(
                $d['warehouse_id'],
                $d['product_id'],
                $d['batch_id'],
                $qty,
                StockStatus::DAMAGED,
                MovementType::DAMAGE,
                'DamagedStock',
                $id,
                $no,
                'إدخال إلى مخزون التالف المعزول',
                $actor->userId
            );

            $this->repo->create([
                'damaged_id' => $id,
                'damaged_no' => $no,
                'warehouse_id' => $d['warehouse_id'],
                'product_id' => $d['product_id'],
                'batch_id' => $d['batch_id'],
                'quantity' => $qty,
                'reason' => trim($d['reason'] ?? 'تلف'),
                'source' => $d['source'] ?? 'STORAGE',
                'photos_json' => json_encode($photoPaths, JSON_UNESCAPED_UNICODE),
                'reported_by' => $actor->userId,
            ]);
            $this->audit->record($actor, 'DAMAGED_STOCK_REGISTERED', 'DamagedStock', $id, $no, null, ['qty' => $qty, 'reason' => $d['reason'] ?? '']);
            Database::commit();
            return $id;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function addPhotos(string $id, array $newPaths, UserPrincipal $actor): void
    {
        $row = $this->repo->findById($id);
        if (!$row) {
            throw new DomainException('سجل التالف غير موجود.');
        }
        $existing = json_decode($row['photos_json'] ?? '[]', true) ?: [];
        $merged = array_merge($existing, $newPaths);
        $this->repo->updatePhotos($id, json_encode($merged, JSON_UNESCAPED_UNICODE));
        $this->audit->record($actor, 'DAMAGED_PHOTOS_ADDED', 'DamagedStock', $id, $row['damaged_no']);
    }

    public function decide(string $id, string $status, string $decision, UserPrincipal $actor): void
    {
        $row = $this->repo->findById($id);
        if (!$row) {
            throw new DomainException('سجل التالف غير موجود.');
        }
        if (!in_array($status, ['DISPOSED', 'RETURNED_TO_SUPPLIER'], true)) {
            throw new DomainException('قرار التصرف النهائي غير صالح.');
        }
        $this->repo->updateDecision($id, $status, trim($decision), $actor->userId);
        $this->audit->record($actor, 'DAMAGED_DECISION', 'DamagedStock', $id, $row['damaged_no'], ['status' => $row['status']], ['status' => $status, 'decision' => $decision]);
    }
}
