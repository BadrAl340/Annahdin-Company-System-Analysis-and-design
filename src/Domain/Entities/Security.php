<?php
// src/Domain/Entities/Security.php - كيانات الأمان والتدقيق (Page 6)

namespace App\Domain\Entities;

class UserAccount {
    public $userId;
    public $employeeId;
    public $username;
    public $passwordHash;
    public $status = 'ACTIVE';
    public $lastLoginAt;
    public $failedAttempts = 0;
    public $lockedUntil;

    public function isActive(): bool { return $this->status === 'ACTIVE'; }

    public function isLocked(string $now): bool {
        return !empty($this->lockedUntil) && $this->lockedUntil > $now;
    }
}

class Role {
    public $roleId;
    public $name;
    public $labelAr;
}

class Permission {
    public $permissionId;
    public $code;
    public $labelAr;
    public $sensitive = false;
}

class RolePermission {
    public $roleId;
    public $permissionId;
    public $scope = 'ALL';
}

class LoginAttempt {
    public $attemptId;
    public $username;
    public $success;
    public $attemptedAt;
    public $ipAddress;
}

class AuditLog {
    public $logId;
    public $userId;
    public $operation;
    public $entityType;
    public $entityId;
    public $oldValue;
    public $newValue;
    public $occurredAt;
    public $ipAddress;
}
