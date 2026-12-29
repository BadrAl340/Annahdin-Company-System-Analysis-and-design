<?php
// src/Repositories/SalesRepositories.php - مستودعات الأطراف والعملاء والطلبات والفواتير والبونص (Page 7)

namespace App\Repositories;

class BranchRepository extends BaseRepository
{
    public function listAll(): array
    {
        return $this->fetchAll("SELECT * FROM branches ORDER BY is_hq ASC, code ASC");
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne("SELECT * FROM branches WHERE branch_id = ?", [$id]);
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO branches (branch_id, code, name, address, phone, is_hq) VALUES (?, ?, ?, ?, ?, ?)",
            [$d['branch_id'], $d['code'], $d['name'], $d['address'] ?? null, $d['phone'] ?? null, $d['is_hq'] ?? 0]
        );
    }
}

class RegionRepository extends BaseRepository
{
    public function listAll(): array
    {
        return $this->fetchAll("SELECT * FROM regions ORDER BY name");
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO regions (region_id, name, description) VALUES (?, ?, ?)",
            [$d['region_id'], $d['name'], $d['description'] ?? null]
        );
    }
}

class EmployeeRepository extends BaseRepository
{
    public function listAll(?string $role = null, ?string $branchId = null): array
    {
        $where = ['1=1'];
        $params = [];
        if ($role) {
            $where[] = 'e.employee_role = ?';
            $params[] = $role;
        }
        if ($branchId) {
            $where[] = 'e.branch_id = ?';
            $params[] = $branchId;
        }
        return $this->fetchAll(
            "SELECT e.*, b.name AS branch_name, u.username,
                    GROUP_CONCAT(DISTINCT r.name SEPARATOR '، ') AS region_names
             FROM employees e
             JOIN branches b ON b.branch_id = e.branch_id
             LEFT JOIN user_accounts u ON u.employee_id = e.employee_id
             LEFT JOIN employee_regions er ON er.employee_id = e.employee_id
             LEFT JOIN regions r ON r.region_id = er.region_id
             WHERE " . implode(' AND ', $where) . "
             GROUP BY e.employee_id
             ORDER BY e.full_name",
            $params
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne(
            "SELECT e.*, b.name AS branch_name FROM employees e JOIN branches b ON b.branch_id = e.branch_id WHERE e.employee_id = ?",
            [$id]
        );
    }

    public function findActiveByRole(string $role): array
    {
        return $this->fetchAll(
            "SELECT e.*, b.name AS branch_name FROM employees e JOIN branches b ON b.branch_id = e.branch_id
             WHERE e.employee_role = ? AND e.status = 'ACTIVE' ORDER BY e.full_name",
            [$role]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO employees (employee_id, branch_id, full_name, phone, job_title, employee_role, status) VALUES (?, ?, ?, ?, ?, ?, 'ACTIVE')",
            [$d['employee_id'], $d['branch_id'], $d['full_name'], $d['phone'] ?? null, $d['job_title'], $d['employee_role']]
        );
    }

    public function updateStatus(string $id, string $status): void
    {
        $this->execute("UPDATE employees SET status = ?, updated_at = NOW() WHERE employee_id = ?", [$status, $id]);
    }

    public function assignRegions(string $employeeId, array $regionIds): void
    {
        $this->execute("DELETE FROM employee_regions WHERE employee_id = ?", [$employeeId]);
        foreach ($regionIds as $rid) {
            if ($rid) {
                $this->execute("INSERT IGNORE INTO employee_regions (employee_id, region_id) VALUES (?, ?)", [$employeeId, $rid]);
            }
        }
    }
}

class CustomerRepository extends BaseRepository
{
    public function search(?string $q = null, ?string $type = null): array
    {
        $where = ['1=1'];
        $params = [];
        if ($q !== null && trim($q) !== '') {
            $where[] = '(c.name LIKE ? OR c.code LIKE ? OR c.phone LIKE ?)';
            $like = '%' . trim($q) . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($type) {
            $where[] = 'c.type = ?';
            $params[] = $type;
        }
        return $this->fetchAll(
            "SELECT c.*, r.name AS region_name,
                    COALESCE(a.balance, 0) AS account_balance,
                    (SELECT COUNT(*) FROM customer_collector_relations ccr WHERE ccr.customer_id = c.customer_id AND ccr.active = 1) AS active_collectors
             FROM customers c
             JOIN regions r ON r.region_id = c.region_id
             LEFT JOIN accounts a ON a.account_type = 'CUSTOMER' AND a.owner_id = c.customer_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY c.name",
            $params
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne(
            "SELECT c.*, r.name AS region_name, COALESCE(a.balance, 0) AS account_balance, a.account_id
             FROM customers c
             JOIN regions r ON r.region_id = c.region_id
             LEFT JOIN accounts a ON a.account_type = 'CUSTOMER' AND a.owner_id = c.customer_id
             WHERE c.customer_id = ?",
            [$id]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO customers (customer_id, code, name, type, region_id, address, phone, trust_status, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVE')",
            [$d['customer_id'], $d['code'], $d['name'], $d['type'], $d['region_id'], $d['address'] ?? null, $d['phone'] ?? null, $d['trust_status'] ?? 'TRUSTED']
        );
    }

    public function update(string $id, array $d): void
    {
        $this->execute(
            "UPDATE customers SET name = ?, type = ?, region_id = ?, address = ?, phone = ?, status = ?, updated_at = NOW() WHERE customer_id = ?",
            [$d['name'], $d['type'], $d['region_id'], $d['address'] ?? null, $d['phone'] ?? null, $d['status'] ?? 'ACTIVE', $id]
        );
    }

    public function updateTrust(string $id, string $status): void
    {
        $this->execute("UPDATE customers SET trust_status = ?, updated_at = NOW() WHERE customer_id = ?", [$status, $id]);
    }
}

class CustomerCollectorRelationRepository extends BaseRepository
{
    public function forCustomer(string $customerId): array
    {
        return $this->fetchAll(
            "SELECT ccr.*, e.full_name AS collector_name, e.phone AS collector_phone
             FROM customer_collector_relations ccr
             JOIN employees e ON e.employee_id = ccr.collector_id
             WHERE ccr.customer_id = ?
             ORDER BY ccr.active DESC, ccr.valid_from DESC",
            [$customerId]
        );
    }

    public function link(array $d): void
    {
        $this->execute(
            "INSERT INTO customer_collector_relations (relation_id, customer_id, collector_id, valid_from, active, notes)
             VALUES (?, ?, ?, ?, 1, ?)",
            [$d['relation_id'], $d['customer_id'], $d['collector_id'], $d['valid_from'], $d['notes'] ?? null]
        );
    }

    public function close(string $relationId, string $validTo): void
    {
        $this->execute(
            "UPDATE customer_collector_relations SET active = 0, valid_to = ? WHERE relation_id = ?",
            [$validTo, $relationId]
        );
    }
}

class TrustStatusChangeRepository extends BaseRepository
{
    public function forCustomer(string $customerId): array
    {
        return $this->fetchAll(
            "SELECT t.*, e.full_name AS employee_name, u.username
             FROM trust_status_changes t
             LEFT JOIN employees e ON e.employee_id = t.changed_by_employee_id
             LEFT JOIN user_accounts u ON u.user_id = t.changed_by_user_id
             WHERE t.customer_id = ?
             ORDER BY t.changed_at DESC",
            [$customerId]
        );
    }

    public function record(array $d): void
    {
        $this->execute(
            "INSERT INTO trust_status_changes (change_id, customer_id, old_status, new_status, reason, changed_by_employee_id, changed_by_user_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$d['change_id'], $d['customer_id'], $d['old_status'], $d['new_status'], $d['reason'], $d['changed_by_employee_id'], $d['changed_by_user_id']]
        );
    }
}

class CustomerOrderRepository extends BaseRepository
{
    public function listFiltered(array $filter = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filter['status'])) { $where[] = 'o.status = ?'; $params[] = $filter['status']; }
        if (!empty($filter['sales_rep_id'])) { $where[] = 'o.sales_rep_id = ?'; $params[] = $filter['sales_rep_id']; }
        if (!empty($filter['collector_id'])) { $where[] = 'o.collector_id = ?'; $params[] = $filter['collector_id']; }
        if (!empty($filter['branch_id'])) { $where[] = 'o.branch_id = ?'; $params[] = $filter['branch_id']; }
        if (!empty($filter['customer_id'])) { $where[] = 'o.customer_id = ?'; $params[] = $filter['customer_id']; }
        if (!empty($filter['statuses']) && is_array($filter['statuses'])) {
            $ph = implode(',', array_fill(0, count($filter['statuses']), '?'));
            $where[] = "o.status IN ({$ph})";
            foreach ($filter['statuses'] as $s) { $params[] = $s; }
        }
        return $this->fetchAll(
            "SELECT o.*, c.name AS customer_name, c.trust_status,
                    rep.full_name AS rep_name, col.full_name AS collector_name,
                    d.name AS doctor_name, inv.invoice_id, inv.invoice_no
             FROM customer_orders o
             JOIN customers c ON c.customer_id = o.customer_id
             JOIN employees rep ON rep.employee_id = o.sales_rep_id
             JOIN employees col ON col.employee_id = o.collector_id
             LEFT JOIN doctors d ON d.doctor_id = o.doctor_id
             LEFT JOIN invoices inv ON inv.order_id = o.order_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY o.created_at DESC",
            $params
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne(
            "SELECT o.*, c.name AS customer_name, c.code AS customer_code, c.trust_status, c.type AS customer_type,
                    rep.full_name AS rep_name, col.full_name AS collector_name,
                    d.name AS doctor_name, b.name AS branch_name,
                    orig.order_no AS reissued_from_order_no,
                    inv.invoice_id, inv.invoice_no
             FROM customer_orders o
             JOIN customers c ON c.customer_id = o.customer_id
             JOIN employees rep ON rep.employee_id = o.sales_rep_id
             JOIN employees col ON col.employee_id = o.collector_id
             JOIN branches b ON b.branch_id = o.branch_id
             LEFT JOIN doctors d ON d.doctor_id = o.doctor_id
             LEFT JOIN customer_orders orig ON orig.order_id = o.reissued_from_order_id
             LEFT JOIN invoices inv ON inv.order_id = o.order_id
             WHERE o.order_id = ?",
            [$id]
        );
    }

    public function getItems(string $orderId): array
    {
        return $this->fetchAll(
            "SELECT oi.*, p.code AS product_code, p.name AS product_name, p.unit, p.pack_size
             FROM order_items oi
             JOIN products p ON p.product_id = oi.product_id
             WHERE oi.order_id = ?",
            [$orderId]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO customer_orders (order_id, order_no, branch_id, customer_id, sales_rep_id, collector_id, doctor_id, reissued_from_order_id, status, estimated_total, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $d['order_id'], $d['order_no'], $d['branch_id'], $d['customer_id'],
                $d['sales_rep_id'], $d['collector_id'], $d['doctor_id'] ?? null,
                $d['reissued_from_order_id'] ?? null, $d['status'] ?? 'DRAFT',
                $d['estimated_total'] ?? 0, $d['notes'] ?? null,
            ]
        );
    }

    public function addItem(array $item): void
    {
        $this->execute(
            "INSERT INTO order_items (order_item_id, order_id, product_id, requested_qty, unit_price, estimated_free_qty)
             VALUES (?, ?, ?, ?, ?, ?)",
            [$item['order_item_id'], $item['order_id'], $item['product_id'], $item['requested_qty'], $item['unit_price'], $item['estimated_free_qty']]
        );
    }

    public function removeItem(string $orderId, string $itemId): void
    {
        $this->execute("DELETE FROM order_items WHERE order_id = ? AND order_item_id = ?", [$orderId, $itemId]);
    }

    public function updateTotal(string $orderId, float $total): void
    {
        $this->execute("UPDATE customer_orders SET estimated_total = ? WHERE order_id = ?", [$total, $orderId]);
    }

    public function updateStatus(string $orderId, string $status, array $extra = []): void
    {
        $sets = ['status = ?'];
        $params = [$status];
        foreach (['submitted_at', 'decided_at', 'decided_by', 'cancel_reason'] as $col) {
            if (array_key_exists($col, $extra)) {
                $sets[] = "{$col} = ?";
                $params[] = $extra[$col];
            }
        }
        $params[] = $orderId;
        $this->execute("UPDATE customer_orders SET " . implode(', ', $sets) . " WHERE order_id = ?", $params);
    }
}

class OrderStatusHistoryRepository extends BaseRepository
{
    public function forOrder(string $orderId): array
    {
        return $this->fetchAll(
            "SELECT h.*, u.username, e.full_name
             FROM order_status_history h
             LEFT JOIN user_accounts u ON u.user_id = h.changed_by
             LEFT JOIN employees e ON e.employee_id = u.employee_id
             WHERE h.order_id = ?
             ORDER BY h.changed_at ASC",
            [$orderId]
        );
    }

    public function append(array $d): void
    {
        $this->execute(
            "INSERT INTO order_status_history (history_id, order_id, from_status, to_status, note, changed_by)
             VALUES (?, ?, ?, ?, ?, ?)",
            [$d['history_id'], $d['order_id'], $d['from_status'], $d['to_status'], $d['note'] ?? null, $d['changed_by']]
        );
    }
}

class InvoiceRepository extends BaseRepository
{
    public function listFiltered(array $filter = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filter['status'])) { $where[] = 'i.status = ?'; $params[] = $filter['status']; }
        if (!empty($filter['customer_id'])) { $where[] = 'i.customer_id = ?'; $params[] = $filter['customer_id']; }
        if (!empty($filter['collector_id'])) { $where[] = 'i.collector_id = ?'; $params[] = $filter['collector_id']; }
        if (!empty($filter['sales_rep_id'])) { $where[] = 'i.sales_rep_id = ?'; $params[] = $filter['sales_rep_id']; }
        if (!empty($filter['branch_id'])) { $where[] = 'i.branch_id = ?'; $params[] = $filter['branch_id']; }
        if (!empty($filter['unpaid_only'])) { $where[] = 'i.remaining_amount > 0 AND i.status != "CANCELLED"'; }
        if (!empty($filter['from'])) { $where[] = 'DATE(i.issued_at) >= ?'; $params[] = $filter['from']; }
        if (!empty($filter['to'])) { $where[] = 'DATE(i.issued_at) <= ?'; $params[] = $filter['to']; }

        return $this->fetchAll(
            "SELECT i.*, o.order_no, c.name AS customer_name, col.full_name AS collector_name,
                    rep.full_name AS rep_name, acc.full_name AS accountant_name, d.name AS doctor_name
             FROM invoices i
             JOIN customer_orders o ON o.order_id = i.order_id
             JOIN customers c ON c.customer_id = i.customer_id
             JOIN employees col ON col.employee_id = i.collector_id
             JOIN employees rep ON rep.employee_id = i.sales_rep_id
             JOIN employees acc ON acc.employee_id = i.accountant_id
             LEFT JOIN doctors d ON d.doctor_id = i.doctor_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY i.issued_at DESC",
            $params
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne(
            "SELECT i.*, o.order_no, c.name AS customer_name, c.code AS customer_code, c.phone AS customer_phone, c.address AS customer_address,
                    col.full_name AS collector_name, rep.full_name AS rep_name, acc.full_name AS accountant_name,
                    d.name AS doctor_name, b.name AS branch_name,
                    si.issue_id, si.issue_no, si.status AS issue_status,
                    cc.custody_id, cc.custody_no, cc.proof_deadline, cc.status AS custody_status
             FROM invoices i
             JOIN customer_orders o ON o.order_id = i.order_id
             JOIN customers c ON c.customer_id = i.customer_id
             JOIN employees col ON col.employee_id = i.collector_id
             JOIN employees rep ON rep.employee_id = i.sales_rep_id
             JOIN employees acc ON acc.employee_id = i.accountant_id
             JOIN branches b ON b.branch_id = i.branch_id
             LEFT JOIN doctors d ON d.doctor_id = i.doctor_id
             LEFT JOIN stock_issues si ON si.invoice_id = i.invoice_id
             LEFT JOIN collector_custodies cc ON cc.invoice_id = i.invoice_id
             WHERE i.invoice_id = ?",
            [$id]
        );
    }

    public function findByOrderId(string $orderId): ?array
    {
        return $this->fetchOne("SELECT * FROM invoices WHERE order_id = ?", [$orderId]);
    }

    public function getItems(string $invoiceId): array
    {
        return $this->fetchAll(
            "SELECT ii.*, p.code AS product_code, p.name AS product_name, p.unit
             FROM invoice_items ii
             JOIN products p ON p.product_id = ii.product_id
             WHERE ii.invoice_id = ?",
            [$invoiceId]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO invoices (invoice_id, invoice_no, order_id, branch_id, customer_id, sales_rep_id, collector_id, accountant_id, doctor_id, status, subtotal, discount_total, total_amount, paid_amount, remaining_amount)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)",
            [
                $d['invoice_id'], $d['invoice_no'], $d['order_id'], $d['branch_id'],
                $d['customer_id'], $d['sales_rep_id'], $d['collector_id'], $d['accountant_id'],
                $d['doctor_id'] ?? null, $d['status'] ?? 'ISSUED',
                $d['subtotal'], $d['discount_total'] ?? 0, $d['total_amount'], $d['total_amount'],
            ]
        );
    }

