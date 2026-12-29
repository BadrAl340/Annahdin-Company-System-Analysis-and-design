<?php
// src/Repositories/OperationsRepositories.php - مستودعات المخزون والعهدة والحسابات والمرتجعات والإمداد والتحويل (Page 8)

namespace App\Repositories;

class ProductRepository extends BaseRepository
{
    public function search(?string $q = null): array
    {
        $where = '1=1';
        $params = [];
        if ($q !== null && trim($q) !== '') {
            $where = '(p.name LIKE ? OR p.code LIKE ?)';
            $like = '%' . trim($q) . '%';
            $params = [$like, $like];
        }
        return $this->fetchAll(
            "SELECT p.*,
                    COALESCE((SELECT SUM(i.quantity) FROM inventory i JOIN batches b ON b.batch_id = i.batch_id WHERE i.product_id = p.product_id AND i.status = 'AVAILABLE' AND b.expiry_date > CURDATE()), 0) AS available_qty
             FROM products p
             WHERE {$where}
             ORDER BY p.name",
            $params
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne("SELECT * FROM products WHERE product_id = ?", [$id]);
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO products (product_id, code, name, unit, unit_price, pack_size, active) VALUES (?, ?, ?, ?, ?, ?, 1)",
            [$d['product_id'], $d['code'], $d['name'], $d['unit'], $d['unit_price'], $d['pack_size'] ?? 1]
        );
    }

    public function update(string $id, array $d): void
    {
        $this->execute(
            "UPDATE products SET name = ?, unit = ?, unit_price = ?, pack_size = ?, active = ? WHERE product_id = ?",
            [$d['name'], $d['unit'], $d['unit_price'], $d['pack_size'] ?? 1, $d['active'] ?? 1, $id]
        );
    }
}

class BatchRepository extends BaseRepository
{
    public function forProduct(string $productId): array
    {
        return $this->fetchAll(
            "SELECT b.*,
                    COALESCE((SELECT SUM(i.quantity) FROM inventory i WHERE i.batch_id = b.batch_id AND i.status = 'AVAILABLE'), 0) AS available_qty
             FROM batches b
             WHERE b.product_id = ?
             ORDER BY b.expiry_date ASC",
            [$productId]
        );
    }

    public function allWithProduct(): array
    {
        return $this->fetchAll(
            "SELECT b.*, p.code AS product_code, p.name AS product_name
             FROM batches b JOIN products p ON p.product_id = b.product_id
             ORDER BY p.name, b.expiry_date ASC"
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne("SELECT * FROM batches WHERE batch_id = ?", [$id]);
    }

    public function findOrCreate(string $productId, string $batchNo, string $prodDate, string $expiryDate, string $newId): string
    {
        $row = $this->fetchOne("SELECT batch_id FROM batches WHERE product_id = ? AND batch_no = ?", [$productId, $batchNo]);
        if ($row) {
            return $row['batch_id'];
        }
        $this->execute(
            "INSERT INTO batches (batch_id, product_id, batch_no, production_date, expiry_date) VALUES (?, ?, ?, ?, ?)",
            [$newId, $productId, $batchNo, $prodDate, $expiryDate]
        );
        return $newId;
    }

    public function nearExpiry(int $days, ?string $branchId = null): array
    {
        $params = [$days];
        $branchSql = '';
        if ($branchId) {
            $branchSql = ' AND w.branch_id = ?';
            $params[] = $branchId;
        }
        return $this->fetchAll(
            "SELECT b.*, p.code AS product_code, p.name AS product_name, w.name AS warehouse_name,
                    br.name AS branch_name, i.quantity, i.status, DATEDIFF(b.expiry_date, CURDATE()) AS days_left
             FROM inventory i
             JOIN batches b ON b.batch_id = i.batch_id
             JOIN products p ON p.product_id = i.product_id
             JOIN warehouses w ON w.warehouse_id = i.warehouse_id
             JOIN branches br ON br.branch_id = w.branch_id
             WHERE i.quantity > 0 AND i.status = 'AVAILABLE'
               AND b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY){$branchSql}
             ORDER BY b.expiry_date ASC",
            $params
        );
    }
}

class WarehouseRepository extends BaseRepository
{
    public function listAll(?string $branchId = null): array
    {
        if ($branchId) {
            return $this->fetchAll("SELECT w.*, b.name AS branch_name FROM warehouses w JOIN branches b ON b.branch_id = w.branch_id WHERE w.branch_id = ?", [$branchId]);
        }
        return $this->fetchAll("SELECT w.*, b.name AS branch_name FROM warehouses w JOIN branches b ON b.branch_id = w.branch_id ORDER BY b.code, w.name");
    }

    public function firstForBranch(string $branchId): ?array
    {
        return $this->fetchOne("SELECT * FROM warehouses WHERE branch_id = ? LIMIT 1", [$branchId]);
    }
}

class SupplierRepository extends BaseRepository
{
    public function listAll(): array
    {
        return $this->fetchAll("SELECT * FROM suppliers ORDER BY name");
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO suppliers (supplier_id, name, phone, address) VALUES (?, ?, ?, ?)",
            [$d['supplier_id'], $d['name'], $d['phone'] ?? null, $d['address'] ?? null]
        );
    }
}

