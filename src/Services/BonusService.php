<?php
// src/Services/BonusService.php - إدارة البونص النقدي للدكاترة 10% (FR-067..076, BR-014..017, OPEN-20)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\Security\UserPrincipal;
use App\Domain\Services\BonusCalculator;
use App\Repositories\BonusPaymentRepository;
use App\Repositories\DoctorBonusRepository;
use App\Repositories\DoctorRepository;

class BonusService
{
    private $doctors;
    private $bonuses;
    private $payments;
    private $settings;
    private $audit;

    public function __construct()
    {
        $this->doctors = new DoctorRepository();
        $this->bonuses = new DoctorBonusRepository();
        $this->payments = new BonusPaymentRepository();
        $this->settings = new SettingsService();
        $this->audit = new AuditService();
    }

    public function listDoctors(): array { return $this->doctors->listAll(); }
    public function listBonuses(array $filter = []): array { return $this->bonuses->listFiltered($filter); }
    public function listPayments(): array { return $this->payments->listAll(); }

    public function createDoctor(array $d, UserPrincipal $actor): string
    {
        if (trim($d['name'] ?? '') === '') {
            throw new DomainException('اسم الدكتور مطلوب.');
        }
        $id = Uuid::v4();
        $this->doctors->create([
            'doctor_id' => $id,
            'name' => trim($d['name']),
            'specialty' => trim($d['specialty'] ?? ''),
            'phone' => trim($d['phone'] ?? ''),
            'sales_rep_id' => !empty($d['sales_rep_id']) ? $d['sales_rep_id'] : null,
        ]);
        $this->audit->record($actor, 'DOCTOR_CREATED', 'Doctor', $id, $d['name'], null, $d);
        return $id;
    }

    public function issueForInvoice(array $invoice, UserPrincipal $actor): ?string
    {
        if (empty($invoice['doctor_id'])) {
            return null;
        }
        if ($this->bonuses->findByInvoiceId($invoice['invoice_id'])) {
            return null; // منع التكرار لنفس الفاتورة
        }
        $rate = (float)$this->settings->get('doctor_bonus_rate', 0.10);
        $baseMode = (string)$this->settings->get('bonus_base', 'BEFORE_DISCOUNT');
        $calc = new BonusCalculator($rate, $baseMode);

        $base = $calc->calculateBase((float)$invoice['subtotal'], (float)($invoice['discount_total'] ?? 0));
        $amount = $calc->calculateAmount($base);
        if ($amount <= 0) {
            return null;
        }

        $bonusId = Uuid::v4();
        $bonusNo = Uuid::docNo('BON');
        $this->bonuses->create([
            'bonus_id' => $bonusId,
            'bonus_no' => $bonusNo,
            'invoice_id' => $invoice['invoice_id'],
            'doctor_id' => $invoice['doctor_id'],
            'sales_rep_id' => $invoice['sales_rep_id'] ?? null,
            'calculation_base' => $base,
            'rate' => $rate,
            'amount' => $amount,
            'notes' => 'استحقاق بونص تلقائي مع الفاتورة ' . $invoice['invoice_no'],
        ]);
        $this->audit->record($actor, 'DOCTOR_BONUS_ACCRUED', 'DoctorBonus', $bonusId, $bonusNo, null, ['invoice_no' => $invoice['invoice_no'], 'amount' => $amount]);
        return $bonusId;
    }

    public function adjustForReturn(string $invoiceId, float $returnPaidValue, string $returnNo, UserPrincipal $actor): void
    {
        if ($this->settings->get('adjust_bonus_on_return', '1') !== '1') {
            return;
        }
        $bonus = $this->bonuses->findByInvoiceId($invoiceId);
        if (!$bonus) {
            return;
        }
        $adj = round($returnPaidValue * (float)$bonus['rate'], 2);
        if ($adj <= 0) {
            return;
        }
        $this->bonuses->adjust($bonus['bonus_id'], $adj, "تعديل بسبب مرتجع {$returnNo} (-{$adj})");
        $this->audit->record($actor, 'DOCTOR_BONUS_ADJUSTED', 'DoctorBonus', $bonus['bonus_id'], $bonus['bonus_no'], ['amount' => $bonus['amount']], ['adjusted_by' => $adj, 'return_no' => $returnNo]);
    }

    public function payPeriod(string $doctorId, string $period, string $periodStart, string $periodEnd, string $notes, UserPrincipal $actor): string
    {
        // FR-075: منع صرف الاستحقاق نفسه مرتين
        $unpaid = $this->bonuses->unpaidForDoctor($doctorId, $periodStart, $periodEnd);
        if (empty($unpaid)) {
            throw new DomainException('لا توجد استحقاقات بونص غير مصروفة لهذا الدكتور خلال الفترة المحددة.');
        }

        $total = 0.0;
        foreach ($unpaid as $b) {
            $net = max(0.0, (float)$b['amount'] - (float)$b['adjusted_amount']);
            $total += $net;
        }
        $total = round($total, 2);

        $paymentId = Uuid::v4();
        $paymentNo = Uuid::docNo('BPY');

        Database::beginTransaction();
        try {
            $this->payments->create([
                'bonus_payment_id' => $paymentId,
                'payment_no' => $paymentNo,
                'doctor_id' => $doctorId,
                'period' => $period,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'amount_paid' => $total,
                'approved_by' => $actor->userId,
                'notes' => trim($notes),
            ]);
            foreach ($unpaid as $b) {
                $this->bonuses->markPaid($b['bonus_id'], $paymentId);
            }
            $this->audit->record($actor, 'BONUS_PAID', 'BonusPayment', $paymentId, $paymentNo, null, ['doctor_id' => $doctorId, 'amount_paid' => $total, 'count' => count($unpaid)]);
            Database::commit();
            return $paymentId;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }
}