    public function addItem(array $item): void
    {
        $this->execute(
            "INSERT INTO invoice_items (invoice_item_id, invoice_id, product_id, paid_quantity, free_quantity, unit_price, discount, line_total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $item['invoice_item_id'], $item['invoice_id'], $item['product_id'],
                $item['paid_quantity'], $item['free_quantity'], $item['unit_price'],
                $item['discount'] ?? 0, $item['line_total'],
            ]
        );
    }

    public function updateStatus(string $invoiceId, string $status): void
    {
        $this->execute("UPDATE invoices SET status = ? WHERE invoice_id = ?", [$status, $invoiceId]);
    }

    public function updateAmounts(string $invoiceId, float $paidAmount, float $remainingAmount): void
    {
        $this->execute(
            "UPDATE invoices SET paid_amount = ?, remaining_amount = ? WHERE invoice_id = ?",
            [round($paidAmount, 2), round($remainingAmount, 2), $invoiceId]
        );
    }

    public function cancel(string $invoiceId, string $reason, string $userId): void
    {
        $this->execute(
            "UPDATE invoices SET status = 'CANCELLED', cancel_reason = ?, cancelled_by = ?, cancelled_at = NOW() WHERE invoice_id = ?",
            [$reason, $userId, $invoiceId]
        );
    }
}

