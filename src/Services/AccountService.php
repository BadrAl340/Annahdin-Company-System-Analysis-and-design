<?php
// src/Services/AccountService.php - إدارة حسابات المحصلين والعملاء والتسويات الدورية (FR-133..144, BR-031..041)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\Security\UserPrincipal;
use App\Repositories\AccountRepository;
use App\Repositories\AccountSettlementRepository;
use App\Repositories\PaymentRepository;

class AccountService
{
    private $accounts;
    private $settlements;
    private $payments;
    private $audit;

    public function __construct()
    {
        $this->accounts = new AccountRepository();
        $this->settlements = new AccountSettlementRepository();
        $this->payments = new PaymentRepository();
        $this->audit = new AuditService();
    }

    public function listByType(string $type): array { return $this->accounts->listByType($type); }
    public function findById(string $id): ?array { return $this->accounts->findById($id); }
    public function listSettlements(): array { return $this->settlements->listAll(); }

    public function ensureAccount(string $type, string $ownerId): array
    {
        $acc = $this->accounts->findByOwner($type, $ownerId);
        if ($acc) {
            return $acc;
        }
        $id = Uuid::v4();
        $prefix = $type === 'COLLECTOR' ? 'COL-' : 'CUS-';
        $this->accounts->create([
            'account_id' => $id,
            'account_type' => $type,
            'owner_id' => $ownerId,
            'account_code' => $prefix . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)),
        ]);
        return $this->accounts->findById($id);
    }

    public function post(
        string $accountId,
        string $txType,
        float $debit,
        float $credit,
        string $refDocType,
        string $refDocId,
        string $refDocNo,
        string $description,
        string $userId,
        ?string $linkedCollectorAccountId = null
    ): void {
        $acc = $this->accounts->findById($accountId);
        if (!$acc) {
            throw new DomainException('الحساب غير موجود.');
        }
        $newBalance = round((float)$acc['balance'] + $debit - $credit, 2);
        $this->accounts->updateBalance($accountId, $newBalance);
        $this->accounts->postTransaction([
            'tx_id' => Uuid::v4(),
            'account_id' => $accountId,
            'linked_collector_account_id' => $linkedCollectorAccountId,
            'tx_type' => $txType,
            'debit' => round($debit, 2),
            'credit' => round($credit, 2),
            'balance_after' => $newBalance,
            'ref_doc_type' => $refDocType,
            'ref_doc_id' => $refDocId,
            'ref_doc_no' => $refDocNo,
            'description' => $description,
            'created_by' => $userId,
        ]);
    }

    public function statement(string $accountId, ?string $from = null, ?string $to = null): array
    {
        return $this->accounts->statement($accountId, $from, $to);
    }

    public function reconcileCollector(string $collectorId, string $periodStart, string $periodEnd, string $notes, UserPrincipal $actor): string
    {
        // FR-140..143: مقارنة سندات الدفع المسجلة مع كشف حساب المحصل وعرض الفروقات
        $acc = $this->ensureAccount('COLLECTOR', $collectorId);
        $bookBalance = (float)$acc['balance'];
        $recordedPayments = $this->payments->sumReceivedForCollector($collectorId, $periodStart, $periodEnd);
        $diff = round($bookBalance, 2);

        $id = Uuid::v4();
        $no = Uuid::docNo('SET');
        $this->settlements->create([
            'settlement_id' => $id,
            'settlement_no' => $no,
            'collector_account_id' => $acc['account_id'],
            'collector_id' => $collectorId,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'book_balance' => $bookBalance,
            'recorded_payments' => $recordedPayments,
            'difference' => $diff,
            'notes' => trim($notes),
        ]);
        $this->audit->record($actor, 'COLLECTOR_SETTLEMENT_CREATED', 'AccountSettlement', $id, $no, null, ['book_balance' => $bookBalance, 'recorded_payments' => $recordedPayments, 'diff' => $diff]);
        return $id;
    }

    public function approveSettlement(string $settlementId, UserPrincipal $actor): void
    {
        $s = $this->settlements->findById($settlementId);
        if (!$s || $s['status'] === 'APPROVED') {
            throw new DomainException('التسوية غير موجودة أو معتمدة مسبقاً.');
        }
        Database::beginTransaction();
        try {
            $this->settlements->approve($settlementId, $actor->userId);
            $this->audit->record($actor, 'COLLECTOR_SETTLEMENT_APPROVED', 'AccountSettlement', $settlementId, $s['settlement_no'], ['status' => 'PENDING'], ['status' => 'APPROVED']);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }
}
