<?php
// src/Services/ReportService.php - جميع التقارير وتصدير CSV/Excel وإرسال تقارير الإدارة العامة (FR-191..197, FR-207..223)

namespace App\Services;

use App\Config\Database;
use App\Core\Uuid;
use App\Domain\Security\UserPrincipal;
use App\Domain\Services\LocalHqIntegrationAdapter;
use App\Repositories\HqReportSubmissionRepository;
use PDO;

class ReportService
{
    /** @var PDO */
    private $db;
    private $submissions;
    private $hqPort;
    private $audit;

    public function __construct()
    {
        $this->db = Database::connection();
        $this->submissions = new HqReportSubmissionRepository();
        $this->hqPort = new LocalHqIntegrationAdapter();
        $this->audit = new AuditService();
    }

    public function dashboardStats(UserPrincipal $user): array
    {
        $branchCond = $user->isHq() ? '' : ' AND branch_id = ' . $this->db->quote((string)$user->branchId);
        return [
            'pending_orders' => (int)$this->db->query("SELECT COUNT(*) FROM customer_orders WHERE status IN ('SUBMITTED','UNDER_REVIEW'){$branchCond}")->fetchColumn(),
            'approved_unbilled' => (int)$this->db->query("SELECT COUNT(*) FROM customer_orders WHERE status = 'APPROVED'{$branchCond}")->fetchColumn(),
            'invoices_total' => (float)$this->db->query("SELECT COALESCE(SUM(total_amount),0) FROM invoices WHERE status != 'CANCELLED'{$branchCond}")->fetchColumn(),
            'unpaid_total' => (float)$this->db->query("SELECT COALESCE(SUM(remaining_amount),0) FROM invoices WHERE status != 'CANCELLED'{$branchCond}")->fetchColumn(),
            'overdue_custodies' => (int)$this->db->query("SELECT COUNT(*) FROM collector_custodies cc JOIN invoices i ON i.invoice_id = cc.invoice_id WHERE cc.status = 'IN_CUSTODY' AND cc.proof_deadline < NOW()" . ($user->isHq() ? '' : ' AND i.branch_id = ' . $this->db->quote((string)$user->branchId)))->fetchColumn(),
            'active_custodies' => (int)$this->db->query("SELECT COUNT(*) FROM collector_custodies cc JOIN invoices i ON i.invoice_id = cc.invoice_id WHERE cc.status = 'IN_CUSTODY'" . ($user->isHq() ? '' : ' AND i.branch_id = ' . $this->db->quote((string)$user->branchId)))->fetchColumn(),
            'near_expiry' => (int)$this->db->query("SELECT COUNT(*) FROM inventory i JOIN batches b ON b.batch_id = i.batch_id JOIN warehouses w ON w.warehouse_id = i.warehouse_id WHERE i.status = 'AVAILABLE' AND i.quantity > 0 AND b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)" . ($user->isHq() ? '' : ' AND w.branch_id = ' . $this->db->quote((string)$user->branchId)))->fetchColumn(),
            'pending_returns' => (int)$this->db->query("SELECT COUNT(*) FROM returns WHERE status IN ('REQUESTED','HANDED_TO_WAREHOUSE','INSPECTED')")->fetchColumn(),
            'pending_supply' => (int)$this->db->query("SELECT COUNT(*) FROM supply_requests WHERE status IN ('WITH_BRANCH_MANAGER','SENT_TO_HQ'){$branchCond}")->fetchColumn(),
            'due_bonus' => (float)$this->db->query("SELECT COALESCE(SUM(amount - adjusted_amount),0) FROM doctor_bonuses WHERE status IN ('ACCRUED','ADJUSTED')")->fetchColumn(),
        ];
    }