class InvoiceCopyRepository extends BaseRepository
{
    public function forInvoice(string $invoiceId): array
    {
        return $this->fetchAll("SELECT * FROM invoice_copies WHERE invoice_id = ? ORDER BY FIELD(copy_type, 'WAREHOUSE','CUSTOMER','ARCHIVE','GENERAL_ADMIN')", [$invoiceId]);
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO invoice_copies (copy_id, invoice_id, copy_type, printed_at, handed_over) VALUES (?, ?, ?, NOW(), 0)",
            [$d['copy_id'], $d['invoice_id'], $d['copy_type']]
        );
    }

    public function markHandedOver(string $copyId): void
    {
        $this->execute("UPDATE invoice_copies SET handed_over = 1, handed_over_at = NOW() WHERE copy_id = ?", [$copyId]);
    }
}

class DoctorRepository extends BaseRepository
{
    public function listAll(): array
    {
        return $this->fetchAll(
            "SELECT d.*, e.full_name AS rep_name,
                    COALESCE((SELECT SUM(b.amount - b.adjusted_amount) FROM doctor_bonuses b WHERE b.doctor_id = d.doctor_id AND b.status IN ('ACCRUED','ADJUSTED')), 0) AS due_bonus,
                    COALESCE((SELECT SUM(bp.amount_paid) FROM bonus_payments bp WHERE bp.doctor_id = d.doctor_id), 0) AS paid_bonus
             FROM doctors d
             LEFT JOIN employees e ON e.employee_id = d.sales_rep_id
             ORDER BY d.name"
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO doctors (doctor_id, name, specialty, phone, sales_rep_id, status) VALUES (?, ?, ?, ?, ?, 'ACTIVE')",
            [$d['doctor_id'], $d['name'], $d['specialty'] ?? null, $d['phone'] ?? null, $d['sales_rep_id'] ?? null]
        );
    }
}

