<?php
// src/Services/UserService.php (FR-001..010)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\Security\BCryptPasswordEncoder;
use App\Domain\Security\PasswordPolicyValidator;
use App\Domain\Security\UserPrincipal;
use App\Repositories\UserAccountRepository;

class UserService
{
    private $users;
    private $encoder;
    private $policy;
    private $audit;

    public function __construct()
    {
        $this->users = new UserAccountRepository();
        $this->encoder = new BCryptPasswordEncoder();
        $this->policy = new PasswordPolicyValidator(8, true, true);
        $this->audit = new AuditService();
    }

    public function listAll(): array { return $this->users->listAll(); }

    public function createUser(array $data, UserPrincipal $actor): string
    {
        $username = trim($data['username'] ?? '');
        $password = (string)($data['password'] ?? '');
        $employeeId = trim($data['employee_id'] ?? '') ?: null;
        $roleId = trim($data['role_id'] ?? '');

        if ($username === '') {
            throw new DomainException('اسم المستخدم مطلوب.');
        }
        if ($this->users->existsByUsername($username)) {
            throw new DomainException('اسم المستخدم مسجل مسبقاً.');
        }
        $this->policy->validate($password);

        $userId = Uuid::v4();
        Database::beginTransaction();
        try {
            $this->users->create([
                'user_id' => $userId,
                'employee_id' => $employeeId,
                'username' => $username,
                'password_hash' => $this->encoder->encode($password),
                'status' => 'ACTIVE',
            ]);
            if ($roleId !== '') {
                $this->users->assignRole($userId, $roleId);
            }
            $this->audit->record($actor, 'USER_CREATED', 'UserAccount', $userId, $username, null, ['username' => $username, 'employee_id' => $employeeId]);
            Database::commit();
            return $userId;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function toggleStatus(string $userId, string $newStatus, UserPrincipal $actor): void
    {
        if (!in_array($newStatus, ['ACTIVE', 'SUSPENDED'], true)) {
            throw new DomainException('حالة غير صالحة.');
        }
        $old = $this->users->findById($userId);
        if (!$old) {
            throw new DomainException('المستخدم غير موجود.');
        }
        $this->users->updateStatus($userId, $newStatus);
        $this->audit->record($actor, 'USER_STATUS_CHANGED', 'UserAccount', $userId, $old['username'], ['status' => $old['status']], ['status' => $newStatus]);
    }

    public function assignRole(string $userId, string $roleId, UserPrincipal $actor): void
    {
        $this->users->assignRole($userId, $roleId);
        $this->audit->record($actor, 'ROLE_ASSIGNED', 'UserAccount', $userId, $userId, null, ['role_id' => $roleId]);
    }

    public function revokeRole(string $userId, string $roleId, UserPrincipal $actor): void
    {
        $this->users->revokeRole($userId, $roleId);
        $this->audit->record($actor, 'ROLE_REVOKED', 'UserAccount', $userId, $userId, ['role_id' => $roleId], null);
    }
}
