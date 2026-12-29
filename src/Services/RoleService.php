<?php
// src/Services/RoleService.php (FR-004, NFR-003)

namespace App\Services;

use App\Core\DomainException;
use App\Domain\Security\UserPrincipal;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;

class RoleService
{
    private $roles;
    private $perms;
    private $audit;

    public function __construct()
    {
        $this->roles = new RoleRepository();
        $this->perms = new PermissionRepository();
        $this->audit = new AuditService();
    }

    public function listRoles(): array { return $this->roles->listAll(); }
    public function listPermissions(): array { return $this->perms->listAll(); }
    public function getRolePermissions(string $roleId): array { return $this->roles->getRolePermissions($roleId); }

    public function setPermissions(string $roleId, array $grants, UserPrincipal $actor): void
    {
        $role = $this->roles->findById($roleId);
        if (!$role) {
            throw new DomainException('الدور غير موجود.');
        }
        $old = $this->roles->getRolePermissions($roleId);
        $this->roles->setPermissions($roleId, $grants);
        $this->audit->record($actor, 'ROLE_PERMISSIONS_UPDATED', 'Role', $roleId, $role['name'], $old, $grants);
    }
}
