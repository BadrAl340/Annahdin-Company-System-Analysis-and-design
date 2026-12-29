<?php
// database/install.php - سكربت إنشاء قاعدة البيانات وبذر البيانات الأولية بـ PHP نقي
// التشغيل: php database/install.php

require_once __DIR__ . '/../config/autoload.php';
$config = require __DIR__ . '/../config/config.php';

$dbCfg = $config['db'];
$dsnNoDb = sprintf('mysql:host=%s;port=%s;charset=%s', $dbCfg['host'], $dbCfg['port'], $dbCfg['charset']);

echo "=== تثبيت نظام إدارة عمليات شركة النهدين لتوزيع الأدوية ===\n";

try {
    $pdo = new PDO($dsnNoDb, $dbCfg['username'], $dbCfg['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', $dbCfg['database']);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$dbName}`");
    echo "[OK] قاعدة البيانات جاهزة: {$dbName}\n";

    $schema = file_get_contents(__DIR__ . '/schema.sql');
    $pdo->exec($schema);
    echo "[OK] تم إنشاء الجداول من schema.sql\n";

    // التحقق من وجود بيانات مسبقة
    $existingUsers = (int)$pdo->query("SELECT COUNT(*) FROM user_accounts")->fetchColumn();
    if ($existingUsers > 0 && !in_array('--force', $argv ?? [], true)) {
        echo "[INFO] البيانات الأولية موجودة مسبقاً ({$existingUsers} مستخدم). أعد التشغيل مع --force إن أردت التخطي فقط.\n";
        exit(0);
    }

    function uuid4(): string {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    $pdo->beginTransaction();

    // 1) الإعدادات الافتراضية
    $settings = [
        ['free_goods_rate', '0.30', 'نسبة البضاعة الإضافية المجانية لكل صنف (BR-018)'],
        ['free_goods_rounding', 'FLOOR', 'سياسة تقريب البضاعة الإضافية (OPEN-01): FLOOR/NEAREST/CEILING/BY_PACK'],
        ['doctor_bonus_rate', '0.10', 'نسبة البونص النقدي للدكتور (BR-014)'],
        ['bonus_base', 'BEFORE_DISCOUNT', 'أساس احتساب البونص (OPEN-02): BEFORE_DISCOUNT/AFTER_DISCOUNT'],
        ['custody_deadline_days', '2', 'مهلة إعادة إثبات استلام العميل بالأيام (BR-028)'],
        ['custody_deadline_mode', 'CALENDAR', 'نوع الأيام (OPEN-07): CALENDAR/WORKING'],
        ['batch_strategy', 'FEFO', 'أولوية صرف التشغيلات (OPEN-11): FEFO/FIFO'],
        ['near_expiry_days', '90', 'تنبيه قرب انتهاء الصلاحية بالأيام (FR-096)'],
        ['allow_excess_payment_credit', '1', 'السماح بتسجيل الدفعة الزائدة كرصيد دائن (OPEN-14)'],
        ['adjust_bonus_on_return', '1', 'تعديل استحقاق البونص عند المرتجعات (OPEN-20)'],
    ];
    $st = $pdo->prepare("INSERT IGNORE INTO system_settings (setting_key, setting_value, description) VALUES (?, ?, ?)");
    foreach ($settings as $s) {
        $st->execute($s);
    }

    // 2) الفروع
    $brMain = uuid4();
    $brNorth = uuid4();
    $brHq = uuid4();
    $stBranch = $pdo->prepare("INSERT IGNORE INTO branches (branch_id, code, name, address, phone, is_hq) VALUES (?, ?, ?, ?, ?, ?)");
    $stBranch->execute([$brMain, 'BR-01', 'فرع صنعاء الرئيسي', 'شارع الستين الجنوبي - صنعاء', '01-445566', 0]);
    $stBranch->execute([$brNorth, 'BR-02', 'فرع عدن', 'كريتر - الشارع الرئيسي - عدن', '02-223344', 0]);
    $stBranch->execute([$brHq, 'HQ-00', 'الإدارة العامة', 'المقر الرئيسي - شركة النهدين', '01-550000', 1]);

    // 3) المخازن
    $whMain = uuid4();
    $whNorth = uuid4();
    $stWh = $pdo->prepare("INSERT IGNORE INTO warehouses (warehouse_id, branch_id, name, location) VALUES (?, ?, ?, ?)");
    $stWh->execute([$whMain, $brMain, 'مخزن الأدوية الرئيسي - صنعاء', 'المبنى A - الدور الأرضي']);
    $stWh->execute([$whNorth, $brNorth, 'مخزن الأدوية - عدن', 'مستودع التوزيع الرئيسي']);

    // 4) المناطق
    $regSaba = uuid4();
    $regHadda = uuid4();
    $regTahrir = uuid4();
    $regCrater = uuid4();
    $stReg = $pdo->prepare("INSERT IGNORE INTO regions (region_id, name, description) VALUES (?, ?, ?)");
    $stReg->execute([$regSaba, 'السبعين', 'منطقة مستشفيات ومراكز صحية']);
    $stReg->execute([$regHadda, 'حدة', 'صيدليات وعيادات تخصصية']);
    $stReg->execute([$regTahrir, 'التحرير', 'مركز المدينة']);
    $stReg->execute([$regCrater, 'كريتر', 'منطقة فرع عدن']);

    // 5) الأدوار (Page 6)
    $rolesDef = [
        ['REP', 'مندوب مبيعات', 'تسجيل طلبات العملاء ومتابعة حالتها'],
        ['COL', 'محصّل', 'اعتماد الطلبات، الموثوقية، عهدة البضاعة، التسليم، التحصيل وطلبات المرتجع'],
        ['ACC', 'محاسب', 'إصدار الفواتير والبونص وسندات القبض وإدارة الحسابات والتسويات'],
        ['WH', 'مدير مخازن', 'استلام البضاعة، المخزون والتشغيلات، الصرف، الفحص والتالف وطلبات الإمداد'],
        ['BM', 'مدير فرع', 'الإشراف على الفرع واعتماد طلبات الإمداد وتقارير الإدارة العامة'],
        ['HQ', 'الإدارة العامة', 'اعتماد الإمداد والتحويل بين الفروع والإشراف على كل الفروع'],
        ['ADM', 'مدير النظام', 'إدارة المستخدمين والأدوار والصلاحيات والإعدادات وسجل التدقيق'],
    ];
    $roleIds = [];
    $stRole = $pdo->prepare("INSERT IGNORE INTO roles (role_id, name, label_ar, description) VALUES (?, ?, ?, ?)");
    foreach ($rolesDef as $r) {
        $rid = uuid4();
        $stRole->execute([$rid, $r[0], $r[1], $r[2]]);
        $roleIds[$r[0]] = $rid;
    }

    // 6) الصلاحيات (Page 6 Matrix)
    $permsDef = [
        ['ORDER_CREATE', 'إنشاء وإرسال طلبية', 0],
        ['ORDER_READ', 'عرض الطلبات', 0],
        ['ORDER_REVIEW', 'مراجعة واعتماد/إلغاء الطلبات', 0],
        ['CUSTOMER_READ', 'عرض العملاء', 0],
        ['CUSTOMER_MANAGE', 'إضافة وتعديل العملاء', 0],
        ['CUSTOMER_TRUST_CHANGE', 'تغيير موثوقية العميل', 1],
        ['INVOICE_ISSUE', 'إصدار الفواتير', 0],
        ['INVOICE_READ', 'عرض الفواتير', 0],
        ['INVOICE_CANCEL', 'إلغاء/تصحيح فاتورة (حساس)', 1],
        ['BONUS_MANAGE', 'إدارة البونص النقدي للدكاترة', 0],
        ['INVENTORY_READ', 'عرض المخزون والتشغيلات', 0],
        ['STOCK_RECEIVE', 'استلام بضاعة واردة', 0],
        ['STOCK_ISSUE', 'تجهيز وصرف بضاعة', 0],
        ['STOCK_COUNT', 'جرد المخزون', 0],
        ['DAMAGED_MANAGE', 'إدارة البضاعة التالفة', 0],
        ['CUSTODY_READ', 'عرض عهدة المحصلين', 0],
        ['DELIVERY_PROOF_RECORD', 'تسجيل إثبات استلام العميل', 0],
        ['PAYMENT_COLLECT', 'تحصيل دفعة من العميل', 0],
        ['PAYMENT_RECEIVE', 'استلام وتخصيص الدفعات (حساس)', 1],
        ['ACCOUNT_READ', 'عرض الحسابات والكشوف', 0],
        ['ACCOUNT_SETTLE', 'تسوية حسابات المحصلين (حساس)', 1],
        ['RETURN_REQUEST', 'تسجيل طلب مرتجع', 0],
        ['RETURN_INSPECT', 'فحص البضاعة المرتجعة', 0],
        ['RETURN_SETTLE', 'التسوية المالية للمرتجع (حساس)', 1],
        ['SUPPLY_CREATE', 'إنشاء طلب إمداد', 0],
        ['SUPPLY_BRANCH_DECIDE', 'اعتماد طلب إمداد (مدير الفرع)', 0],
        ['SUPPLY_HQ_DECIDE', 'قرار طلب إمداد (الإدارة العامة)', 0],
        ['TRANSFER_REQUEST', 'طلب/تنفيذ تحويل بين الفروع', 0],
        ['TRANSFER_APPROVE', 'موافقة الإدارة العامة على التحويل', 1],
        ['HQ_REPORT_SEND', 'إرسال تقارير للإدارة العامة', 0],
        ['REPORT_VIEW', 'عرض التقارير ولوحات المتابعة', 0],
        ['AUDIT_VIEW', 'مراجعة سجل التدقيق', 0],
        ['USER_MANAGE', 'إدارة المستخدمين والموظفين', 1],
        ['ROLE_MANAGE', 'إدارة الأدوار والصلاحيات والإعدادات', 1],
    ];
    $permIds = [];
    $stPerm = $pdo->prepare("INSERT IGNORE INTO permissions (permission_id, code, label_ar, is_sensitive) VALUES (?, ?, ?, ?)");
    foreach ($permsDef as $p) {
        $pid = uuid4();
        $stPerm->execute([$pid, $p[0], $p[1], $p[2]]);
        $permIds[$p[0]] = $pid;
    }

    // ربط الأدوار بالصلاحيات ونطاق البيانات (ALL / OWN / ASSIGNED / BRANCH)
    $matrix = [
        'REP' => [
            ['ORDER_CREATE', 'OWN'], ['ORDER_READ', 'OWN'], ['CUSTOMER_READ', 'ALL'],
            ['INVOICE_READ', 'OWN'], ['REPORT_VIEW', 'OWN'],
        ],
        'COL' => [
            ['ORDER_READ', 'ASSIGNED'], ['ORDER_REVIEW', 'ASSIGNED'],
            ['CUSTOMER_READ', 'ALL'], ['CUSTOMER_MANAGE', 'ALL'], ['CUSTOMER_TRUST_CHANGE', 'ALL'],
            ['INVOICE_READ', 'OWN'], ['CUSTODY_READ', 'OWN'], ['DELIVERY_PROOF_RECORD', 'OWN'],
            ['PAYMENT_COLLECT', 'OWN'], ['ACCOUNT_READ', 'OWN'], ['RETURN_REQUEST', 'OWN'],
            ['REPORT_VIEW', 'OWN'],
        ],
        'ACC' => [
            ['ORDER_READ', 'ALL'], ['CUSTOMER_READ', 'ALL'], ['CUSTOMER_MANAGE', 'ALL'],
            ['INVOICE_ISSUE', 'ALL'], ['INVOICE_READ', 'ALL'], ['INVOICE_CANCEL', 'ALL'],
            ['BONUS_MANAGE', 'ALL'], ['PAYMENT_RECEIVE', 'ALL'],
            ['ACCOUNT_READ', 'ALL'], ['ACCOUNT_SETTLE', 'ALL'],
            ['RETURN_SETTLE', 'ALL'], ['REPORT_VIEW', 'ALL'],
        ],
        'WH' => [
            ['INVOICE_READ', 'ALL'], ['INVENTORY_READ', 'BRANCH'],
            ['STOCK_RECEIVE', 'BRANCH'], ['STOCK_ISSUE', 'BRANCH'], ['STOCK_COUNT', 'BRANCH'],
            ['DAMAGED_MANAGE', 'BRANCH'], ['CUSTODY_READ', 'BRANCH'],
            ['RETURN_INSPECT', 'BRANCH'], ['SUPPLY_CREATE', 'BRANCH'],
            ['TRANSFER_REQUEST', 'BRANCH'], ['REPORT_VIEW', 'BRANCH'],
        ],
        'BM' => [
            ['ORDER_READ', 'BRANCH'], ['CUSTOMER_READ', 'ALL'], ['INVOICE_READ', 'BRANCH'],
            ['INVENTORY_READ', 'BRANCH'], ['CUSTODY_READ', 'BRANCH'], ['ACCOUNT_READ', 'BRANCH'],
            ['SUPPLY_BRANCH_DECIDE', 'BRANCH'], ['TRANSFER_REQUEST', 'BRANCH'],
            ['HQ_REPORT_SEND', 'BRANCH'], ['REPORT_VIEW', 'BRANCH'], ['AUDIT_VIEW', 'BRANCH'],
        ],
        'HQ' => [
            ['ORDER_READ', 'ALL'], ['CUSTOMER_READ', 'ALL'], ['INVOICE_READ', 'ALL'],
            ['INVENTORY_READ', 'ALL'], ['SUPPLY_HQ_DECIDE', 'ALL'],
            ['TRANSFER_APPROVE', 'ALL'], ['TRANSFER_REQUEST', 'ALL'],
            ['REPORT_VIEW', 'ALL'], ['AUDIT_VIEW', 'ALL'],
        ],
        'ADM' => array_map(function ($p) { return [$p[0], 'ALL']; }, $permsDef),
    ];

    $stRP = $pdo->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id, scope) VALUES (?, ?, ?)");
    foreach ($matrix as $rName => $list) {
        foreach ($list as $item) {
            $stRP->execute([$roleIds[$rName], $permIds[$item[0]], $item[1]]);
        }
    }

    // 7) الموظفين وحسابات المستخدمين (كلمة المرور الافتراضية لجميع الحسابات التجريبية: Nahdain@2026)
    $defaultPasswordHash = password_hash('Nahdain@2026', PASSWORD_BCRYPT);
    $employeesSeed = [
        ['admin',     'ADM', $brMain,  'م. طارق الهمداني',  'مدير النظام',     'SYSTEM_ADMIN',      '770000001'],
        ['branch_mgr','BM',  $brMain,  'أ. خالد النهدي',    'مدير الفرع',      'BRANCH_MANAGER',    '770000002'],
        ['hq_admin',  'HQ',  $brHq,    'د. فهد باوزير',     'مدير الإدارة العامة', 'HQ_ADMIN',       '770000003'],
        ['accountant','ACC', $brMain,  'أ. سالم باحميد',    'محاسب الفرع',     'ACCOUNTANT',        '770000004'],
        ['warehouse', 'WH',  $brMain,  'أ. محمد العولقي',   'مدير المخازن',    'WAREHOUSE_MANAGER', '770000005'],
        ['collector1','COL', $brMain,  'أ. علي السقاف',     'محصّل مبيعات',    'COLLECTOR',         '770000006'],
        ['collector2','COL', $brMain,  'أ. عمر الحداد',     'محصّل مبيعات',    'COLLECTOR',         '770000007'],
        ['rep1',      'REP', $brMain,  'أ. يوسف المقطري',   'مندوب مبيعات',    'SALES_REP',         '770000008'],
        ['wh_aden',   'WH',  $brNorth, 'أ. نبيل اليافعي',   'مدير مخازن عدن',  'WAREHOUSE_MANAGER', '770000009'],
    ];

    $empIds = [];
    $userIds = [];
    $stEmp = $pdo->prepare("INSERT INTO employees (employee_id, branch_id, full_name, phone, job_title, employee_role, status) VALUES (?, ?, ?, ?, ?, ?, 'ACTIVE')");
    $stUsr = $pdo->prepare("INSERT INTO user_accounts (user_id, employee_id, username, password_hash, status) VALUES (?, ?, ?, ?, 'ACTIVE')");
    $stUR  = $pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
    $stAcc = $pdo->prepare("INSERT INTO accounts (account_id, account_type, owner_id, account_code, balance) VALUES (?, ?, ?, ?, 0.00)");

    foreach ($employeesSeed as $i => $e) {
        $eid = uuid4();
        $uid = uuid4();
        $stEmp->execute([$eid, $e[2], $e[3], $e[6], $e[4], $e[5]]);
        $stUsr->execute([$uid, $eid, $e[0], $defaultPasswordHash]);
        $stUR->execute([$uid, $roleIds[$e[1]]]);
        $empIds[$e[0]] = $eid;
        $userIds[$e[0]] = $uid;

        if ($e[5] === 'COLLECTOR') {
            $stAcc->execute([uuid4(), 'COLLECTOR', $eid, 'COL-ACC-' . ($i + 1)]);
        }
    }

    // ربط المندوب والمحصلين بالمناطق
    $stER = $pdo->prepare("INSERT IGNORE INTO employee_regions (employee_id, region_id) VALUES (?, ?)");
    $stER->execute([$empIds['rep1'], $regSaba]);
    $stER->execute([$empIds['rep1'], $regHadda]);
    $stER->execute([$empIds['collector1'], $regSaba]);
    $stER->execute([$empIds['collector1'], $regTahrir]);
    $stER->execute([$empIds['collector2'], $regHadda]);

    // 8) الدكاترة (للبونص النقدي 10%)
    $doc1 = uuid4();
    $doc2 = uuid4();
    $stDoc = $pdo->prepare("INSERT INTO doctors (doctor_id, name, specialty, phone, sales_rep_id, status) VALUES (?, ?, ?, ?, ?, 'ACTIVE')");
    $stDoc->execute([$doc1, 'د. عبدالله الحميري', 'باطنية وقلب', '771122334', $empIds['rep1']]);
    $stDoc->execute([$doc2, 'د. سامي الكاف', 'أطفال', '771122335', $empIds['rep1']]);

    // 9) العملاء (متعددي المحصلين BR-033)
    $cust1 = uuid4();
    $cust2 = uuid4();
    $cust3 = uuid4();
    $stCust = $pdo->prepare("INSERT INTO customers (customer_id, code, name, type, region_id, address, phone, trust_status, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVE')");
    $stCust->execute([$cust1, 'CUS-001', 'مستشفى النور التخصصي', 'HOSPITAL', $regSaba, 'جولة السبعين - صنعاء', '01-334455', 'TRUSTED']);
    $stCust->execute([$cust2, 'CUS-002', 'صيدلية الشفاء الحديثة', 'PHARMACY', $regHadda, 'شارع حدة العام', '772233445', 'TRUSTED']);
    $stCust->execute([$cust3, 'CUS-003', 'مركز الأمل الصحي', 'HEALTH_CENTER', $regTahrir, 'شارع القيادة', '01-278899', 'UNTRUSTED']);

    $stAcc->execute([uuid4(), 'CUSTOMER', $cust1, 'CUS-ACC-001']);
    $stAcc->execute([uuid4(), 'CUSTOMER', $cust2, 'CUS-ACC-002']);
    $stAcc->execute([uuid4(), 'CUSTOMER', $cust3, 'CUS-ACC-003']);

    // علاقة العميل بأكثر من محصل (FR-019 / BR-033)
    $stCCR = $pdo->prepare("INSERT INTO customer_collector_relations (relation_id, customer_id, collector_id, valid_from, active, notes) VALUES (?, ?, ?, ?, 1, ?)");
    $stCCR->execute([uuid4(), $cust1, $empIds['collector1'], date('Y-m-d', strtotime('-180 days')), 'المحصل الرئيسي للطلبات الحكومية']);
    $stCCR->execute([uuid4(), $cust1, $empIds['collector2'], date('Y-m-d', strtotime('-90 days')), 'محصل إضافي لطلبات الطوارئ']);
    $stCCR->execute([uuid4(), $cust2, $empIds['collector2'], date('Y-m-d', strtotime('-120 days')), 'تغطية منطقة حدة']);
    $stCCR->execute([uuid4(), $cust3, $empIds['collector1'], date('Y-m-d', strtotime('-60 days')), 'متابعة مديونية سابقة']);

    // 10) الموردين
    $sup1 = uuid4();
    $sup2 = uuid4();
    $stSup = $pdo->prepare("INSERT INTO suppliers (supplier_id, name, phone, address) VALUES (?, ?, ?, ?)");
    $stSup->execute([$sup1, 'الشركة الوطنية لصناعة الأدوية', '01-600700', 'المنطقة الصناعية - صنعاء']);
    $stSup->execute([$sup2, 'مؤسسة الخليج للتوريدات الدوائية', '02-500600', 'المنطقة الحرة - عدن']);

    // 11) الأصناف والتشغيلات والمخزون (مع تشغيلة قريبة الانتهاء وتشغيلة منتهية لاختبار FEFO/FR-097)
    $productsSeed = [
        ['MED-101', 'أموكسيسيلين 500 ملجم (كبسول)', 'علبة', 1500.00, 10],
        ['MED-102', 'باراسيتامول 500 ملجم (أقراص)', 'علبة', 600.00, 20],
        ['MED-103', 'أوميبرازول 20 ملجم (كبسول)', 'علبة', 2200.00, 14],
        ['MED-104', 'أزيثرومايسين 500 ملجم (أقراص)', 'علبة', 1800.00, 6],
        ['MED-105', 'محلول ملحي وريدي 500 مل', 'قارورة', 900.00, 1],
    ];
    $prodIds = [];
    $stProd = $pdo->prepare("INSERT INTO products (product_id, code, name, unit, unit_price, pack_size, active) VALUES (?, ?, ?, ?, ?, ?, 1)");
    $stBatch = $pdo->prepare("INSERT INTO batches (batch_id, product_id, batch_no, production_date, expiry_date) VALUES (?, ?, ?, ?, ?)");
    $stInv = $pdo->prepare("INSERT INTO inventory (inventory_id, warehouse_id, product_id, batch_id, status, quantity) VALUES (?, ?, ?, ?, 'AVAILABLE', ?)");
    $stMov = $pdo->prepare("INSERT INTO stock_movements (movement_id, inventory_id, warehouse_id, product_id, batch_id, movement_type, quantity, ref_doc_type, ref_doc_no, notes, performed_by) VALUES (?, ?, ?, ?, ?, 'RECEIPT', ?, 'OPENING', 'OPEN-2026', 'رصيد افتتاحي', ?)");

    foreach ($productsSeed as $idx => $p) {
        $pid = uuid4();
        $stProd->execute([$pid, $p[0], $p[1], $p[2], $p[3], $p[4]]);
        $prodIds[$p[0]] = $pid;

        // تشغيلة أقدم (قريبة الانتهاء)
        $b1 = uuid4();
        $exp1 = $idx === 1 ? date('Y-m-d', strtotime('+45 days')) : date('Y-m-d', strtotime('+120 days'));
        $stBatch->execute([$b1, $pid, 'B' . ($idx + 1) . '-25A', date('Y-m-d', strtotime('-240 days')), $exp1]);
        $inv1 = uuid4();
        $stInv->execute([$inv1, $whMain, $pid, $b1, 150.000]);
        $stMov->execute([uuid4(), $inv1, $whMain, $pid, $b1, 150.000, $userIds['warehouse']]);

        // تشغيلة أحدث (أطول صلاحية)
        $b2 = uuid4();
        $stBatch->execute([$b2, $pid, 'B' . ($idx + 1) . '-26B', date('Y-m-d', strtotime('-60 days')), date('Y-m-d', strtotime('+540 days'))]);
        $inv2 = uuid4();
        $stInv->execute([$inv2, $whMain, $pid, $b2, 400.000]);
        $stMov->execute([uuid4(), $inv2, $whMain, $pid, $b2, 400.000, $userIds['warehouse']]);

        // كمية في فرع عدن لاختبار عزل مخزون الفروع والتحويل بين الفروع
        $invAden = uuid4();
        $stInv->execute([$invAden, $whNorth, $pid, $b2, 120.000]);
        $stMov->execute([uuid4(), $invAden, $whNorth, $pid, $b2, 120.000, $userIds['wh_aden']]);
    }

    // تشغيلة منتهية الصلاحية للتحقق من منع الصرف (FR-097)
    $bExp = uuid4();
    $stBatch->execute([$bExp, $prodIds['MED-101'], 'B1-EXP-24', '2024-01-01', '2025-11-30']);
    $invExp = uuid4();
    $stInv->execute([$invExp, $whMain, $prodIds['MED-101'], $bExp, 25.000]);

    // سجل تدقيق أولي
    $stAudit = $pdo->prepare("INSERT INTO audit_logs (log_id, user_id, username, operation, entity_type, entity_id, ref_no, new_value, ip_address) VALUES (?, ?, 'admin', 'SYSTEM_INSTALL', 'System', 'INIT', 'INIT-001', ?, '127.0.0.1')");
    $stAudit->execute([uuid4(), $userIds['admin'], json_encode(['status' => 'installed', 'branches' => 3, 'products' => 5], JSON_UNESCAPED_UNICODE)]);

    $pdo->commit();

    echo "[OK] تم بذر البيانات الأولية بنجاح!\n";
    echo "-----------------------------------------------------------------\n";
    echo "كلمة المرور الافتراضية لجميع الحسابات التجريبية: Nahdain@2026\n";
    echo "المستخدمون:\n";
    echo "  admin      -> مدير النظام (كامل الصلاحيات)\n";
    echo "  branch_mgr -> مدير فرع صنعاء\n";
    echo "  hq_admin   -> الإدارة العامة\n";
    echo "  accountant -> المحاسب\n";
    echo "  warehouse  -> مدير مخازن صنعاء\n";
    echo "  collector1 -> المحصل الأول (علي السقاف)\n";
    echo "  collector2 -> المحصل الثاني (عمر الحداد)\n";
    echo "  rep1       -> مندوب المبيعات (يوسف المقطري)\n";
    echo "  wh_aden    -> مدير مخازن فرع عدن\n";
    echo "-----------------------------------------------------------------\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "[ERROR] " . $e->getMessage() . "\n";
    exit(1);
}
