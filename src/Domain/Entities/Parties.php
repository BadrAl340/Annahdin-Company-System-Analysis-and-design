<?php
// src/Domain/Entities/Parties.php - كيانات الأطراف والفروع والموظفين والعملاء (Page 1)

namespace App\Domain\Entities;

use App\Core\DomainException;
use App\Domain\EmployeeStatus;
use App\Domain\TrustStatus;

class Branch {
    public $branchId;
    public $code;
    public $name;
    public $address;
    public $phone;
    public $isHq = false;
}

class Region {
    public $regionId;
    public $name;
    public $description;
}

abstract class Employee {
    public $employeeId;
    public $branchId;
    public $fullName;
    public $phone;
    public $jobTitle;
    public $employeeRole;
    public $status = EmployeeStatus::ACTIVE;

    public function activate(): void { $this->status = EmployeeStatus::ACTIVE; }
    public function deactivate(): void { $this->status = EmployeeStatus::SUSPENDED; } // لا يُحذف السجل التاريخي (FR-007)
}

class SalesRepresentative extends Employee { public $employeeRole = 'SALES_REP'; }
class Collector extends Employee { public $employeeRole = 'COLLECTOR'; }
class Accountant extends Employee { public $employeeRole = 'ACCOUNTANT'; }
class WarehouseManager extends Employee { public $employeeRole = 'WAREHOUSE_MANAGER'; }
class BranchManager extends Employee { public $employeeRole = 'BRANCH_MANAGER'; }

class Customer {
    public $customerId;
    public $code;
    public $name;
    public $type;
    public $regionId;
    public $address;
    public $phone;
    public $trustStatus = TrustStatus::TRUSTED;
    public $status = 'ACTIVE';

    public function isTrusted(): bool { return $this->trustStatus === TrustStatus::TRUSTED; }

    public function changeTrust(string $newStatus, string $reason): void {
        if (!in_array($newStatus, [TrustStatus::TRUSTED, TrustStatus::UNTRUSTED], true)) {
            throw new DomainException('حالة الموثوقية غير صالحة.');
        }
        if (trim($reason) === '') {
            throw new DomainException('يجب توثيق سبب تغيير حالة موثوقية العميل (FR-051).');
        }
        $this->trustStatus = $newStatus;
    }
}

class CustomerCollectorRelation {
    public $relationId;
    public $customerId;
    public $collectorId;
    public $validFrom;
    public $validTo;
    public $active = true;

    public function close(string $date): void {
        $this->validTo = $date;
        $this->active = false;
    }
}

class TrustStatusChange {
    public $changeId;
    public $customerId;
    public $oldStatus;
    public $newStatus;
    public $reason;
    public $changedBy;
    public $changedAt;
}