    public function build(string $type, array $filter, UserPrincipal $user): array
    {
        $from = !empty($filter['from']) ? $filter['from'] : date('Y-m-01');
        $to = !empty($filter['to']) ? $filter['to'] : date('Y-m-d');
        $branchId = $user->isHq() ? ($filter['branch_id'] ?? null) : $user->branchId;

        switch ($type) {
            case 'sales':
                $sql = "SELECT i.invoice_no AS 'رقم الفاتورة', DATE(i.issued_at) AS 'التاريخ', c.name AS 'العميل',
                               rep.full_name AS 'المندوب', col.full_name AS 'المحصل',
                               i.total_amount AS 'الإجمالي', i.paid_amount AS 'المدفوع', i.remaining_amount AS 'المتبقي', i.status AS 'الحالة'
                        FROM invoices i
                        JOIN customers c ON c.customer_id = i.customer_id
                        JOIN employees rep ON rep.employee_id = i.sales_rep_id
                        JOIN employees col ON col.employee_id = i.collector_id
                        WHERE i.status != 'CANCELLED' AND DATE(i.issued_at) BETWEEN ? AND ?" . ($branchId ? " AND i.branch_id = ?" : "") . " ORDER BY i.issued_at DESC";
                return ['title' => 'تقرير المبيعات والفواتير (FR-207)', 'rows' => $this->query($sql, $branchId ? [$from, $to, $branchId] : [$from, $to])];

            case 'by_rep':
                $sql = "SELECT e.full_name AS 'المندوب', COUNT(i.invoice_id) AS 'عدد الفواتير',
                               COALESCE(SUM(i.total_amount),0) AS 'إجمالي المبيعات', COALESCE(SUM(i.paid_amount),0) AS 'المحصل'
                        FROM employees e
                        LEFT JOIN invoices i ON i.sales_rep_id = e.employee_id AND i.status != 'CANCELLED' AND DATE(i.issued_at) BETWEEN ? AND ?
                        WHERE e.employee_role = 'SALES_REP'" . ($branchId ? " AND e.branch_id = ?" : "") . " GROUP BY e.employee_id";
                return ['title' => 'تقرير مبيعات المناديب (FR-208)', 'rows' => $this->query($sql, $branchId ? [$from, $to, $branchId] : [$from, $to])];

            case 'free_goods':
                $sql = "SELECT i.invoice_no AS 'الفاتورة', DATE(i.issued_at) AS 'التاريخ', c.name AS 'العميل',
                               p.name AS 'الصنف', ii.paid_quantity AS 'الكمية المباعة', ii.free_quantity AS 'البضاعة الإضافية (30%)'
                        FROM invoice_items ii
                        JOIN invoices i ON i.invoice_id = ii.invoice_id
                        JOIN customers c ON c.customer_id = i.customer_id
                        JOIN products p ON p.product_id = ii.product_id
                        WHERE i.status != 'CANCELLED' AND DATE(i.issued_at) BETWEEN ? AND ?" . ($branchId ? " AND i.branch_id = ?" : "");
                return ['title' => 'تقرير البضاعة الإضافية المجانية (FR-215)', 'rows' => $this->query($sql, $branchId ? [$from, $to, $branchId] : [$from, $to])];

            case 'bonuses':
                $sql = "SELECT db.bonus_no AS 'رقم المستند', d.name AS 'الدكتور', i.invoice_no AS 'الفاتورة',
                               db.calculation_base AS 'أساس الاحتساب', db.rate AS 'النسبة', db.amount AS 'المبلغ',
                               db.adjusted_amount AS 'تعديل مرتجع', db.status AS 'الحالة'
                        FROM doctor_bonuses db
                        JOIN doctors d ON d.doctor_id = db.doctor_id
                        JOIN invoices i ON i.invoice_id = db.invoice_id
                        WHERE DATE(db.issued_at) BETWEEN ? AND ? ORDER BY db.issued_at DESC";
                return ['title' => 'تقرير البونص النقدي للدكاترة (FR-214)', 'rows' => $this->query($sql, [$from, $to])];

            case 'unpaid':
                $sql = "SELECT i.invoice_no AS 'الفاتورة', DATE(i.issued_at) AS 'التاريخ', c.name AS 'العميل',
                               col.full_name AS 'المحصل', i.total_amount AS 'الإجمالي', i.paid_amount AS 'المدفوع', i.remaining_amount AS 'المتبقي'
                        FROM invoices i
                        JOIN customers c ON c.customer_id = i.customer_id
                        JOIN employees col ON col.employee_id = i.collector_id
                        WHERE i.status != 'CANCELLED' AND i.remaining_amount > 0" . ($branchId ? " AND i.branch_id = ?" : "") . " ORDER BY i.remaining_amount DESC";
                return ['title' => 'تقرير الفواتير غير المسددة والجزئية (FR-212)', 'rows' => $this->query($sql, $branchId ? [$branchId] : [])];

            case 'multi_alloc':
                $sql = "SELECT p.receipt_no AS 'سند القبض', DATE(p.paid_at) AS 'التاريخ', c.name AS 'العميل',
                               p.amount AS 'مبلغ الدفعة', COUNT(pa.allocation_id) AS 'عدد الفواتير', p.allocated_amount AS 'الموزع', p.unallocated_amount AS 'رصيد غير موزع'
                        FROM payments p
                        JOIN customers c ON c.customer_id = p.customer_id
                        JOIN payment_allocations pa ON pa.payment_id = p.payment_id
                        GROUP BY p.payment_id HAVING COUNT(pa.allocation_id) >= 2";
                return ['title' => 'تقرير الدفعات الموزعة على عدة فواتير (FR-213)', 'rows' => $this->query($sql)];

            case 'overdue_custody':
                $sql = "SELECT cc.custody_no AS 'رقم العهدة', i.invoice_no AS 'الفاتورة', c.name AS 'العميل',
                               col.full_name AS 'المحصل', cc.issued_at AS 'تاريخ الإخراج', cc.proof_deadline AS 'آخر موعد',
                               DATEDIFF(NOW(), cc.proof_deadline) AS 'أيام التأخير'
                        FROM collector_custodies cc
                        JOIN invoices i ON i.invoice_id = cc.invoice_id
                        JOIN customers c ON c.customer_id = i.customer_id
                        JOIN employees col ON col.employee_id = cc.collector_id
                        WHERE cc.status = 'IN_CUSTODY' AND cc.proof_deadline < NOW()" . ($branchId ? " AND i.branch_id = ?" : "");
                return ['title' => 'تقرير الفواتير المتجاوزة لمهلة اليومين (FR-217/218)', 'rows' => $this->query($sql, $branchId ? [$branchId] : [])];

            case 'inventory':
                $sql = "SELECT br.name AS 'الفرع', w.name AS 'المخزن', p.code AS 'الرمز', p.name AS 'الصنف',
                               b.batch_no AS 'التشغيلة', b.expiry_date AS 'انتهاء الصلاحية', i.status AS 'الحالة', i.quantity AS 'الكمية'
                        FROM inventory i
                        JOIN warehouses w ON w.warehouse_id = i.warehouse_id
                        JOIN branches br ON br.branch_id = w.branch_id
                        JOIN products p ON p.product_id = i.product_id
                        JOIN batches b ON b.batch_id = i.batch_id
                        WHERE i.quantity > 0" . ($branchId ? " AND w.branch_id = ?" : "") . " ORDER BY br.code, p.name, b.expiry_date";
                return ['title' => 'تقرير المخزون والتشغيلات والصلاحية (FR-216)', 'rows' => $this->query($sql, $branchId ? [$branchId] : [])];

            case 'returns':
                $sql = "SELECT r.return_no AS 'رقم المرتجع', i.invoice_no AS 'الفاتورة الأصلية', c.name AS 'العميل',
                               r.status AS 'الحالة', COALESCE(rs.total_value, 0) AS 'القيمة المسوّاة', r.reason AS 'السبب'
                        FROM returns r
                        JOIN invoices i ON i.invoice_id = r.invoice_id
                        JOIN customers c ON c.customer_id = r.customer_id
                        LEFT JOIN return_settlements rs ON rs.return_id = r.return_id
                        WHERE DATE(r.requested_at) BETWEEN ? AND ? ORDER BY r.requested_at DESC";
                return ['title' => 'تقرير المرتجعات وقيمتها المالية (FR-219)', 'rows' => $this->query($sql, [$from, $to])];

            case 'damaged':
                $sql = "SELECT ds.damaged_no AS 'رقم السجل', p.name AS 'الصنف', b.batch_no AS 'التشغيلة',
                               ds.quantity AS 'الكمية', ds.source AS 'المصدر', ds.status AS 'الحالة', ds.reason AS 'السبب'
                        FROM damaged_stock ds
                        JOIN products p ON p.product_id = ds.product_id
                        JOIN batches b ON b.batch_id = ds.batch_id
                        JOIN warehouses w ON w.warehouse_id = ds.warehouse_id
                        WHERE DATE(ds.created_at) BETWEEN ? AND ?" . ($branchId ? " AND w.branch_id = ?" : "");
                return ['title' => 'تقرير البضاعة التالفة (FR-220)', 'rows' => $this->query($sql, $branchId ? [$from, $to, $branchId] : [$from, $to])];

            case 'customer_balances':
                $sql = "SELECT c.code AS 'الرمز', c.name AS 'العميل', c.trust_status AS 'الموثوقية', a.balance AS 'الرصيد المستحق'
                        FROM accounts a JOIN customers c ON c.customer_id = a.owner_id
                        WHERE a.account_type = 'CUSTOMER' ORDER BY a.balance DESC";
                return ['title' => 'تقرير أرصدة العملاء (FR-210)', 'rows' => $this->query($sql)];

            case 'collector_balances':
                $sql = "SELECT e.full_name AS 'المحصل', b.name AS 'الفرع', a.account_code AS 'رقم الحساب', a.balance AS 'الرصيد'
                        FROM accounts a JOIN employees e ON e.employee_id = a.owner_id JOIN branches b ON b.branch_id = e.branch_id
                        WHERE a.account_type = 'COLLECTOR'" . ($branchId ? " AND e.branch_id = ?" : "") . " ORDER BY a.balance DESC";
                return ['title' => 'تقرير أرصدة المحصلين (FR-211)', 'rows' => $this->query($sql, $branchId ? [$branchId] : [])];

            default:
                return ['title' => 'تقرير المبيعات', 'rows' => []];
        }
    }