class InventoryRepository extends BaseRepository
{
    public function balances(array $filter = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filter['branch_id'])) { $where[] = 'w.branch_id = ?'; $params[] = $filter['branch_id']; }
        if (!empty($filter['warehouse_id'])) { $where[] = 'i.warehouse_id = ?'; $params[] = $filter['warehouse_id']; }
        if (!empty($filter['status'])) { $where[] = 'i.status = ?'; $params[] = $filter['status']; }
        if (!empty($filter['q'])) {
            $where[] = '(p.name LIKE ? OR p.code LIKE ? OR b.batch_no LIKE ?)';
            $like = '%' . trim($filter['q']) . '%';
            $params[] = $like; $params[] = $like; $params[] = $like;
        }
        return $this->fetchAll(
            "SELECT i.*, p.code AS product_code, p.name AS product_name, p.unit,
                    b.batch_no, b.production_date, b.expiry_date,
                    DATEDIFF(b.expiry_date, CURDATE()) AS days_left,
                    w.name AS warehouse_name, w.branch_id, br.name AS branch_name
             FROM inventory i
             JOIN products p ON p.product_id = i.product_id
             JOIN batches b ON b.batch_id = i.batch_id
             JOIN warehouses w ON w.warehouse_id = i.warehouse_id
             JOIN branches br ON br.branch_id = w.branch_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY br.code, p.name, b.expiry_date ASC",
            $params
        );
    }

    public function availableBatches(string $warehouseId, string $productId): array
    {
        return $this->fetchAll(
            "SELECT i.inventory_id, i.batch_id, i.quantity, b.batch_no, b.production_date, b.expiry_date
             FROM inventory i
             JOIN batches b ON b.batch_id = i.batch_id
             WHERE i.warehouse_id = ? AND i.product_id = ? AND i.status = 'AVAILABLE' AND i.quantity > 0
             ORDER BY b.expiry_date ASC",
            [$warehouseId, $productId]
        );
    }

    public function findRow(string $warehouseId, string $productId, string $batchId, string $status = 'AVAILABLE'): ?array
    {
        return $this->fetchOne(
            "SELECT * FROM inventory WHERE warehouse_id = ? AND product_id = ? AND batch_id = ? AND status = ?",
            [$warehouseId, $productId, $batchId, $status]
        );
    }

    public function findById(string $inventoryId): ?array
    {
        return $this->fetchOne("SELECT * FROM inventory WHERE inventory_id = ?", [$inventoryId]);
    }

    public function ensureRow(string $newId, string $warehouseId, string $productId, string $batchId, string $status = 'AVAILABLE'): array
    {
        $row = $this->findRow($warehouseId, $productId, $batchId, $status);
        if ($row) {
            return $row;
        }
        $this->execute(
            "INSERT INTO inventory (inventory_id, warehouse_id, product_id, batch_id, status, quantity) VALUES (?, ?, ?, ?, ?, 0)",
            [$newId, $warehouseId, $productId, $batchId, $status]
        );
        return $this->findRow($warehouseId, $productId, $batchId, $status);
    }

    public function adjustQuantity(string $inventoryId, float $delta): void
    {
        $this->execute("UPDATE inventory SET quantity = quantity + ? WHERE inventory_id = ?", [$delta, $inventoryId]);
    }

    public function setQuantity(string $inventoryId, float $qty): void
    {
        $this->execute("UPDATE inventory SET quantity = ? WHERE inventory_id = ?", [$qty, $inventoryId]);
    }
}

class StockMovementRepository extends BaseRepository
{
    public function listFiltered(array $filter = [], int $limit = 200): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filter['product_id'])) { $where[] = 'm.product_id = ?'; $params[] = $filter['product_id']; }
        if (!empty($filter['branch_id'])) { $where[] = 'w.branch_id = ?'; $params[] = $filter['branch_id']; }
        if (!empty($filter['movement_type'])) { $where[] = 'm.movement_type = ?'; $params[] = $filter['movement_type']; }

        return $this->fetchAll(
            "SELECT m.*, p.name AS product_name, p.code AS product_code, b.batch_no,
                    w.name AS warehouse_name, u.username
             FROM stock_movements m
             JOIN products p ON p.product_id = m.product_id
             JOIN batches b ON b.batch_id = m.batch_id
             JOIN warehouses w ON w.warehouse_id = m.warehouse_id
             LEFT JOIN user_accounts u ON u.user_id = m.performed_by
             WHERE " . implode(' AND ', $where) . "
             ORDER BY m.moved_at DESC LIMIT " . (int)$limit,
            $params
        );
    }

    public function append(array $d): void
    {
        $this->execute(
            "INSERT INTO stock_movements (movement_id, inventory_id, warehouse_id, product_id, batch_id, movement_type, quantity, ref_doc_type, ref_doc_id, ref_doc_no, notes, performed_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $d['movement_id'], $d['inventory_id'], $d['warehouse_id'], $d['product_id'], $d['batch_id'],
                $d['movement_type'], $d['quantity'], $d['ref_doc_type'] ?? null, $d['ref_doc_id'] ?? null,
                $d['ref_doc_no'] ?? null, $d['notes'] ?? null, $d['performed_by'],
            ]
        );
    }
}

