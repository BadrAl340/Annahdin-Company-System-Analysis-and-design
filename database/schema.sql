-- =====================================================================
-- نظام إدارة عمليات شركة النهدين لتوزيع الأدوية
-- مخطط قاعدة البيانات MySQL المطابق لوثيقة SRS ومخطط الأصناف (8 صفحات)
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1) الإعدادات والسياسات القابلة للتعديل (NFR-047 / OPEN-01..OPEN-20)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS system_settings (
    setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL,
    description VARCHAR(255) NULL,
    updated_by CHAR(36) NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2) الأطراف والفروع والمناطق والموظفين والعملاء (Page 1)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS branches (
    branch_id CHAR(36) NOT NULL PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    address VARCHAR(255) NULL,
    phone VARCHAR(40) NULL,
    is_hq TINYINT(1) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS regions (
    region_id CHAR(36) NOT NULL PRIMARY KEY,
    name VARCHAR(150) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS employees (
    employee_id CHAR(36) NOT NULL PRIMARY KEY,
    branch_id CHAR(36) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(40) NULL,
    job_title VARCHAR(100) NOT NULL,
    employee_role ENUM('SALES_REP','COLLECTOR','ACCOUNTANT','WAREHOUSE_MANAGER','BRANCH_MANAGER','HQ_ADMIN','SYSTEM_ADMIN') NOT NULL,
    status ENUM('ACTIVE','SUSPENDED') NOT NULL DEFAULT 'ACTIVE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    CONSTRAINT fk_employees_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS employee_regions (
    employee_id CHAR(36) NOT NULL,
    region_id CHAR(36) NOT NULL,
    PRIMARY KEY (employee_id, region_id),
    CONSTRAINT fk_empreg_emp FOREIGN KEY (employee_id) REFERENCES employees(employee_id),
    CONSTRAINT fk_empreg_reg FOREIGN KEY (region_id) REFERENCES regions(region_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customers (
    customer_id CHAR(36) NOT NULL PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(180) NOT NULL,
    type ENUM('HOSPITAL','HEALTH_CENTER','PHARMACY','OTHER') NOT NULL,
    region_id CHAR(36) NOT NULL,
    address VARCHAR(255) NULL,
    phone VARCHAR(40) NULL,
    trust_status ENUM('TRUSTED','UNTRUSTED') NOT NULL DEFAULT 'TRUSTED',
    status ENUM('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    CONSTRAINT fk_customers_region FOREIGN KEY (region_id) REFERENCES regions(region_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_collector_relations (
    relation_id CHAR(36) NOT NULL PRIMARY KEY,
    customer_id CHAR(36) NOT NULL,
    collector_id CHAR(36) NOT NULL,
    valid_from DATE NOT NULL,
    valid_to DATE NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    notes VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ccr_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
    CONSTRAINT fk_ccr_collector FOREIGN KEY (collector_id) REFERENCES employees(employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS trust_status_changes (
    change_id CHAR(36) NOT NULL PRIMARY KEY,
    customer_id CHAR(36) NOT NULL,
    old_status ENUM('TRUSTED','UNTRUSTED') NOT NULL,
    new_status ENUM('TRUSTED','UNTRUSTED') NOT NULL,
    reason TEXT NOT NULL,
    changed_by_employee_id CHAR(36) NULL,
    changed_by_user_id CHAR(36) NOT NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tsc_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
    CONSTRAINT fk_tsc_emp FOREIGN KEY (changed_by_employee_id) REFERENCES employees(employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3) الأمان والمستخدمين والأدوار والصلاحيات والتدقيق (Page 6)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
    role_id CHAR(36) NOT NULL PRIMARY KEY,
    name ENUM('REP','COL','ACC','WH','BM','HQ','ADM') NOT NULL UNIQUE,
    label_ar VARCHAR(100) NOT NULL,
    description VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
    permission_id CHAR(36) NOT NULL PRIMARY KEY,
    code VARCHAR(80) NOT NULL UNIQUE,
    label_ar VARCHAR(150) NOT NULL,
    description VARCHAR(255) NULL,
    is_sensitive TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id CHAR(36) NOT NULL,
    permission_id CHAR(36) NOT NULL,
    scope ENUM('ALL','OWN','ASSIGNED','BRANCH') NOT NULL DEFAULT 'ALL',
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(role_id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions(permission_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_accounts (
    user_id CHAR(36) NOT NULL PRIMARY KEY,
    employee_id CHAR(36) NULL UNIQUE,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('ACTIVE','SUSPENDED') NOT NULL DEFAULT 'ACTIVE',
    last_login_at DATETIME NULL,
    failed_attempts INT NOT NULL DEFAULT 0,
    locked_until DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    CONSTRAINT fk_users_employee FOREIGN KEY (employee_id) REFERENCES employees(employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_roles (
    user_id CHAR(36) NOT NULL,
    role_id CHAR(36) NOT NULL,
    PRIMARY KEY (user_id, role_id),
    CONSTRAINT fk_ur_user FOREIGN KEY (user_id) REFERENCES user_accounts(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_ur_role FOREIGN KEY (role_id) REFERENCES roles(role_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    attempt_id CHAR(36) NOT NULL PRIMARY KEY,
    username VARCHAR(80) NOT NULL,
    success TINYINT(1) NOT NULL,
    ip_address VARCHAR(64) NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_attempts_user (username, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- سجل التدقيق (Append-only: لا تعديل ولا حذف FR-228, NFR-010)
CREATE TABLE IF NOT EXISTS audit_logs (
    log_id CHAR(36) NOT NULL PRIMARY KEY,
    user_id CHAR(36) NULL,
    username VARCHAR(80) NULL,
    operation VARCHAR(100) NOT NULL,
    entity_type VARCHAR(80) NOT NULL,
    entity_id VARCHAR(80) NULL,
    ref_no VARCHAR(80) NULL,
    old_value LONGTEXT NULL,
    new_value LONGTEXT NULL,
    ip_address VARCHAR(64) NULL,
    occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_user (user_id),
    INDEX idx_audit_date (occurred_at),
    INDEX idx_audit_op (operation),
    INDEX idx_audit_ref (ref_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    notification_id CHAR(36) NOT NULL PRIMARY KEY,
    user_id CHAR(36) NULL,
    role_name VARCHAR(20) NULL,
    title VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    link_url VARCHAR(255) NULL,
    severity ENUM('INFO','WARNING','DANGER','SUCCESS') NOT NULL DEFAULT 'INFO',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notif_user (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4) الأصناف والتشغيلات والمخازن والمخزون (Page 3)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
    product_id CHAR(36) NOT NULL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(180) NOT NULL,
    unit VARCHAR(50) NOT NULL,
    unit_price DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    pack_size INT NOT NULL DEFAULT 1,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS batches (
    batch_id CHAR(36) NOT NULL PRIMARY KEY,
    product_id CHAR(36) NOT NULL,
    batch_no VARCHAR(80) NOT NULL,
    production_date DATE NOT NULL,
    expiry_date DATE NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_product_batch (product_id, batch_no),
    CONSTRAINT fk_batches_product FOREIGN KEY (product_id) REFERENCES products(product_id),
    INDEX idx_batch_expiry (expiry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS warehouses (
    warehouse_id CHAR(36) NOT NULL PRIMARY KEY,
    branch_id CHAR(36) NOT NULL,
    name VARCHAR(150) NOT NULL,
    location VARCHAR(255) NULL,
    CONSTRAINT fk_warehouses_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS suppliers (
    supplier_id CHAR(36) NOT NULL PRIMARY KEY,
    name VARCHAR(180) NOT NULL,
    phone VARCHAR(40) NULL,
    address VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory (
    inventory_id CHAR(36) NOT NULL PRIMARY KEY,
    warehouse_id CHAR(36) NOT NULL,
    product_id CHAR(36) NOT NULL,
    batch_id CHAR(36) NOT NULL,
    status ENUM('AVAILABLE','RESERVED','DAMAGED','RETURN_UNDER_INSPECTION','QUARANTINED') NOT NULL DEFAULT 'AVAILABLE',
    quantity DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_inv_wh_prod_batch_status (warehouse_id, product_id, batch_id, status),
    CONSTRAINT fk_inv_wh FOREIGN KEY (warehouse_id) REFERENCES warehouses(warehouse_id),
    CONSTRAINT fk_inv_prod FOREIGN KEY (product_id) REFERENCES products(product_id),
    CONSTRAINT fk_inv_batch FOREIGN KEY (batch_id) REFERENCES batches(batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_movements (
    movement_id CHAR(36) NOT NULL PRIMARY KEY,
    inventory_id CHAR(36) NOT NULL,
    warehouse_id CHAR(36) NOT NULL,
    product_id CHAR(36) NOT NULL,
    batch_id CHAR(36) NOT NULL,
    movement_type ENUM('RECEIPT','ISSUE','RETURN_IN','DAMAGE','TRANSFER_OUT','TRANSFER_IN','COUNT_ADJUSTMENT') NOT NULL,
    quantity DECIMAL(14,3) NOT NULL,
    ref_doc_type VARCHAR(60) NULL,
    ref_doc_id CHAR(36) NULL,
    ref_doc_no VARCHAR(80) NULL,
    notes VARCHAR(255) NULL,
    performed_by CHAR(36) NOT NULL,
    moved_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mov_inv FOREIGN KEY (inventory_id) REFERENCES inventory(inventory_id),
    INDEX idx_mov_prod (product_id, moved_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_counts (
    count_id CHAR(36) NOT NULL PRIMARY KEY,
    count_no VARCHAR(60) NOT NULL UNIQUE,
    warehouse_id CHAR(36) NOT NULL,
    status ENUM('IN_PROGRESS','APPROVED','CANCELLED') NOT NULL DEFAULT 'IN_PROGRESS',
    notes TEXT NULL,
    created_by CHAR(36) NOT NULL,
    approved_by CHAR(36) NULL,
    counted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    approved_at DATETIME NULL,
    CONSTRAINT fk_sc_wh FOREIGN KEY (warehouse_id) REFERENCES warehouses(warehouse_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_count_lines (
    line_id CHAR(36) NOT NULL PRIMARY KEY,
    count_id CHAR(36) NOT NULL,
    inventory_id CHAR(36) NOT NULL,
    product_id CHAR(36) NOT NULL,
    batch_id CHAR(36) NOT NULL,
    book_qty DECIMAL(14,3) NOT NULL,
    actual_qty DECIMAL(14,3) NULL,
    difference DECIMAL(14,3) NULL,
    CONSTRAINT fk_scl_count FOREIGN KEY (count_id) REFERENCES stock_counts(count_id) ON DELETE CASCADE,
    CONSTRAINT fk_scl_inv FOREIGN KEY (inventory_id) REFERENCES inventory(inventory_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5) الطلبات والفواتير والبونص النقدي للدكاترة (Page 2)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS doctors (
    doctor_id CHAR(36) NOT NULL PRIMARY KEY,
    name VARCHAR(180) NOT NULL,
    specialty VARCHAR(120) NULL,
    phone VARCHAR(40) NULL,
    sales_rep_id CHAR(36) NULL,
    status ENUM('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_doctors_rep FOREIGN KEY (sales_rep_id) REFERENCES employees(employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_orders (
    order_id CHAR(36) NOT NULL PRIMARY KEY,
    order_no VARCHAR(60) NOT NULL UNIQUE,
    branch_id CHAR(36) NOT NULL,
    customer_id CHAR(36) NOT NULL,
    sales_rep_id CHAR(36) NOT NULL,
    collector_id CHAR(36) NOT NULL,
    doctor_id CHAR(36) NULL,
    reissued_from_order_id CHAR(36) NULL,
    status ENUM('DRAFT','SUBMITTED','UNDER_REVIEW','APPROVED','CANCELLED','INVOICED','IN_PREPARATION','DELIVERED') NOT NULL DEFAULT 'DRAFT',
    estimated_total DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    notes TEXT NULL,
    cancel_reason TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    submitted_at DATETIME NULL,
    decided_at DATETIME NULL,
    decided_by CHAR(36) NULL,
    CONSTRAINT fk_orders_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
    CONSTRAINT fk_orders_rep FOREIGN KEY (sales_rep_id) REFERENCES employees(employee_id),
    CONSTRAINT fk_orders_collector FOREIGN KEY (collector_id) REFERENCES employees(employee_id),
    CONSTRAINT fk_orders_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id),
    CONSTRAINT fk_orders_reissue FOREIGN KEY (reissued_from_order_id) REFERENCES customer_orders(order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    order_item_id CHAR(36) NOT NULL PRIMARY KEY,
    order_id CHAR(36) NOT NULL,
    product_id CHAR(36) NOT NULL,
    requested_qty INT NOT NULL,
    unit_price DECIMAL(14,2) NOT NULL,
    estimated_free_qty INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES customer_orders(order_id) ON DELETE CASCADE,
    CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_status_history (
    history_id CHAR(36) NOT NULL PRIMARY KEY,
    order_id CHAR(36) NOT NULL,
    from_status VARCHAR(40) NULL,
    to_status VARCHAR(40) NOT NULL,
    note TEXT NULL,
    changed_by CHAR(36) NOT NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_osh_order FOREIGN KEY (order_id) REFERENCES customer_orders(order_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoices (
    invoice_id CHAR(36) NOT NULL PRIMARY KEY,
    invoice_no VARCHAR(60) NOT NULL UNIQUE,
    order_id CHAR(36) NOT NULL UNIQUE,
    branch_id CHAR(36) NOT NULL,
    customer_id CHAR(36) NOT NULL,
    sales_rep_id CHAR(36) NOT NULL,
    collector_id CHAR(36) NOT NULL,
    accountant_id CHAR(36) NOT NULL,
    doctor_id CHAR(36) NULL,
    status ENUM('ISSUED','AWAITING_PROOF','PROOF_CONFIRMED','GOODS_RETURNED','CANCELLED') NOT NULL DEFAULT 'ISSUED',
    subtotal DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    discount_total DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    paid_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    remaining_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    cancel_reason TEXT NULL,
    cancelled_by CHAR(36) NULL,
    cancelled_at DATETIME NULL,
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_inv_order FOREIGN KEY (order_id) REFERENCES customer_orders(order_id),
    CONSTRAINT fk_inv_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
    CONSTRAINT fk_inv_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
    CONSTRAINT fk_inv_rep FOREIGN KEY (sales_rep_id) REFERENCES employees(employee_id),
    CONSTRAINT fk_inv_collector FOREIGN KEY (collector_id) REFERENCES employees(employee_id),
    CONSTRAINT fk_inv_accountant FOREIGN KEY (accountant_id) REFERENCES employees(employee_id),
    CONSTRAINT fk_inv_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoice_items (
    invoice_item_id CHAR(36) NOT NULL PRIMARY KEY,
    invoice_id CHAR(36) NOT NULL,
    product_id CHAR(36) NOT NULL,
    paid_quantity INT NOT NULL,
    free_quantity INT NOT NULL DEFAULT 0,
    unit_price DECIMAL(14,2) NOT NULL,
    discount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    line_total DECIMAL(14,2) NOT NULL,
    CONSTRAINT fk_ii_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(invoice_id) ON DELETE CASCADE,
    CONSTRAINT fk_ii_product FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4 نسخ للفاتورة (FR-061): المخازن، العميل، الأرشفة، الإدارة العامة
CREATE TABLE IF NOT EXISTS invoice_copies (
    copy_id CHAR(36) NOT NULL PRIMARY KEY,
    invoice_id CHAR(36) NOT NULL,
    copy_type ENUM('WAREHOUSE','CUSTOMER','ARCHIVE','GENERAL_ADMIN') NOT NULL,
    printed_at DATETIME NULL,
    handed_over TINYINT(1) NOT NULL DEFAULT 0,
    handed_over_at DATETIME NULL,
    UNIQUE KEY uq_invoice_copy_type (invoice_id, copy_type),
    CONSTRAINT fk_ic_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(invoice_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bonus_payments (
    bonus_payment_id CHAR(36) NOT NULL PRIMARY KEY,
    payment_no VARCHAR(60) NOT NULL UNIQUE,
    doctor_id CHAR(36) NOT NULL,
    period ENUM('MONTHLY','YEARLY') NOT NULL,
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    amount_paid DECIMAL(14,2) NOT NULL,
    approved_by CHAR(36) NOT NULL,
    notes VARCHAR(255) NULL,
    paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bp_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS doctor_bonuses (
    bonus_id CHAR(36) NOT NULL PRIMARY KEY,
    bonus_no VARCHAR(60) NOT NULL UNIQUE,
    invoice_id CHAR(36) NOT NULL,
    doctor_id CHAR(36) NOT NULL,
    sales_rep_id CHAR(36) NULL,
    bonus_payment_id CHAR(36) NULL,
    calculation_base DECIMAL(14,2) NOT NULL,
    rate DECIMAL(6,4) NOT NULL DEFAULT 0.1000,
    amount DECIMAL(14,2) NOT NULL,
    adjusted_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    status ENUM('ACCRUED','ADJUSTED','PAID') NOT NULL DEFAULT 'ACCRUED',
    notes VARCHAR(255) NULL,
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_db_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(invoice_id),
    CONSTRAINT fk_db_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id),
    CONSTRAINT fk_db_rep FOREIGN KEY (sales_rep_id) REFERENCES employees(employee_id),
    CONSTRAINT fk_db_payment FOREIGN KEY (bonus_payment_id) REFERENCES bonus_payments(bonus_payment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6) طلبات الإمداد والتحويل بين الفروع وتقارير الإدارة العامة (Page 5)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS supply_requests (
    request_id CHAR(36) NOT NULL PRIMARY KEY,
    request_no VARCHAR(60) NOT NULL UNIQUE,
    branch_id CHAR(36) NOT NULL,
    requested_by CHAR(36) NOT NULL,
    branch_manager_id CHAR(36) NULL,
    status ENUM('DRAFT','WITH_BRANCH_MANAGER','RETURNED_FOR_EDIT','REJECTED_BY_BRANCH','SENT_TO_HQ','ACCEPTED','REJECTED_BY_HQ','RECEIVED') NOT NULL DEFAULT 'DRAFT',
    reason TEXT NULL,
    branch_decision_at DATETIME NULL,
    branch_notes TEXT NULL,
    hq_decision ENUM('ACCEPTED','REJECTED') NULL,
    hq_decision_at DATETIME NULL,
    hq_notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sr_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
    CONSTRAINT fk_sr_reqby FOREIGN KEY (requested_by) REFERENCES employees(employee_id),
    CONSTRAINT fk_sr_bm FOREIGN KEY (branch_manager_id) REFERENCES employees(employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS supply_request_items (
    item_id CHAR(36) NOT NULL PRIMARY KEY,
    request_id CHAR(36) NOT NULL,
    product_id CHAR(36) NOT NULL,
    requested_qty DECIMAL(14,3) NOT NULL,
    approved_qty DECIMAL(14,3) NULL,
    reason VARCHAR(255) NULL,
    CONSTRAINT fk_sri_req FOREIGN KEY (request_id) REFERENCES supply_requests(request_id) ON DELETE CASCADE,
    CONSTRAINT fk_sri_prod FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7) الاستلام والصرف والعهدة وإثبات التسليم والتالف (Page 3)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS stock_receipts (
    receipt_id CHAR(36) NOT NULL PRIMARY KEY,
    receipt_no VARCHAR(60) NOT NULL UNIQUE,
    warehouse_id CHAR(36) NOT NULL,
    warehouse_manager_id CHAR(36) NOT NULL,
    source_type ENUM('SUPPLIER','GENERAL_ADMIN','TRANSFER') NOT NULL,
    supplier_id CHAR(36) NULL,
    supply_request_id CHAR(36) NULL,
    source_doc_no VARCHAR(80) NOT NULL,
    status ENUM('DRAFT','APPROVED') NOT NULL DEFAULT 'DRAFT',
    notes TEXT NULL,
    received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    approved_at DATETIME NULL,
    CONSTRAINT fk_srec_wh FOREIGN KEY (warehouse_id) REFERENCES warehouses(warehouse_id),
    CONSTRAINT fk_srec_wm FOREIGN KEY (warehouse_manager_id) REFERENCES employees(employee_id),
    CONSTRAINT fk_srec_sup FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id),
    CONSTRAINT fk_srec_sr FOREIGN KEY (supply_request_id) REFERENCES supply_requests(request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_receipt_items (
    item_id CHAR(36) NOT NULL PRIMARY KEY,
    receipt_id CHAR(36) NOT NULL,
    product_id CHAR(36) NOT NULL,
    batch_id CHAR(36) NOT NULL,
    document_qty DECIMAL(14,3) NOT NULL,
    received_qty DECIMAL(14,3) NOT NULL,
    shortage_qty DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    goods_condition ENUM('GOOD','DAMAGED','NON_CONFORMING') NOT NULL DEFAULT 'GOOD',
    notes VARCHAR(255) NULL,
    CONSTRAINT fk_sreci_rec FOREIGN KEY (receipt_id) REFERENCES stock_receipts(receipt_id) ON DELETE CASCADE,
    CONSTRAINT fk_sreci_prod FOREIGN KEY (product_id) REFERENCES products(product_id),
    CONSTRAINT fk_sreci_batch FOREIGN KEY (batch_id) REFERENCES batches(batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_issues (
    issue_id CHAR(36) NOT NULL PRIMARY KEY,
    issue_no VARCHAR(60) NOT NULL UNIQUE,
    invoice_id CHAR(36) NOT NULL UNIQUE,
    warehouse_id CHAR(36) NOT NULL,
    warehouse_manager_id CHAR(36) NOT NULL,
    collector_id CHAR(36) NOT NULL,
    strategy_used ENUM('FEFO','FIFO') NOT NULL DEFAULT 'FEFO',
    status ENUM('PREPARED','CONFIRMED') NOT NULL DEFAULT 'PREPARED',
    notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    issued_at DATETIME NULL,
    CONSTRAINT fk_siss_inv FOREIGN KEY (invoice_id) REFERENCES invoices(invoice_id),
    CONSTRAINT fk_siss_wh FOREIGN KEY (warehouse_id) REFERENCES warehouses(warehouse_id),
    CONSTRAINT fk_siss_wm FOREIGN KEY (warehouse_manager_id) REFERENCES employees(employee_id),
    CONSTRAINT fk_siss_col FOREIGN KEY (collector_id) REFERENCES employees(employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_issue_items (
    item_id CHAR(36) NOT NULL PRIMARY KEY,
    issue_id CHAR(36) NOT NULL,
    product_id CHAR(36) NOT NULL,
    batch_id CHAR(36) NOT NULL,
    requested_qty DECIMAL(14,3) NOT NULL,
    free_qty DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    prepared_qty DECIMAL(14,3) NOT NULL,
    shortage_note VARCHAR(255) NULL,
    CONSTRAINT fk_sissi_issue FOREIGN KEY (issue_id) REFERENCES stock_issues(issue_id) ON DELETE CASCADE,
    CONSTRAINT fk_sissi_prod FOREIGN KEY (product_id) REFERENCES products(product_id),
    CONSTRAINT fk_sissi_batch FOREIGN KEY (batch_id) REFERENCES batches(batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS collector_custodies (
    custody_id CHAR(36) NOT NULL PRIMARY KEY,
    custody_no VARCHAR(60) NOT NULL UNIQUE,
    issue_id CHAR(36) NOT NULL UNIQUE,
    invoice_id CHAR(36) NOT NULL,
    collector_id CHAR(36) NOT NULL,
    issued_at DATETIME NOT NULL,
    proof_deadline DATETIME NOT NULL,
    status ENUM('IN_CUSTODY','PROOF_CONFIRMED','RETURNED_TO_STORE','PARTIALLY_SETTLED','CLOSED') NOT NULL DEFAULT 'IN_CUSTODY',
    closed_at DATETIME NULL,
    notes VARCHAR(255) NULL,
    CONSTRAINT fk_cc_issue FOREIGN KEY (issue_id) REFERENCES stock_issues(issue_id),
    CONSTRAINT fk_cc_inv FOREIGN KEY (invoice_id) REFERENCES invoices(invoice_id),
    CONSTRAINT fk_cc_col FOREIGN KEY (collector_id) REFERENCES employees(employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS custody_lines (
    line_id CHAR(36) NOT NULL PRIMARY KEY,
    custody_id CHAR(36) NOT NULL,
    product_id CHAR(36) NOT NULL,
    batch_id CHAR(36) NOT NULL,
    issued_qty DECIMAL(14,3) NOT NULL,
    delivered_qty DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    returned_qty DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    CONSTRAINT fk_cl_custody FOREIGN KEY (custody_id) REFERENCES collector_custodies(custody_id) ON DELETE CASCADE,
    CONSTRAINT fk_cl_prod FOREIGN KEY (product_id) REFERENCES products(product_id),
    CONSTRAINT fk_cl_batch FOREIGN KEY (batch_id) REFERENCES batches(batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS delivery_proofs (
    proof_id CHAR(36) NOT NULL PRIMARY KEY,
    custody_id CHAR(36) NOT NULL,
    delivered_at DATETIME NOT NULL,
    proof_type ENUM('SIGNATURE','SIGNED_INVOICE_IMAGE','SIGNED_INVOICE_ORIGINAL') NOT NULL,
    attachment_path VARCHAR(255) NULL,
    signer_name VARCHAR(150) NULL,
    notes VARCHAR(255) NULL,
    is_late TINYINT(1) NOT NULL DEFAULT 0,
    submitted_by CHAR(36) NOT NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_dp_custody FOREIGN KEY (custody_id) REFERENCES collector_custodies(custody_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS damaged_stock (
    damaged_id CHAR(36) NOT NULL PRIMARY KEY,
    damaged_no VARCHAR(60) NOT NULL UNIQUE,
    warehouse_id CHAR(36) NOT NULL,
    product_id CHAR(36) NOT NULL,
    batch_id CHAR(36) NOT NULL,
    quantity DECIMAL(14,3) NOT NULL,
    reason TEXT NOT NULL,
    source ENUM('RECEIPT','RETURN','STORAGE','TRANSFER') NOT NULL,
    photos_json TEXT NULL,
    status ENUM('QUARANTINED','DISPOSED','RETURNED_TO_SUPPLIER') NOT NULL DEFAULT 'QUARANTINED',
    final_decision TEXT NULL,
    reported_by CHAR(36) NOT NULL,
    decided_by CHAR(36) NULL,
    decided_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ds_wh FOREIGN KEY (warehouse_id) REFERENCES warehouses(warehouse_id),
    CONSTRAINT fk_ds_prod FOREIGN KEY (product_id) REFERENCES products(product_id),
    CONSTRAINT fk_ds_batch FOREIGN KEY (batch_id) REFERENCES batches(batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8) الحسابات والمدفوعات والتسويات والمرتجعات (Page 4)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS accounts (
    account_id CHAR(36) NOT NULL PRIMARY KEY,
    account_type ENUM('CUSTOMER','COLLECTOR') NOT NULL,
    owner_id CHAR(36) NOT NULL,
    account_code VARCHAR(50) NOT NULL UNIQUE,
    balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_acc_type_owner (account_type, owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS account_transactions (
    tx_id CHAR(36) NOT NULL PRIMARY KEY,
    account_id CHAR(36) NOT NULL,
    linked_collector_account_id CHAR(36) NULL,
    tx_type ENUM('CUSTODY_ISSUE','INVOICE','PAYMENT','RETURN_SETTLEMENT','ADJUSTMENT','PERIOD_SETTLEMENT') NOT NULL,
    debit DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    credit DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    balance_after DECIMAL(14,2) NOT NULL,
    ref_doc_type VARCHAR(60) NULL,
    ref_doc_id CHAR(36) NULL,
    ref_doc_no VARCHAR(80) NULL,
    description VARCHAR(255) NULL,
    created_by CHAR(36) NOT NULL,
    posted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_at_acc FOREIGN KEY (account_id) REFERENCES accounts(account_id),
    CONSTRAINT fk_at_col_acc FOREIGN KEY (linked_collector_account_id) REFERENCES accounts(account_id),
    INDEX idx_at_acc_date (account_id, posted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS account_settlements (
    settlement_id CHAR(36) NOT NULL PRIMARY KEY,
    settlement_no VARCHAR(60) NOT NULL UNIQUE,
    collector_account_id CHAR(36) NOT NULL,
    collector_id CHAR(36) NOT NULL,
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    book_balance DECIMAL(14,2) NOT NULL,
    recorded_payments DECIMAL(14,2) NOT NULL,
    difference DECIMAL(14,2) NOT NULL,
    status ENUM('PENDING','APPROVED') NOT NULL DEFAULT 'PENDING',
    notes TEXT NULL,
    approved_by CHAR(36) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    settled_at DATETIME NULL,
    CONSTRAINT fk_as_acc FOREIGN KEY (collector_account_id) REFERENCES accounts(account_id),
    CONSTRAINT fk_as_col FOREIGN KEY (collector_id) REFERENCES employees(employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    payment_id CHAR(36) NOT NULL PRIMARY KEY,
    receipt_no VARCHAR(60) NOT NULL UNIQUE,
    customer_id CHAR(36) NOT NULL,
    collector_id CHAR(36) NOT NULL,
    accountant_id CHAR(36) NULL,
    amount DECIMAL(14,2) NOT NULL,
    allocated_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    unallocated_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    method VARCHAR(30) NOT NULL DEFAULT 'CASH',
    status ENUM('COLLECTED','RECEIVED','PARTIALLY_ALLOCATED','ALLOCATED') NOT NULL DEFAULT 'COLLECTED',
    notes VARCHAR(255) NULL,
    paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    received_by_accountant_at DATETIME NULL,
    CONSTRAINT fk_pay_cust FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
    CONSTRAINT fk_pay_col FOREIGN KEY (collector_id) REFERENCES employees(employee_id),
    CONSTRAINT fk_pay_acc FOREIGN KEY (accountant_id) REFERENCES employees(employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_allocations (
    allocation_id CHAR(36) NOT NULL PRIMARY KEY,
    payment_id CHAR(36) NOT NULL,
    invoice_id CHAR(36) NOT NULL,
    allocated_amount DECIMAL(14,2) NOT NULL,
    allocated_by CHAR(36) NOT NULL,
    allocated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pa_pay FOREIGN KEY (payment_id) REFERENCES payments(payment_id) ON DELETE CASCADE,
    CONSTRAINT fk_pa_inv FOREIGN KEY (invoice_id) REFERENCES invoices(invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS returns (
    return_id CHAR(36) NOT NULL PRIMARY KEY,
    return_no VARCHAR(60) NOT NULL UNIQUE,
    invoice_id CHAR(36) NOT NULL,
    customer_id CHAR(36) NOT NULL,
    collector_id CHAR(36) NOT NULL,
    warehouse_manager_id CHAR(36) NULL,
    reason TEXT NOT NULL,
    status ENUM('REQUESTED','HANDED_TO_WAREHOUSE','UNDER_INSPECTION','INSPECTED','SETTLED','REJECTED') NOT NULL DEFAULT 'REQUESTED',
    requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    inspected_at DATETIME NULL,
    CONSTRAINT fk_ret_inv FOREIGN KEY (invoice_id) REFERENCES invoices(invoice_id),
    CONSTRAINT fk_ret_cust FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
    CONSTRAINT fk_ret_col FOREIGN KEY (collector_id) REFERENCES employees(employee_id),
    CONSTRAINT fk_ret_wm FOREIGN KEY (warehouse_manager_id) REFERENCES employees(employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS return_items (
    return_item_id CHAR(36) NOT NULL PRIMARY KEY,
    return_id CHAR(36) NOT NULL,
    product_id CHAR(36) NOT NULL,
    batch_id CHAR(36) NULL,
    batch_no VARCHAR(80) NOT NULL,
    expiry_date DATE NULL,
    returned_qty DECIMAL(14,3) NOT NULL,
    paid_qty_portion DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    free_qty_portion DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    accepted_qty DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    rejected_qty DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    inspection ENUM('RESTOCK','DAMAGED','REJECTED') NULL,
    rejection_reason VARCHAR(255) NULL,
    CONSTRAINT fk_ri_ret FOREIGN KEY (return_id) REFERENCES returns(return_id) ON DELETE CASCADE,
    CONSTRAINT fk_ri_prod FOREIGN KEY (product_id) REFERENCES products(product_id),
    CONSTRAINT fk_ri_batch FOREIGN KEY (batch_id) REFERENCES batches(batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS return_settlements (
    settlement_id CHAR(36) NOT NULL PRIMARY KEY,
    return_id CHAR(36) NOT NULL UNIQUE,
    agreed_unit_price_basis TEXT NULL,
    paid_qty_value DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    free_qty_adjustment DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    total_value DECIMAL(14,2) NOT NULL,
    method ENUM('CASH_REFUND','ACCOUNT_CREDIT') NOT NULL,
    notes VARCHAR(255) NULL,
    approved_by CHAR(36) NOT NULL,
    settled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rs_ret FOREIGN KEY (return_id) REFERENCES returns(return_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9) التحويل بين الفروع وتقارير الإدارة العامة (Page 5)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS stock_transfers (
    transfer_id CHAR(36) NOT NULL PRIMARY KEY,
    transfer_no VARCHAR(60) NOT NULL UNIQUE,
    from_branch_id CHAR(36) NOT NULL,
    to_branch_id CHAR(36) NOT NULL,
    status ENUM('REQUESTED','HQ_APPROVED','ISSUED','IN_TRANSIT','RECEIVED','RECEIVED_WITH_DIFFERENCES') NOT NULL DEFAULT 'REQUESTED',
    hq_approval_ref VARCHAR(80) NULL,
    hq_approved_by CHAR(36) NULL,
    hq_approved_at DATETIME NULL,
    issue_doc_no VARCHAR(80) NULL,
    issued_at DATETIME NULL,
    receipt_doc_no VARCHAR(80) NULL,
    received_at DATETIME NULL,
    notes TEXT NULL,
    requested_by CHAR(36) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_st_from FOREIGN KEY (from_branch_id) REFERENCES branches(branch_id),
    CONSTRAINT fk_st_to FOREIGN KEY (to_branch_id) REFERENCES branches(branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_transfer_items (
    item_id CHAR(36) NOT NULL PRIMARY KEY,
    transfer_id CHAR(36) NOT NULL,
    product_id CHAR(36) NOT NULL,
    batch_id CHAR(36) NULL,
    sent_qty DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    received_qty DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    damaged_qty DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    difference DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    notes VARCHAR(255) NULL,
    CONSTRAINT fk_sti_transfer FOREIGN KEY (transfer_id) REFERENCES stock_transfers(transfer_id) ON DELETE CASCADE,
    CONSTRAINT fk_sti_prod FOREIGN KEY (product_id) REFERENCES products(product_id),
    CONSTRAINT fk_sti_batch FOREIGN KEY (batch_id) REFERENCES batches(batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hq_report_submissions (
    submission_id CHAR(36) NOT NULL PRIMARY KEY,
    branch_id CHAR(36) NOT NULL,
    branch_manager_id CHAR(36) NOT NULL,
    report_type ENUM('RECEIVED_GOODS','SHORTAGE','DAMAGED') NOT NULL,
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    recipient VARCHAR(150) NOT NULL DEFAULT 'الإدارة العامة',
    delivery_status ENUM('QUEUED','SENT','ARCHIVED','FAILED') NOT NULL DEFAULT 'SENT',
    attachments_json TEXT NULL,
    report_payload_json LONGTEXT NULL,
    notes TEXT NULL,
    generated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at DATETIME NULL,
    CONSTRAINT fk_hrs_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
    CONSTRAINT fk_hrs_bm FOREIGN KEY (branch_manager_id) REFERENCES employees(employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
