<?php
// src/Domain/Security/UserPrincipal.php - سياق المستخدم المصادق عليه (Page 6)

namespace App\Domain\Security;

class UserPrincipal
{
    /** @var string */
    public $userId;
    /** @var string */
    public $username;
    /** @var string|null */
    public $employeeId;
    /** @var string */
    public $fullName;
    /** @var string|null */
    public $branchId;
    /** @var string|null */
    public $branchName;
    /** @var bool */
    public $isHqBranch;
    /** @var array */
    public $roles; // ['REP', 'COL', ...]
    /** @var array */
    public $roleLabels;
    /** @var array */
    public $grants; // ['ORDER_READ' => 'OWN', 'INVOICE_ISSUE' => 'ALL', ...]
    /** @var bool */
    public $enabled;

    public function __construct(array $data)
    {
        $this->userId = (string)$data['user_id'];
        $this->username = (string)$data['username'];
        $this->employeeId = $data['employee_id'] ?? null;
        $this->fullName = (string)($data['full_name'] ?? $data['username']);
        $this->branchId = $data['branch_id'] ?? null;
        $this->branchName = $data['branch_name'] ?? null;
        $this->isHqBranch = !empty($data['is_hq']);
        $this->roles = $data['roles'] ?? [];
        $this->roleLabels = $data['role_labels'] ?? [];
        $this->grants = $data['grants'] ?? [];
        $this->enabled = ($data['status'] ?? 'ACTIVE') === 'ACTIVE';
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roles, true);
    }

    public function hasPermission(string $code): bool
    {
        return isset($this->grants[$code]);
    }

    public function scopeOf(string $code): ?string
    {
        return $this->grants[$code] ?? null;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('ADM');
    }

    public function isHq(): bool
    {
        return $this->hasRole('HQ') || $this->isAdmin();
    }
}