class StockCountRepository extends BaseRepository
{
    public function listAll(?string $branchId = null): array
    {
        $where = '1=1';
        $params = [];
        if ($branchId) { $where = 'w.branch_id = ?'; $params[] = $branchId; }
        return $this->fetchAll(
            "SELECT sc.*, w.name AS warehouse_name, u.username
             FROM stock_counts sc
             JOIN warehouses w ON w.warehouse_id = sc.warehouse_id
             LEFT JOIN user_accounts u ON u.user_id = sc.created_by
             WHERE {$where} ORDER BY sc.counted_at DESC",
            $params
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne(
            "SELECT sc.*, w.name AS warehouse_name, w.branch_id FROM stock_counts sc JOIN warehouses w ON w.warehouse_id = sc.warehouse_id WHERE sc.count_id = ?",
            [$id]
        );
    }

    public function getLines(string $countId): array
    {
        return $this->fetchAll(
            "SELECT l.*, p.code AS product_code, p.name AS product_name, b.batch_no, b.expiry_date
             FROM stock_count_lines l
             JOIN products p ON p.product_id = l.product_id
             JOIN batches b ON b.batch_id = l.batch_id
             WHERE l.count_id = ? ORDER BY p.name",
            [$countId]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO stock_counts (count_id, count_no, warehouse_id, status, notes, created_by) VALUES (?, ?, ?, 'IN_PROGRESS', ?, ?)",
            [$d['count_id'], $d['count_no'], $d['warehouse_id'], $d['notes'] ?? null, $d['created_by']]
        );
    }

    public function addLine(array $d): void
    {
        $this->execute(
            "INSERT INTO stock_count_lines (line_id, count_id, inventory_id, product_id, batch_id, book_qty, actual_qty, difference)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [$d['line_id'], $d['count_id'], $d['inventory_id'], $d['product_id'], $d['batch_id'], $d['book_qty'], $d['actual_qty'], $d['difference']]
        );
    }

    public function updateLineActual(string $lineId, float $actualQty, float $diff): void
    {
        $this->execute("UPDATE stock_count_lines SET actual_qty = ?, difference = ? WHERE line_id = ?", [$actualQty, $diff, $lineId]);
    }

    public function approve(string $countId, string $userId): void
    {
        $this->execute("UPDATE stock_counts SET status = 'APPROVED', approved_by = ?, approved_at = NOW() WHERE count_id = ?", [$userId, $countId]);
    }
}

class StockReceiptRepository extends BaseRepository
{
    public function listAll(?string $branchId = null): array
    {
        $where = '1=1';
        $params = [];
        if ($branchId) { $where = 'w.branch_id = ?'; $params[] = $branchId; }
        return $this->fetchAll(
            "SELECT r.*, w.name AS warehouse_name, s.name AS supplier_name, e.full_name AS manager_name,
                    sr.request_no AS supply_request_no,
                    (SELECT COALESCE(SUM(ri.shortage_qty), 0) FROM stock_receipt_items ri WHERE ri.receipt_id = r.receipt_id) AS total_shortage
             FROM stock_receipts r
             JOIN warehouses w ON w.warehouse_id = r.warehouse_id
             JOIN employees e ON e.employee_id = r.warehouse_manager_id
             LEFT JOIN suppliers s ON s.supplier_id = r.supplier_id
             LEFT JOIN supply_requests sr ON sr.request_id = r.supply_request_id
             WHERE {$where}
             ORDER BY r.received_at DESC",
            $params
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne(
            "SELECT r.*, w.name AS warehouse_name, w.branch_id, s.name AS supplier_name,
                    e.full_name AS manager_name, sr.request_no AS supply_request_no
             FROM stock_receipts r
             JOIN warehouses w ON w.warehouse_id = r.warehouse_id
             JOIN employees e ON e.employee_id = r.warehouse_manager_id
             LEFT JOIN suppliers s ON s.supplier_id = r.supplier_id
             LEFT JOIN supply_requests sr ON sr.request_id = r.supply_request_id
             WHERE r.receipt_id = ?",
            [$id]
        );
    }

    public function getItems(string $receiptId): array
    {
        return $this->fetchAll(
            "SELECT ri.*, p.code AS product_code, p.name AS product_name, b.batch_no, b.expiry_date
             FROM stock_receipt_items ri
             JOIN products p ON p.product_id = ri.product_id
             JOIN batches b ON b.batch_id = ri.batch_id
             WHERE ri.receipt_id = ?",
            [$receiptId]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO stock_receipts (receipt_id, receipt_no, warehouse_id, warehouse_manager_id, source_type, supplier_id, supply_request_id, source_doc_no, status, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'DRAFT', ?)",
            [$d['receipt_id'], $d['receipt_no'], $d['warehouse_id'], $d['warehouse_manager_id'], $d['source_type'], $d['supplier_id'] ?? null, $d['supply_request_id'] ?? null, $d['source_doc_no'], $d['notes'] ?? null]
        );
    }

    public function addItem(array $d): void
    {
        $this->execute(
            "INSERT INTO stock_receipt_items (item_id, receipt_id, product_id, batch_id, document_qty, received_qty, shortage_qty, goods_condition, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$d['item_id'], $d['receipt_id'], $d['product_id'], $d['batch_id'], $d['document_qty'], $d['received_qty'], $d['shortage_qty'], $d['goods_condition'], $d['notes'] ?? null]
        );
    }

    public function approve(string $receiptId): void
    {
        $this->execute("UPDATE stock_receipts SET status = 'APPROVED', approved_at = NOW() WHERE receipt_id = ?", [$receiptId]);
    }
}

class StockIssueRepository extends BaseRepository
{
    public function pendingInvoices(?string $branchId = null): array
    {
        $where = "i.status = 'ISSUED' AND si.issue_id IS NULL";
        $params = [];
        if ($branchId) { $where .= ' AND i.branch_id = ?'; $params[] = $branchId; }
        return $this->fetchAll(
            "SELECT i.*, c.name AS customer_name, col.full_name AS collector_name, o.order_no
             FROM invoices i
             JOIN customers c ON c.customer_id = i.customer_id
             JOIN employees col ON col.employee_id = i.collector_id
             JOIN customer_orders o ON o.order_id = i.order_id
             LEFT JOIN stock_issues si ON si.invoice_id = i.invoice_id
             WHERE {$where} ORDER BY i.issued_at ASC",
            $params
        );
    }

