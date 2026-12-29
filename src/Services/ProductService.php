<?php
// src/Services/ProductService.php (FR-085..089, FR-096)

namespace App\Services;

use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\Security\UserPrincipal;
use App\Repositories\BatchRepository;
use App\Repositories\ProductRepository;

class ProductService
{
    private $products;
    private $batches;
    private $audit;

    public function __construct()
    {
        $this->products = new ProductRepository();
        $this->batches = new BatchRepository();
        $this->audit = new AuditService();
    }

    public function search(?string $q = null): array { return $this->products->search($q); }
    public function findById(string $id): ?array { return $this->products->findById($id); }
    public function batchesForProduct(string $productId): array { return $this->batches->forProduct($productId); }
    public function allBatches(): array { return $this->batches->allWithProduct(); }
    public function nearExpiry(int $days = 90, ?string $branchId = null): array { return $this->batches->nearExpiry($days, $branchId); }

    public function create(array $d, UserPrincipal $actor): string
    {
        $code = strtoupper(trim($d['code'] ?? ''));
        $name = trim($d['name'] ?? '');
        if ($code === '' || $name === '' || (float)($d['unit_price'] ?? 0) < 0) {
            throw new DomainException('يرجى إدخال رمز الصنف واسمه وسعر الوحدة بشكل صحيح.');
        }
        $id = Uuid::v4();
        $this->products->create([
            'product_id' => $id,
            'code' => $code,
            'name' => $name,
            'unit' => trim($d['unit'] ?? 'علبة'),
            'unit_price' => (float)$d['unit_price'],
            'pack_size' => max(1, (int)($d['pack_size'] ?? 1)),
        ]);
        $this->audit->record($actor, 'PRODUCT_CREATED', 'Product', $id, $code, null, $d);
        return $id;
    }

    public function update(string $id, array $d, UserPrincipal $actor): void
    {
        $old = $this->products->findById($id);
        if (!$old) {
            throw new DomainException('الصنف غير موجود.');
        }
        $this->products->update($id, [
            'name' => trim($d['name']),
            'unit' => trim($d['unit']),
            'unit_price' => (float)$d['unit_price'],
            'pack_size' => max(1, (int)($d['pack_size'] ?? 1)),
            'active' => !empty($d['active']) ? 1 : 0,
        ]);
        $this->audit->record($actor, 'PRODUCT_UPDATED', 'Product', $id, $old['code'], ['unit_price' => $old['unit_price']], $d);
    }

    public function addBatch(string $productId, array $d, UserPrincipal $actor): string
    {
        $batchNo = trim($d['batch_no'] ?? '');
        $prodDate = $d['production_date'] ?? '';
        $expiryDate = $d['expiry_date'] ?? '';
        if ($batchNo === '' || $prodDate === '' || $expiryDate === '') {
            throw new DomainException('بيانات التشغيلة وتاريخ الإنتاج والانتهاء مطلوبة.');
        }
        if ($expiryDate <= $prodDate) {
            throw new DomainException('تاريخ انتهاء الصلاحية يجب أن يكون بعد تاريخ الإنتاج.');
        }
        $id = $this->batches->findOrCreate($productId, $batchNo, $prodDate, $expiryDate, Uuid::v4());
        $this->audit->record($actor, 'BATCH_CREATED', 'Batch', $id, $batchNo, null, $d);
        return $id;
    }
}