    public function listSubmissions(?string $branchId = null): array
    {
        return $this->submissions->listAll($branchId);
    }

    public function sendToHq(string $reportType, string $from, string $to, string $notes, array $attachments, UserPrincipal $actor): string
    {
        // FR-191..197: إعداد وحفظ نسخة إلكترونية من التقرير المرسل للإدارة العامة
        $data = $this->build($reportType === 'DAMAGED' ? 'damaged' : ($reportType === 'SHORTAGE' ? 'inventory' : 'sales'), ['from' => $from, 'to' => $to], $actor);
        $subId = Uuid::v4();
        $payload = [
            'submission_id' => $subId,
            'branch_id' => $actor->branchId,
            'branch_manager_id' => $actor->employeeId,
            'report_type' => $reportType,
            'period_start' => $from,
            'period_end' => $to,
            'recipient' => 'الإدارة العامة',
            'delivery_status' => 'SENT',
            'attachments_json' => json_encode($attachments, JSON_UNESCAPED_UNICODE),
            'report_payload_json' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'notes' => trim($notes),
        ];
        $this->hqPort->sendReport($payload);
        $this->submissions->create($payload);
        $this->audit->record($actor, 'HQ_REPORT_SENT', 'HqReportSubmission', $subId, $reportType, null, ['from' => $from, 'to' => $to]);
        return $subId;
    }

    private function query(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