    public function listAll(?string $branchId = null): array
    {
        $where = '1=1';
        $params = [];
        if ($branchId) { $where = 'w.branch_id = ?'; $params[] = $branchId; }
        return $this->fetchAll(
            "SELECT si.*, i.invoice_no, c.name AS customer_name, col.full_name AS collector_name,
                    w.name AS warehouse_name, wm.full_name AS manager_name, cc.custody_id, cc.custody_no
             FROM stock_issues si
             JOIN invoices i ON i.invoice_id = si.invoice_id
             JOIN customers c ON c.customer_id = i.customer_id
             JOIN employees col ON col.employee_id = si.collector_id
             JOIN warehouses w ON w.warehouse_id = si.warehouse_id
             JOIN employees wm ON wm.employee_id = si.warehouse_manager_id
             LEFT JOIN collector_custodies cc ON cc.issue_id = si.issue_id
             WHERE {$where} ORDER BY si.created_at DESC",
            $params
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne(
            "SELECT si.*, i.invoice_no, i.total_amount, i.customer_id, c.name AS customer_name,
                    col.full_name AS collector_name, w.name AS warehouse_name, w.branch_id,
                    wm.full_name AS manager_name, cc.custody_id, cc.custody_no
             FROM stock_issues si
             JOIN invoices i ON i.invoice_id = si.invoice_id
             JOIN customers c ON c.customer_id = i.customer_id
             JOIN employees col ON col.employee_id = si.collector_id
             JOIN warehouses w ON w.warehouse_id = si.warehouse_id
             JOIN employees wm ON wm.employee_id = si.warehouse_manager_id
             LEFT JOIN collector_custodies cc ON cc.issue_id = si.issue_id
             WHERE si.issue_id = ?",
            [$id]
        );
    }

    public function findByInvoiceId(string $invoiceId): ?array
    {
        return $this->fetchOne("SELECT * FROM stock_issues WHERE invoice_id = ?", [$invoiceId]);
    }

    public function getItems(string $issueId): array
    {
        return $this->fetchAll(
            "SELECT sii.*, p.code AS product_code, p.name AS product_name, b.batch_no, b.expiry_date
             FROM stock_issue_items sii
             JOIN products p ON p.product_id = sii.product_id
             JOIN batches b ON b.batch_id = sii.batch_id
             WHERE sii.issue_id = ?",
            [$issueId]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO stock_issues (issue_id, issue_no, invoice_id, warehouse_id, warehouse_manager_id, collector_id, strategy_used, status, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'PREPARED', ?)",
            [$d['issue_id'], $d['issue_no'], $d['invoice_id'], $d['warehouse_id'], $d['warehouse_manager_id'], $d['collector_id'], $d['strategy_used'], $d['notes'] ?? null]
        );
    }

    public function addItem(array $d): void
    {
        $this->execute(
            "INSERT INTO stock_issue_items (item_id, issue_id, product_id, batch_id, requested_qty, free_qty, prepared_qty, shortage_note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [$d['item_id'], $d['issue_id'], $d['product_id'], $d['batch_id'], $d['requested_qty'], $d['free_qty'], $d['prepared_qty'], $d['shortage_note'] ?? null]
        );
    }

    public function confirm(string $issueId, string $issuedAt): void
    {
        $this->execute("UPDATE stock_issues SET status = 'CONFIRMED', issued_at = ? WHERE issue_id = ?", [$issuedAt, $issueId]);
    }
}

class CollectorCustodyRepository extends BaseRepository
{
    public function listFiltered(array $filter = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filter['collector_id'])) { $where[] = 'cc.collector_id = ?'; $params[] = $filter['collector_id']; }
        if (!empty($filter['branch_id'])) { $where[] = 'i.branch_id = ?'; $params[] = $filter['branch_id']; }
        if (!empty($filter['status'])) { $where[] = 'cc.status = ?'; $params[] = $filter['status']; }
        if (!empty($filter['overdue_only'])) { $where[] = "cc.status = 'IN_CUSTODY' AND cc.proof_deadline < NOW()"; }

        return $this->fetchAll(
            "SELECT cc.*, i.invoice_no, i.total_amount, c.name AS customer_name,
                    col.full_name AS collector_name, si.issue_no,
                    (SELECT COALESCE(SUM(cl.issued_qty - cl.delivered_qty - cl.returned_qty), 0) FROM custody_lines cl WHERE cl.custody_id = cc.custody_id) AS outstanding_qty,
                    IF(cc.status = 'IN_CUSTODY' AND cc.proof_deadline < NOW(), 1, 0) AS is_overdue
             FROM collector_custodies cc
             JOIN invoices i ON i.invoice_id = cc.invoice_id
             JOIN customers c ON c.customer_id = i.customer_id
             JOIN employees col ON col.employee_id = cc.collector_id
             JOIN stock_issues si ON si.issue_id = cc.issue_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY is_overdue DESC, cc.proof_deadline ASC",
            $params
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne(
            "SELECT cc.*, i.invoice_no, i.total_amount, i.status AS invoice_status, i.branch_id,
                    c.name AS customer_name, col.full_name AS collector_name, si.issue_no, si.warehouse_id
             FROM collector_custodies cc
             JOIN invoices i ON i.invoice_id = cc.invoice_id
             JOIN customers c ON c.customer_id = i.customer_id
             JOIN employees col ON col.employee_id = cc.collector_id
             JOIN stock_issues si ON si.issue_id = cc.issue_id
             WHERE cc.custody_id = ?",
            [$id]
        );
    }

    public function getLines(string $custodyId): array
    {
        return $this->fetchAll(
            "SELECT cl.*, p.code AS product_code, p.name AS product_name, b.batch_no, b.expiry_date
             FROM custody_lines cl
             JOIN products p ON p.product_id = cl.product_id
             JOIN batches b ON b.batch_id = cl.batch_id
             WHERE cl.custody_id = ?",
            [$custodyId]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO collector_custodies (custody_id, custody_no, issue_id, invoice_id, collector_id, issued_at, proof_deadline, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'IN_CUSTODY')",
            [$d['custody_id'], $d['custody_no'], $d['issue_id'], $d['invoice_id'], $d['collector_id'], $d['issued_at'], $d['proof_deadline']]
        );
    }

    public function addLine(array $d): void
    {
        $this->execute(
            "INSERT INTO custody_lines (line_id, custody_id, product_id, batch_id, issued_qty, delivered_qty, returned_qty)
             VALUES (?, ?, ?, ?, ?, 0, 0)",
            [$d['line_id'], $d['custody_id'], $d['product_id'], $d['batch_id'], $d['issued_qty']]
        );
    }

    public function updateLineDelivered(string $lineId, float $qty): void
    {
        $this->execute("UPDATE custody_lines SET delivered_qty = delivered_qty + ? WHERE line_id = ?", [$qty, $lineId]);
    }

