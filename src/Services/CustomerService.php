<?php
// src/Services/CustomerService.php (FR-011..020, FR-047..054, BR-006..008, BR-033)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\Security\UserPrincipal;
use App\Domain\TrustStatus;
use App\Repositories\AccountRepository;
use App\Repositories\CustomerCollectorRelationRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\InvoiceRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\ReturnRepository;
use App\Repositories\TrustStatusChangeRepository;

class CustomerService
{
    private $customers;
    private $relations;
    private $trustLog;
    private $accounts;
    private $invoices;
    private $payments;
    private $returns;
    private $audit;

    public function __construct()
    {
        $this->customers = new CustomerRepository();
        $this->relations = new CustomerCollectorRelationRepository();
        $this->trustLog = new TrustStatusChangeRepository();
        $this->accounts = new AccountRepository();
        $this->invoices = new InvoiceRepository();
        $this->payments = new PaymentRepository();
        $this->returns = new ReturnRepository();
        $this->audit = new AuditService();
    }

    public function search(?string $q = null, ?string $type = null): array { return $this->customers->search($q, $type); }
    public function findById(string $id): ?array { return $this->customers->findById($id); }

    public function register(array $d, UserPrincipal $actor): string
    {
        $name = trim($d['name'] ?? '');
        $code = trim($d['code'] ?? '') ?: ('CUS-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)));
        if ($name === '' || empty($d['type']) || empty($d['region_id'])) {
            throw new DomainException('يرجى إدخال اسم العميل وتصنيفه والمنطقة.');
        }

        $id = Uuid::v4();
        Database::beginTransaction();
        try {
            $this->customers->create([
                'customer_id' => $id,
                'code' => $code,
                'name' => $name,
                'type' => $d['type'],
                'region_id' => $d['region_id'],
                'address' => trim($d['address'] ?? ''),
                'phone' => trim($d['phone'] ?? ''),
                'trust_status' => TrustStatus::TRUSTED,
            ]);
            // إنشاء حساب مالي مستقل للعميل تلقائياً
            $this->accounts->create([
                'account_id' => Uuid::v4(),
                'account_type' => 'CUSTOMER',
                'owner_id' => $id,
                'account_code' => 'ACC-' . $code,
            ]);
            if (!empty($d['collector_id'])) {
                $this->relations->link([
                    'relation_id' => Uuid::v4(),
                    'customer_id' => $id,
                    'collector_id' => $d['collector_id'],
                    'valid_from' => date('Y-m-d'),
                    'notes' => 'ربط أولي عند التسجيل',
                ]);
            }
            $this->audit->record($actor, 'CUSTOMER_CREATED', 'Customer', $id, $code, null, $d);
            Database::commit();
            return $id;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function update(string $id, array $d, UserPrincipal $actor): void
    {
        $old = $this->customers->findById($id);
        if (!$old) {
            throw new DomainException('العميل غير موجود.');
        }
        $this->customers->update($id, [
            'name' => trim($d['name']),
            'type' => $d['type'],
            'region_id' => $d['region_id'],
            'address' => trim($d['address'] ?? ''),
            'phone' => trim($d['phone'] ?? ''),
            'status' => $d['status'] ?? 'ACTIVE',
        ]);
        $this->audit->record($actor, 'CUSTOMER_UPDATED', 'Customer', $id, $old['code'], ['name' => $old['name'], 'phone' => $old['phone']], $d);
    }

    public function changeTrust(string $customerId, string $newStatus, string $reason, UserPrincipal $actor): void
    {
        // FR-051 / BR-006..008: توثيق تغيير الموثوقية مع السبب والمستخدم والتاريخ؛ المديونية وحدها لا تغيّرها تلقائياً
        $customer = $this->customers->findById($customerId);
        if (!$customer) {
            throw new DomainException('العميل غير موجود.');
        }
        if (!in_array($newStatus, [TrustStatus::TRUSTED, TrustStatus::UNTRUSTED], true)) {
            throw new DomainException('حالة الموثوقية غير صالحة.');
        }
        if (trim($reason) === '') {
            throw new DomainException('يجب تسجيل سبب تغيير موثوقية العميل.');
        }

        Database::beginTransaction();
        try {
            $oldStatus = $customer['trust_status'];
            $this->customers->updateTrust($customerId, $newStatus);
            $this->trustLog->record([
                'change_id' => Uuid::v4(),
                'customer_id' => $customerId,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'reason' => trim($reason),
                'changed_by_employee_id' => $actor->employeeId,
                'changed_by_user_id' => $actor->userId,
            ]);
            $this->audit->record($actor, 'CUSTOMER_TRUST_CHANGED', 'Customer', $customerId, $customer['code'], ['trust_status' => $oldStatus], ['trust_status' => $newStatus, 'reason' => $reason]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function linkCollector(string $customerId, string $collectorId, string $notes, UserPrincipal $actor): void
    {
        // BR-033: يدعم ارتباط العميل بأكثر من محصل
        $this->relations->link([
            'relation_id' => Uuid::v4(),
            'customer_id' => $customerId,
            'collector_id' => $collectorId,
            'valid_from' => date('Y-m-d'),
            'notes' => trim($notes),
        ]);
        $this->audit->record($actor, 'CUSTOMER_COLLECTOR_LINKED', 'Customer', $customerId, $customerId, null, ['collector_id' => $collectorId]);
    }

    public function closeCollectorLink(string $relationId, UserPrincipal $actor): void
    {
        $this->relations->close($relationId, date('Y-m-d'));
        $this->audit->record($actor, 'CUSTOMER_COLLECTOR_CLOSED', 'CustomerCollectorRelation', $relationId, $relationId);
    }

    public function getHistory(string $customerId): array
    {
        return [
            'customer' => $this->customers->findById($customerId),
            'relations' => $this->relations->forCustomer($customerId),
            'trust_changes' => $this->trustLog->forCustomer($customerId),
            'invoices' => $this->invoices->listFiltered(['customer_id' => $customerId]),
            'payments' => $this->payments->listFiltered(['customer_id' => $customerId]),
            'warnings' => $this->warnings($customerId),
        ];
    }

    public function warnings(string $customerId): array
    {
        // FR-054: عرض تحذير عند وجود مديونية قائمة أو تأخر سابق (دون تغيير الموثوقية آلياً FR-053)
        $cust = $this->customers->findById($customerId);
        $warnings = [];
        if (!$cust) {
            return $warnings;
        }
        if ($cust['trust_status'] === TrustStatus::UNTRUSTED) {
            $warnings[] = 'هذا العميل مصنّف حالياً كـ (غير موثوق).';
        }
        if ((float)$cust['account_balance'] > 0) {
            $warnings[] = 'يوجد رصيد مديونية قائم بقيمة: ' . number_format((float)$cust['account_balance'], 2);
        }
        return $warnings;
    }
}