class DoctorBonusRepository extends BaseRepository
{
    public function listFiltered(array $filter = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filter['doctor_id'])) { $where[] = 'db.doctor_id = ?'; $params[] = $filter['doctor_id']; }
        if (!empty($filter['status'])) { $where[] = 'db.status = ?'; $params[] = $filter['status']; }
        if (!empty($filter['from'])) { $where[] = 'DATE(db.issued_at) >= ?'; $params[] = $filter['from']; }
        if (!empty($filter['to'])) { $where[] = 'DATE(db.issued_at) <= ?'; $params[] = $filter['to']; }

        return $this->fetchAll(
            "SELECT db.*, d.name AS doctor_name, i.invoice_no, c.name AS customer_name,
                    e.full_name AS rep_name, bp.payment_no
             FROM doctor_bonuses db
             JOIN doctors d ON d.doctor_id = db.doctor_id
             JOIN invoices i ON i.invoice_id = db.invoice_id
             JOIN customers c ON c.customer_id = i.customer_id
             LEFT JOIN employees e ON e.employee_id = db.sales_rep_id
             LEFT JOIN bonus_payments bp ON bp.bonus_payment_id = db.bonus_payment_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY db.issued_at DESC",
            $params
        );
    }

    public function findByInvoiceId(string $invoiceId): ?array
    {
        return $this->fetchOne("SELECT * FROM doctor_bonuses WHERE invoice_id = ?", [$invoiceId]);
    }

    public function unpaidForDoctor(string $doctorId, string $periodStart, string $periodEnd): array
    {
        return $this->fetchAll(
            "SELECT * FROM doctor_bonuses
             WHERE doctor_id = ? AND status IN ('ACCRUED','ADJUSTED')
               AND DATE(issued_at) BETWEEN ? AND ?
             ORDER BY issued_at ASC",
            [$doctorId, $periodStart, $periodEnd]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO doctor_bonuses (bonus_id, bonus_no, invoice_id, doctor_id, sales_rep_id, calculation_base, rate, amount, adjusted_amount, status, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 'ACCRUED', ?)",
            [$d['bonus_id'], $d['bonus_no'], $d['invoice_id'], $d['doctor_id'], $d['sales_rep_id'] ?? null, $d['calculation_base'], $d['rate'], $d['amount'], $d['notes'] ?? null]
        );
    }

    public function adjust(string $bonusId, float $additionalAdjustment, string $note): void
    {
        $this->execute(
            "UPDATE doctor_bonuses SET adjusted_amount = adjusted_amount + ?, status = IF(status='PAID', 'PAID', 'ADJUSTED'), notes = CONCAT(COALESCE(notes,''), ' | ', ?) WHERE bonus_id = ?",
            [round($additionalAdjustment, 2), $note, $bonusId]
        );
    }

    public function markPaid(string $bonusId, string $paymentId): void
    {
        $this->execute(
            "UPDATE doctor_bonuses SET status = 'PAID', bonus_payment_id = ? WHERE bonus_id = ? AND status != 'PAID'",
            [$paymentId, $bonusId]
        );
    }
}

class BonusPaymentRepository extends BaseRepository
{
    public function listAll(): array
    {
        return $this->fetchAll(
            "SELECT bp.*, d.name AS doctor_name, u.username AS approved_by_username
             FROM bonus_payments bp
             JOIN doctors d ON d.doctor_id = bp.doctor_id
             LEFT JOIN user_accounts u ON u.user_id = bp.approved_by
             ORDER BY bp.paid_at DESC"
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO bonus_payments (bonus_payment_id, payment_no, doctor_id, period, period_start, period_end, amount_paid, approved_by, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$d['bonus_payment_id'], $d['payment_no'], $d['doctor_id'], $d['period'], $d['period_start'], $d['period_end'], $d['amount_paid'], $d['approved_by'], $d['notes'] ?? null]
        );
    }
}