    public function updateLineReturned(string $lineId, float $qty): void
    {
        $this->execute("UPDATE custody_lines SET returned_qty = returned_qty + ? WHERE line_id = ?", [$qty, $lineId]);
    }

    public function updateStatus(string $custodyId, string $status, bool $close = false): void
    {
        $sql = $close
            ? "UPDATE collector_custodies SET status = ?, closed_at = NOW() WHERE custody_id = ?"
            : "UPDATE collector_custodies SET status = ? WHERE custody_id = ?";
        $this->execute($sql, [$status, $custodyId]);
    }
}

class DeliveryProofRepository extends BaseRepository
{
    public function forCustody(string $custodyId): array
    {
        return $this->fetchAll(
            "SELECT dp.*, u.username FROM delivery_proofs dp LEFT JOIN user_accounts u ON u.user_id = dp.submitted_by WHERE dp.custody_id = ? ORDER BY dp.submitted_at DESC",
            [$custodyId]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO delivery_proofs (proof_id, custody_id, delivered_at, proof_type, attachment_path, signer_name, notes, is_late, submitted_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$d['proof_id'], $d['custody_id'], $d['delivered_at'], $d['proof_type'], $d['attachment_path'] ?? null, $d['signer_name'] ?? null, $d['notes'] ?? null, $d['is_late'] ? 1 : 0, $d['submitted_by']]
        );
    }
}

class DamagedStockRepository extends BaseRepository
{
    public function listAll(?string $branchId = null): array
    {
        $where = '1=1';
        $params = [];
        if ($branchId) { $where = 'w.branch_id = ?'; $params[] = $branchId; }
        return $this->fetchAll(
            "SELECT ds.*, p.code AS product_code, p.name AS product_name, b.batch_no, b.expiry_date,
                    w.name AS warehouse_name, u.username AS reported_by_name
             FROM damaged_stock ds
             JOIN products p ON p.product_id = ds.product_id
             JOIN batches b ON b.batch_id = ds.batch_id
             JOIN warehouses w ON w.warehouse_id = ds.warehouse_id
             LEFT JOIN user_accounts u ON u.user_id = ds.reported_by
             WHERE {$where} ORDER BY ds.created_at DESC",
            $params
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne(
            "SELECT ds.*, p.code AS product_code, p.name AS product_name, b.batch_no, b.expiry_date,
                    w.name AS warehouse_name, w.branch_id
             FROM damaged_stock ds
             JOIN products p ON p.product_id = ds.product_id
             JOIN batches b ON b.batch_id = ds.batch_id
             JOIN warehouses w ON w.warehouse_id = ds.warehouse_id
             WHERE ds.damaged_id = ?",
            [$id]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO damaged_stock (damaged_id, damaged_no, warehouse_id, product_id, batch_id, quantity, reason, source, photos_json, status, reported_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'QUARANTINED', ?)",
            [$d['damaged_id'], $d['damaged_no'], $d['warehouse_id'], $d['product_id'], $d['batch_id'], $d['quantity'], $d['reason'], $d['source'], $d['photos_json'] ?? '[]', $d['reported_by']]
        );
    }

    public function updateDecision(string $id, string $status, string $decision, string $userId): void
    {
        $this->execute(
            "UPDATE damaged_stock SET status = ?, final_decision = ?, decided_by = ?, decided_at = NOW() WHERE damaged_id = ?",
            [$status, $decision, $userId, $id]
        );
    }

    public function updatePhotos(string $id, string $photosJson): void
    {
        $this->execute("UPDATE damaged_stock SET photos_json = ? WHERE damaged_id = ?", [$photosJson, $id]);
    }
}

class AccountRepository extends BaseRepository
{
    public function findByOwner(string $type, string $ownerId): ?array
    {
        return $this->fetchOne("SELECT * FROM accounts WHERE account_type = ? AND owner_id = ?", [$type, $ownerId]);
    }

    public function findById(string $accountId): ?array
    {
        return $this->fetchOne("SELECT * FROM accounts WHERE account_id = ?", [$accountId]);
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO accounts (account_id, account_type, owner_id, account_code, balance) VALUES (?, ?, ?, ?, 0)",
            [$d['account_id'], $d['account_type'], $d['owner_id'], $d['account_code']]
        );
    }

    public function listByType(string $type): array
    {
        if ($type === 'CUSTOMER') {
            return $this->fetchAll(
                "SELECT a.*, c.name AS owner_name, c.code AS owner_code, c.trust_status
                 FROM accounts a JOIN customers c ON c.customer_id = a.owner_id
                 WHERE a.account_type = 'CUSTOMER' ORDER BY c.name"
            );
        }
        return $this->fetchAll(
            "SELECT a.*, e.full_name AS owner_name, b.name AS branch_name
             FROM accounts a
             JOIN employees e ON e.employee_id = a.owner_id
             JOIN branches b ON b.branch_id = e.branch_id
             WHERE a.account_type = 'COLLECTOR' ORDER BY e.full_name"
        );
    }

    public function updateBalance(string $accountId, float $newBalance): void
    {
        $this->execute("UPDATE accounts SET balance = ? WHERE account_id = ?", [round($newBalance, 2), $accountId]);
    }

    public function postTransaction(array $tx): void
    {
        $this->execute(
            "INSERT INTO account_transactions (tx_id, account_id, linked_collector_account_id, tx_type, debit, credit, balance_after, ref_doc_type, ref_doc_id, ref_doc_no, description, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $tx['tx_id'], $tx['account_id'], $tx['linked_collector_account_id'] ?? null,
                $tx['tx_type'], $tx['debit'], $tx['credit'], $tx['balance_after'],
                $tx['ref_doc_type'] ?? null, $tx['ref_doc_id'] ?? null, $tx['ref_doc_no'] ?? null,
                $tx['description'] ?? null, $tx['created_by'],
            ]
        );
    }

