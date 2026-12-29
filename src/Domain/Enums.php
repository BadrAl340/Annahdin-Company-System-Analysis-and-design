<?php
// src/Domain/Enums.php - جميع التعدادات من مخطط الأصناف مع تسميات عربية واضحة (NFR-026/032)

namespace App\Domain;

class CustomerType {
    const HOSPITAL = 'HOSPITAL';
    const HEALTH_CENTER = 'HEALTH_CENTER';
    const PHARMACY = 'PHARMACY';
    const OTHER = 'OTHER';

    public static function labels(): array {
        return [
            self::HOSPITAL => 'مستشفى',
            self::HEALTH_CENTER => 'مركز صحي',
            self::PHARMACY => 'صيدلية',
            self::OTHER => 'أخرى',
        ];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class TrustStatus {
    const TRUSTED = 'TRUSTED';
    const UNTRUSTED = 'UNTRUSTED';

    public static function labels(): array {
        return [self::TRUSTED => 'موثوق', self::UNTRUSTED => 'غير موثوق'];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class EmployeeStatus {
    const ACTIVE = 'ACTIVE';
    const SUSPENDED = 'SUSPENDED';

    public static function labels(): array {
        return [self::ACTIVE => 'نشط', self::SUSPENDED => 'موقوف'];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class OrderStatus {
    const DRAFT = 'DRAFT';
    const SUBMITTED = 'SUBMITTED';
    const UNDER_REVIEW = 'UNDER_REVIEW';
    const APPROVED = 'APPROVED';
    const CANCELLED = 'CANCELLED';
    const INVOICED = 'INVOICED';
    const IN_PREPARATION = 'IN_PREPARATION';
    const DELIVERED = 'DELIVERED';

    public static function labels(): array {
        return [
            self::DRAFT => 'مسودة',
            self::SUBMITTED => 'مرسلة للمحصل',
            self::UNDER_REVIEW => 'قيد المراجعة',
            self::APPROVED => 'معتمدة',
            self::CANCELLED => 'ملغاة',
            self::INVOICED => 'مفوترة',
            self::IN_PREPARATION => 'قيد التجهيز',
            self::DELIVERED => 'مسلّمة',
        ];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class InvoiceStatus {
    const ISSUED = 'ISSUED';
    const AWAITING_PROOF = 'AWAITING_PROOF';
    const PROOF_CONFIRMED = 'PROOF_CONFIRMED';
    const GOODS_RETURNED = 'GOODS_RETURNED';
    const CANCELLED = 'CANCELLED';

    public static function labels(): array {
        return [
            self::ISSUED => 'صادرة',
            self::AWAITING_PROOF => 'بانتظار إثبات الاستلام',
            self::PROOF_CONFIRMED => 'مثبتة الاستلام',
            self::GOODS_RETURNED => 'أعيدت البضاعة',
            self::CANCELLED => 'ملغاة',
        ];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class CopyType {
    const WAREHOUSE = 'WAREHOUSE';
    const CUSTOMER = 'CUSTOMER';
    const ARCHIVE = 'ARCHIVE';
    const GENERAL_ADMIN = 'GENERAL_ADMIN';

    public static function labels(): array {
        return [
            self::WAREHOUSE => 'نسخة المخازن',
            self::CUSTOMER => 'نسخة العميل (عبر المحصل)',
            self::ARCHIVE => 'نسخة الأرشفة (عبر المحصل)',
            self::GENERAL_ADMIN => 'نسخة الإدارة العامة (عبر المحصل)',
        ];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class BonusStatus {
    const ACCRUED = 'ACCRUED';
    const ADJUSTED = 'ADJUSTED';
    const PAID = 'PAID';

    public static function labels(): array {
        return [self::ACCRUED => 'مستحق (لم يُصرف)', self::ADJUSTED => 'معدّل بسبب مرتجع', self::PAID => 'مصروف'];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class PayPeriod {
    const MONTHLY = 'MONTHLY';
    const YEARLY = 'YEARLY';

    public static function labels(): array {
        return [self::MONTHLY => 'شهري', self::YEARLY => 'سنوي'];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class RoundingPolicy {
    const FLOOR = 'FLOOR';
    const NEAREST = 'NEAREST';
    const CEILING = 'CEILING';
    const BY_PACK = 'BY_PACK';

    public static function labels(): array {
        return [
            self::FLOOR => 'تقريب للأسفل (Floor)',
            self::NEAREST => 'أقرب عدد صحيح (Nearest)',
            self::CEILING => 'تقريب للأعلى (Ceiling)',
            self::BY_PACK => 'حسب حجم العبوة (By Pack)',
        ];
    }
}

class StockStatus {
    const AVAILABLE = 'AVAILABLE';
    const RESERVED = 'RESERVED';
    const DAMAGED = 'DAMAGED';
    const RETURN_UNDER_INSPECTION = 'RETURN_UNDER_INSPECTION';
    const QUARANTINED = 'QUARANTINED';

    public static function labels(): array {
        return [
            self::AVAILABLE => 'متاح للبيع',
            self::RESERVED => 'محجوز',
            self::DAMAGED => 'تالف',
            self::RETURN_UNDER_INSPECTION => 'مرتجع قيد الفحص',
            self::QUARANTINED => 'معزول',
        ];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class MovementType {
    const RECEIPT = 'RECEIPT';
    const ISSUE = 'ISSUE';
    const RETURN_IN = 'RETURN_IN';
    const DAMAGE = 'DAMAGE';
    const TRANSFER_OUT = 'TRANSFER_OUT';
    const TRANSFER_IN = 'TRANSFER_IN';
    const COUNT_ADJUSTMENT = 'COUNT_ADJUSTMENT';

    public static function labels(): array {
        return [
            self::RECEIPT => 'استلام وارد',
            self::ISSUE => 'صرف مبيعات',
            self::RETURN_IN => 'إرجاع مقبول للمخزون',
            self::DAMAGE => 'عزل تالف',
            self::TRANSFER_OUT => 'تحويل صادر',
            self::TRANSFER_IN => 'تحويل وارد',
            self::COUNT_ADJUSTMENT => 'تسوية جرد',
        ];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class CustodyStatus {
    const IN_CUSTODY = 'IN_CUSTODY';
    const PROOF_CONFIRMED = 'PROOF_CONFIRMED';
    const RETURNED_TO_STORE = 'RETURNED_TO_STORE';
    const PARTIALLY_SETTLED = 'PARTIALLY_SETTLED';
    const CLOSED = 'CLOSED';

    public static function labels(): array {
        return [
            self::IN_CUSTODY => 'في عهدة المحصل',
            self::PROOF_CONFIRMED => 'مثبت التسليم للعميل',
            self::RETURNED_TO_STORE => 'أعيدت للمخزن',
            self::PARTIALLY_SETTLED => 'مسوّاة جزئياً',
            self::CLOSED => 'مغلقة',
        ];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class ProofType {
    const SIGNATURE = 'SIGNATURE';
    const SIGNED_INVOICE_IMAGE = 'SIGNED_INVOICE_IMAGE';
    const SIGNED_INVOICE_ORIGINAL = 'SIGNED_INVOICE_ORIGINAL';

    public static function labels(): array {
        return [
            self::SIGNATURE => 'توقيع العميل الإلكتروني',
            self::SIGNED_INVOICE_IMAGE => 'صورة الفاتورة الموقّعة',
            self::SIGNED_INVOICE_ORIGINAL => 'الأصل الورقي الموقّع',
        ];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class GoodsCondition {
    const GOOD = 'GOOD';
    const DAMAGED = 'DAMAGED';
    const NON_CONFORMING = 'NON_CONFORMING';

    public static function labels(): array {
        return [self::GOOD => 'سليمة', self::DAMAGED => 'تالفة', self::NON_CONFORMING => 'غير مطابقة'];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class SourceType {
    const SUPPLIER = 'SUPPLIER';
    const GENERAL_ADMIN = 'GENERAL_ADMIN';
    const TRANSFER = 'TRANSFER';

    public static function labels(): array {
        return [self::SUPPLIER => 'مورد', self::GENERAL_ADMIN => 'الإدارة العامة', self::TRANSFER => 'تحويل بين الفروع'];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class DamageSource {
    const RECEIPT = 'RECEIPT';
    const RETURN_SOURCE = 'RETURN';
    const STORAGE = 'STORAGE';
    const TRANSFER = 'TRANSFER';

    public static function labels(): array {
        return [self::RECEIPT => 'عند الاستلام', self::RETURN_SOURCE => 'مرتجع تالف', self::STORAGE => 'التخزين', self::TRANSFER => 'التحويل'];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class DamageStatus {
    const QUARANTINED = 'QUARANTINED';
    const DISPOSED = 'DISPOSED';
    const RETURNED_TO_SUPPLIER = 'RETURNED_TO_SUPPLIER';

    public static function labels(): array {
        return [self::QUARANTINED => 'معزول', self::DISPOSED => 'تم الإتلاف', self::RETURNED_TO_SUPPLIER => 'أعيد للمورد'];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class PaymentStatus {
    const COLLECTED = 'COLLECTED';
    const RECEIVED = 'RECEIVED';
    const PARTIALLY_ALLOCATED = 'PARTIALLY_ALLOCATED';
    const ALLOCATED = 'ALLOCATED';

    public static function labels(): array {
        return [
            self::COLLECTED => 'محصّلة لدى المحصل',
            self::RECEIVED => 'مستلمة لدى المحاسب',
            self::PARTIALLY_ALLOCATED => 'موزعة جزئياً',
            self::ALLOCATED => 'موزعة بالكامل',
        ];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class TxType {
    const CUSTODY_ISSUE = 'CUSTODY_ISSUE';
    const INVOICE = 'INVOICE';
    const PAYMENT = 'PAYMENT';
    const RETURN_SETTLEMENT = 'RETURN_SETTLEMENT';
    const ADJUSTMENT = 'ADJUSTMENT';
    const PERIOD_SETTLEMENT = 'PERIOD_SETTLEMENT';

    public static function labels(): array {
        return [
            self::CUSTODY_ISSUE => 'قيد عهدة بضاعة مصروفة',
            self::INVOICE => 'فاتورة مبيعات',
            self::PAYMENT => 'دفعة / سند قبض',
            self::RETURN_SETTLEMENT => 'تسوية مرتجع',
            self::ADJUSTMENT => 'تسوية / تعديل',
            self::PERIOD_SETTLEMENT => 'تسوية دورية',
        ];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class ReturnStatus {
    const REQUESTED = 'REQUESTED';
    const HANDED_TO_WAREHOUSE = 'HANDED_TO_WAREHOUSE';
    const UNDER_INSPECTION = 'UNDER_INSPECTION';
    const INSPECTED = 'INSPECTED';
    const SETTLED = 'SETTLED';
    const REJECTED = 'REJECTED';

    public static function labels(): array {
        return [
            self::REQUESTED => 'طلب مرتجع',
            self::HANDED_TO_WAREHOUSE => 'سُلّم للمخزن',
            self::UNDER_INSPECTION => 'قيد الفحص',
            self::INSPECTED => 'تم الفحص',
            self::SETTLED => 'مسوّى مالياً',
            self::REJECTED => 'مرفوض',
        ];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class InspectionResult {
    const RESTOCK = 'RESTOCK';
    const DAMAGED = 'DAMAGED';
    const REJECTED = 'REJECTED';

    public static function labels(): array {
        return [self::RESTOCK => 'صالح لإعادة التخزين', self::DAMAGED => 'تالف (يُعزل)', self::REJECTED => 'مرفوض'];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class SettlementMethod {
    const CASH_REFUND = 'CASH_REFUND';
    const ACCOUNT_CREDIT = 'ACCOUNT_CREDIT';

    public static function labels(): array {
        return [self::CASH_REFUND => 'رد نقدي للعميل', self::ACCOUNT_CREDIT => 'تخفيض رصيد العميل'];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class SupplyStatus {
    const DRAFT = 'DRAFT';
    const WITH_BRANCH_MANAGER = 'WITH_BRANCH_MANAGER';
    const RETURNED_FOR_EDIT = 'RETURNED_FOR_EDIT';
    const REJECTED_BY_BRANCH = 'REJECTED_BY_BRANCH';
    const SENT_TO_HQ = 'SENT_TO_HQ';
    const ACCEPTED = 'ACCEPTED';
    const REJECTED_BY_HQ = 'REJECTED_BY_HQ';
    const RECEIVED = 'RECEIVED';

    public static function labels(): array {
        return [
            self::DRAFT => 'مسودة',
            self::WITH_BRANCH_MANAGER => 'بانتظار مدير الفرع',
            self::RETURNED_FOR_EDIT => 'معاد للتعديل',
            self::REJECTED_BY_BRANCH => 'مرفوض من الفرع',
            self::SENT_TO_HQ => 'مُرسل للإدارة العامة',
            self::ACCEPTED => 'مقبول من الإدارة العامة',
            self::REJECTED_BY_HQ => 'مرفوض من الإدارة العامة',
            self::RECEIVED => 'تم الاستلام',
        ];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class TransferStatus {
    const REQUESTED = 'REQUESTED';
    const HQ_APPROVED = 'HQ_APPROVED';
    const ISSUED = 'ISSUED';
    const IN_TRANSIT = 'IN_TRANSIT';
    const RECEIVED = 'RECEIVED';
    const RECEIVED_WITH_DIFFERENCES = 'RECEIVED_WITH_DIFFERENCES';

    public static function labels(): array {
        return [
            self::REQUESTED => 'بانتظار موافقة الإدارة العامة',
            self::HQ_APPROVED => 'معتمد من الإدارة العامة',
            self::ISSUED => 'تم إخراجه من المرسل',
            self::IN_TRANSIT => 'قيد النقل',
            self::RECEIVED => 'مكتمل الاستلام',
            self::RECEIVED_WITH_DIFFERENCES => 'مستلم مع فروقات',
        ];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}

class HqReportType {
    const RECEIVED_GOODS = 'RECEIVED_GOODS';
    const SHORTAGE = 'SHORTAGE';
    const DAMAGED = 'DAMAGED';

    public static function labels(): array {
        return [
            self::RECEIVED_GOODS => 'تقرير البضاعة المستلمة',
            self::SHORTAGE => 'تقرير النواقص',
            self::DAMAGED => 'تقرير البضاعة التالفة',
        ];
    }
    public static function label(string $v): string { return self::labels()[$v] ?? $v; }
}