    public function statement(string $accountId, ?string $from = null, ?string $to = null): array
    {
        $where = ['t.account_id = ?'];
        $params = [$accountId];
        if ($from) { $where[] = 'DATE(t.posted_at) >= ?'; $params[] = $from; }
        if ($to) { $where[] = 'DATE(t.posted_at) <= ?'; $params[] = $to; }

        return $this->fetchAll(
            "SELECT t.*, u.username FROM account_transactions t LEFT JOIN user_accounts u ON u.user_id = t.created_by
             WHERE " . implode(' AND ', $where) . " ORDER BY t.posted_at ASC",
            $params
        );
    }
}

class AccountSettlementRepository extends BaseRepository
{
    public function listAll(): array
    {
        return $this->fetchAll(
            "SELECT s.*, e.full_name AS collector_name, u.username AS approved_by_name
             FROM account_settlements s
             JOIN employees e ON e.employee_id = s.collector_id
             LEFT JOIN user_accounts u ON u.user_id = s.approved_by
             ORDER BY s.created_at DESC"
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne("SELECT * FROM account_settlements WHERE settlement_id = ?", [$id]);
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO account_settlements (settlement_id, settlement_no, collector_account_id, collector_id, period_start, period_end, book_balance, recorded_payments, difference, status, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING', ?)",
            [$d['settlement_id'], $d['settlement_no'], $d['collector_account_id'], $d['collector_id'], $d['period_start'], $d['period_end'], $d['book_balance'], $d['recorded_payments'], $d['difference'], $d['notes'] ?? null]
        );
    }

    public function approve(string $id, string $userId): void
    {
        $this->execute("UPDATE account_settlements SET status = 'APPROVED', approved_by = ?, settled_at = NOW() WHERE settlement_id = ?", [$userId, $id]);
    }
}

class PaymentRepository extends BaseRepository
{
    public function listFiltered(array $filter = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filter['collector_id'])) { $where[] = 'p.collector_id = ?'; $params[] = $filter['collector_id']; }
        if (!empty($filter['customer_id'])) { $where[] = 'p.customer_id = ?'; $params[] = $filter['customer_id']; }
        if (!empty($filter['from'])) { $where[] = 'DATE(p.paid_at) >= ?'; $params[] = $filter['from']; }
        if (!empty($filter['to'])) { $where[] = 'DATE(p.paid_at) <= ?'; $params[] = $filter['to']; }

        return $this->fetchAll(
            "SELECT p.*, c.name AS customer_name, col.full_name AS collector_name, acc.full_name AS accountant_name,
                    (SELECT COUNT(*) FROM payment_allocations pa WHERE pa.payment_id = p.payment_id) AS alloc_count
             FROM payments p
             JOIN customers c ON c.customer_id = p.customer_id
             JOIN employees col ON col.employee_id = p.collector_id
             LEFT JOIN employees acc ON acc.employee_id = p.accountant_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY p.paid_at DESC",
            $params
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne(
            "SELECT p.*, c.name AS customer_name, c.code AS customer_code,
                    col.full_name AS collector_name, acc.full_name AS accountant_name
             FROM payments p
             JOIN customers c ON c.customer_id = p.customer_id
             JOIN employees col ON col.employee_id = p.collector_id
             LEFT JOIN employees acc ON acc.employee_id = p.accountant_id
             WHERE p.payment_id = ?",
            [$id]
        );
    }

    public function sumReceivedForCollector(string $collectorId, string $from, string $to): float
    {
        $row = $this->fetchOne(
            "SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE collector_id = ? AND status IN ('RECEIVED','PARTIALLY_ALLOCATED','ALLOCATED') AND DATE(paid_at) BETWEEN ? AND ?",
            [$collectorId, $from, $to]
        );
        return (float)($row['total'] ?? 0);
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO payments (payment_id, receipt_no, customer_id, collector_id, amount, allocated_amount, unallocated_amount, method, status, notes, paid_at)
             VALUES (?, ?, ?, ?, ?, 0, ?, ?, 'COLLECTED', ?, ?)",
            [$d['payment_id'], $d['receipt_no'], $d['customer_id'], $d['collector_id'], $d['amount'], $d['amount'], $d['method'] ?? 'CASH', $d['notes'] ?? null, $d['paid_at'] ?? date('Y-m-d H:i:s')]
        );
    }

    public function markReceived(string $paymentId, string $accountantId): void
    {
        $this->execute(
            "UPDATE payments SET accountant_id = ?, received_by_accountant_at = NOW(), status = 'RECEIVED' WHERE payment_id = ?",
            [$accountantId, $paymentId]
        );
    }

    public function updateAllocations(string $paymentId, float $allocated, float $unallocated, string $status): void
    {
        $this->execute(
            "UPDATE payments SET allocated_amount = ?, unallocated_amount = ?, status = ? WHERE payment_id = ?",
            [round($allocated, 2), round($unallocated, 2), $status, $paymentId]
        );
    }
}

class PaymentAllocationRepository extends BaseRepository
{
    public function forPayment(string $paymentId): array
    {
        return $this->fetchAll(
            "SELECT pa.*, i.invoice_no, i.total_amount, i.paid_amount, i.remaining_amount
             FROM payment_allocations pa
             JOIN invoices i ON i.invoice_id = pa.invoice_id
             WHERE pa.payment_id = ? ORDER BY pa.allocated_at ASC",
            [$paymentId]
        );
    }

    public function forInvoice(string $invoiceId): array
    {
        return $this->fetchAll(
            "SELECT pa.*, p.receipt_no, p.paid_at, col.full_name AS collector_name
             FROM payment_allocations pa
             JOIN payments p ON p.payment_id = pa.payment_id
             JOIN employees col ON col.employee_id = p.collector_id
             WHERE pa.invoice_id = ? ORDER BY pa.allocated_at ASC",
            [$invoiceId]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO payment_allocations (allocation_id, payment_id, invoice_id, allocated_amount, allocated_by)
             VALUES (?, ?, ?, ?, ?)",
            [$d['allocation_id'], $d['payment_id'], $d['invoice_id'], $d['allocated_amount'], $d['allocated_by']]
        );
    }
}

class ReturnRepository extends BaseRepository
{
    public function listAll(?string $collectorId = null): array
    {
        $where = '1=1';
        $params = [];
        if ($collectorId) { $where = 'r.collector_id = ?'; $params[] = $collectorId; }
        return $this->fetchAll(
            "SELECT r.*, i.invoice_no, c.name AS customer_name, col.full_name AS collector_name,
                    rs.total_value AS settled_value, rs.method AS settlement_method
             FROM returns r
             JOIN invoices i ON i.invoice_id = r.invoice_id
             JOIN customers c ON c.customer_id = r.customer_id
             JOIN employees col ON col.employee_id = r.collector_id
             LEFT JOIN return_settlements rs ON rs.return_id = r.return_id
             WHERE {$where} ORDER BY r.requested_at DESC",
            $params
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne(
            "SELECT r.*, i.invoice_no, i.branch_id, i.total_amount AS invoice_total, c.name AS customer_name,
                    col.full_name AS collector_name, wm.full_name AS manager_name
             FROM returns r
             JOIN invoices i ON i.invoice_id = r.invoice_id
             JOIN customers c ON c.customer_id = r.customer_id
             JOIN employees col ON col.employee_id = r.collector_id
             LEFT JOIN employees wm ON wm.employee_id = r.warehouse_manager_id
             WHERE r.return_id = ?",
            [$id]
        );
    }

    public function getItems(string $returnId): array
    {
        return $this->fetchAll(
            "SELECT ri.*, p.code AS product_code, p.name AS product_name
             FROM return_items ri JOIN products p ON p.product_id = ri.product_id
             WHERE ri.return_id = ?",
            [$returnId]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO returns (return_id, return_no, invoice_id, customer_id, collector_id, reason, status)
             VALUES (?, ?, ?, ?, ?, ?, 'REQUESTED')",
            [$d['return_id'], $d['return_no'], $d['invoice_id'], $d['customer_id'], $d['collector_id'], $d['reason']]
        );
    }

    public function addItem(array $d): void
    {
        $this->execute(
            "INSERT INTO return_items (return_item_id, return_id, product_id, batch_id, batch_no, expiry_date, returned_qty, paid_qty_portion, free_qty_portion)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$d['return_item_id'], $d['return_id'], $d['product_id'], $d['batch_id'] ?? null, $d['batch_no'], $d['expiry_date'] ?? null, $d['returned_qty'], $d['paid_qty_portion'], $d['free_qty_portion']]
        );
    }

    public function updateStatus(string $returnId, string $status, ?string $wmId = null): void
    {
        if ($wmId) {
            $this->execute("UPDATE returns SET status = ?, warehouse_manager_id = ?, inspected_at = NOW() WHERE return_id = ?", [$status, $wmId, $returnId]);
        } else {
            $this->execute("UPDATE returns SET status = ? WHERE return_id = ?", [$status, $returnId]);
        }
    }

    public function updateItemInspection(string $itemId, string $result, float $acceptedQty, float $rejectedQty, ?string $reason): void
    {
        $this->execute(
            "UPDATE return_items SET inspection = ?, accepted_qty = ?, rejected_qty = ?, rejection_reason = ? WHERE return_item_id = ?",
            [$result, $acceptedQty, $rejectedQty, $reason, $itemId]
        );
    }
}

class ReturnSettlementRepository extends BaseRepository
{
    public function findByReturnId(string $returnId): ?array
    {
        return $this->fetchOne(
            "SELECT rs.*, u.username AS approved_by_name FROM return_settlements rs LEFT JOIN user_accounts u ON u.user_id = rs.approved_by WHERE rs.return_id = ?",
            [$returnId]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO return_settlements (settlement_id, return_id, agreed_unit_price_basis, paid_qty_value, free_qty_adjustment, total_value, method, notes, approved_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$d['settlement_id'], $d['return_id'], $d['agreed_unit_price_basis'], $d['paid_qty_value'], $d['free_qty_adjustment'], $d['total_value'], $d['method'], $d['notes'] ?? null, $d['approved_by']]
        );
    }
}

class SupplyRequestRepository extends BaseRepository
{
    public function listAll(?string $branchId = null): array
    {
        $where = '1=1';
        $params = [];
        if ($branchId) { $where = 'sr.branch_id = ?'; $params[] = $branchId; }
        return $this->fetchAll(
            "SELECT sr.*, b.name AS branch_name, req.full_name AS requested_by_name, bm.full_name AS branch_manager_name
             FROM supply_requests sr
             JOIN branches b ON b.branch_id = sr.branch_id
             JOIN employees req ON req.employee_id = sr.requested_by
             LEFT JOIN employees bm ON bm.employee_id = sr.branch_manager_id
             WHERE {$where} ORDER BY sr.created_at DESC",
            $params
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne(
            "SELECT sr.*, b.name AS branch_name, req.full_name AS requested_by_name, bm.full_name AS branch_manager_name
             FROM supply_requests sr
             JOIN branches b ON b.branch_id = sr.branch_id
             JOIN employees req ON req.employee_id = sr.requested_by
             LEFT JOIN employees bm ON bm.employee_id = sr.branch_manager_id
             WHERE sr.request_id = ?",
            [$id]
        );
    }

    public function getItems(string $requestId): array
    {
        return $this->fetchAll(
            "SELECT sri.*, p.code AS product_code, p.name AS product_name, p.unit
             FROM supply_request_items sri JOIN products p ON p.product_id = sri.product_id
             WHERE sri.request_id = ?",
            [$requestId]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO supply_requests (request_id, request_no, branch_id, requested_by, status, reason) VALUES (?, ?, ?, ?, 'DRAFT', ?)",
            [$d['request_id'], $d['request_no'], $d['branch_id'], $d['requested_by'], $d['reason'] ?? null]
        );
    }

    public function addItem(array $d): void
    {
        $this->execute(
            "INSERT INTO supply_request_items (item_id, request_id, product_id, requested_qty, reason) VALUES (?, ?, ?, ?, ?)",
            [$d['item_id'], $d['request_id'], $d['product_id'], $d['requested_qty'], $d['reason'] ?? null]
        );
    }

    public function updateStatus(string $requestId, string $status, array $extra = []): void
    {
        $sets = ['status = ?'];
        $params = [$status];
        foreach (['branch_manager_id', 'branch_decision_at', 'branch_notes', 'hq_decision', 'hq_decision_at', 'hq_notes'] as $col) {
            if (array_key_exists($col, $extra)) {
                $sets[] = "{$col} = ?";
                $params[] = $extra[$col];
            }
        }
        $params[] = $requestId;
        $this->execute("UPDATE supply_requests SET " . implode(', ', $sets) . " WHERE request_id = ?", $params);
    }
}

class StockTransferRepository extends BaseRepository
{
    public function listAll(?string $branchId = null): array
    {
        $where = '1=1';
        $params = [];
        if ($branchId) {
            $where = '(t.from_branch_id = ? OR t.to_branch_id = ?)';
            $params = [$branchId, $branchId];
        }
        return $this->fetchAll(
            "SELECT t.*, bf.name AS from_branch_name, bt.name AS to_branch_name, u.username AS requested_by_name
             FROM stock_transfers t
             JOIN branches bf ON bf.branch_id = t.from_branch_id
             JOIN branches bt ON bt.branch_id = t.to_branch_id
             LEFT JOIN user_accounts u ON u.user_id = t.requested_by
             WHERE {$where} ORDER BY t.created_at DESC",
            $params
        );
    }

    public function findById(string $id): ?array
    {
        return $this->fetchOne(
            "SELECT t.*, bf.name AS from_branch_name, bt.name AS to_branch_name
             FROM stock_transfers t
             JOIN branches bf ON bf.branch_id = t.from_branch_id
             JOIN branches bt ON bt.branch_id = t.to_branch_id
             WHERE t.transfer_id = ?",
            [$id]
        );
    }

    public function getItems(string $transferId): array
    {
        return $this->fetchAll(
            "SELECT sti.*, p.code AS product_code, p.name AS product_name, b.batch_no, b.expiry_date
             FROM stock_transfer_items sti
             JOIN products p ON p.product_id = sti.product_id
             LEFT JOIN batches b ON b.batch_id = sti.batch_id
             WHERE sti.transfer_id = ?",
            [$transferId]
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO stock_transfers (transfer_id, transfer_no, from_branch_id, to_branch_id, status, notes, requested_by)
             VALUES (?, ?, ?, ?, 'REQUESTED', ?, ?)",
            [$d['transfer_id'], $d['transfer_no'], $d['from_branch_id'], $d['to_branch_id'], $d['notes'] ?? null, $d['requested_by']]
        );
    }

    public function addItem(array $d): void
    {
        $this->execute(
            "INSERT INTO stock_transfer_items (item_id, transfer_id, product_id, batch_id, sent_qty, received_qty, damaged_qty, difference, notes)
             VALUES (?, ?, ?, ?, ?, 0, 0, 0, ?)",
            [$d['item_id'], $d['transfer_id'], $d['product_id'], $d['batch_id'] ?? null, $d['sent_qty'], $d['notes'] ?? null]
        );
    }

    public function hqApprove(string $id, string $ref, string $userId): void
    {
        $this->execute(
            "UPDATE stock_transfers SET status = 'HQ_APPROVED', hq_approval_ref = ?, hq_approved_by = ?, hq_approved_at = NOW() WHERE transfer_id = ?",
            [$ref, $userId, $id]
        );
    }

    public function markIssued(string $id, string $docNo): void
    {
        $this->execute("UPDATE stock_transfers SET status = 'IN_TRANSIT', issue_doc_no = ?, issued_at = NOW() WHERE transfer_id = ?", [$docNo, $id]);
    }

    public function updateItemReceived(string $itemId, float $receivedQty, float $damagedQty, float $diff, ?string $notes): void
    {
        $this->execute(
            "UPDATE stock_transfer_items SET received_qty = ?, damaged_qty = ?, difference = ?, notes = ? WHERE item_id = ?",
            [$receivedQty, $damagedQty, $diff, $notes, $itemId]
        );
    }

    public function markReceived(string $id, string $docNo, string $status): void
    {
        $this->execute("UPDATE stock_transfers SET status = ?, receipt_doc_no = ?, received_at = NOW() WHERE transfer_id = ?", [$status, $docNo, $id]);
    }
}

class HqReportSubmissionRepository extends BaseRepository
{
    public function listAll(?string $branchId = null): array
    {
        $where = '1=1';
        $params = [];
        if ($branchId) { $where = 'h.branch_id = ?'; $params[] = $branchId; }
        return $this->fetchAll(
            "SELECT h.*, b.name AS branch_name, e.full_name AS manager_name
             FROM hq_report_submissions h
             JOIN branches b ON b.branch_id = h.branch_id
             JOIN employees e ON e.employee_id = h.branch_manager_id
             WHERE {$where} ORDER BY h.generated_at DESC",
            $params
        );
    }

    public function create(array $d): void
    {
        $this->execute(
            "INSERT INTO hq_report_submissions (submission_id, branch_id, branch_manager_id, report_type, period_start, period_end, recipient, delivery_status, attachments_json, report_payload_json, notes, sent_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
            [
                $d['submission_id'], $d['branch_id'], $d['branch_manager_id'], $d['report_type'],
                $d['period_start'], $d['period_end'], $d['recipient'] ?? 'الإدارة العامة',
                $d['delivery_status'] ?? 'SENT', $d['attachments_json'] ?? '[]',
                $d['report_payload_json'] ?? '{}', $d['notes'] ?? null,
            ]
        );
    }
}
