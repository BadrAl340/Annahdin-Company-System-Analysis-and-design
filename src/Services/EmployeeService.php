<?php
// src/Services/EmployeeService.php (FR-007, FR-021..024)

namespace App\Services;

use App\Config\Database;
use App\Core\DomainException;
use App\Core\Uuid;
use App\Domain\Security\UserPrincipal;
use App\Repositories\AccountRepository;
use App\Repositories\BranchRepository;
use App\Repositories\EmployeeRepository;
use App\Repositories\RegionRepository;

class EmployeeService
{
    private $employees;
    private $branches;
    private $regions;
    private $accounts;
    private $audit;

    public function __construct()
    {
        $this->employees = new EmployeeRepository();
        $this->branches = new BranchRepository();
        $this->regions = new RegionRepository();
        $this->accounts = new AccountRepository();
        $this->audit = new AuditService();
    }

    public function listAll(?string $role = null, ?string $branchId = null): array { return $this->employees->listAll($role, $branchId); }
    public function activeCollectors(): array { return $this->employees->findActiveByRole('COLLECTOR'); }
    public function activeSalesReps(): array { return $this->employees->findActiveByRole('SALES_REP'); }
    public function listBranches(): array { return $this->branches->listAll(); }
    public function listRegions(): array { return $this->regions->listAll(); }

    public function create(array $d, UserPrincipal $actor): string
    {
        if (empty(trim($d['full_name'] ?? '')) || empty($d['branch_id']) || empty($d['employee_role'])) {
            throw new DomainException('يرجى إدخال اسم الموظف والفرع والدور الوظيفي.');
        }
        $id = Uuid::v4();
        Database::beginTransaction();
        try {
            $this->employees->create([
                'employee_id' => $id,
                'branch_id' => $d['branch_id'],
                'full_name' => trim($d['full_name']),
                'phone' => trim($d['phone'] ?? ''),
                'job_title' => trim($d['job_title'] ?? $d['employee_role']),
                'employee_role' => $d['employee_role'],
            ]);
            // إنشاء حساب مالي مستقل تلقائياً للمحصّل (BR-031 / FR-133)
            if ($d['employee_role'] === 'COLLECTOR') {
                $this->accounts->create([
                    'account_id' => Uuid::v4(),
                    'account_type' => 'COLLECTOR',
                    'owner_id' => $id,
                    'account_code' => 'COL-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)),
                ]);
            }
            if (!empty($d['region_ids']) && is_array($d['region_ids'])) {
                $this->employees->assignRegions($id, $d['region_ids']);
            }
            $this->audit->record($actor, 'EMPLOYEE_CREATED', 'Employee', $id, $d['full_name'], null, $d);
            Database::commit();
            return $id;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function toggleStatus(string $employeeId, string $status, UserPrincipal $actor): void
    {
        $emp = $this->employees->findById($employeeId);
        if (!$emp) {
            throw new DomainException('الموظف غير موجود.');
        }
        $this->employees->updateStatus($employeeId, $status);
        $this->audit->record($actor, 'EMPLOYEE_STATUS_CHANGED', 'Employee', $employeeId, $emp['full_name'], ['status' => $emp['status']], ['status' => $status]);
    }

    public function createBranch(array $d, UserPrincipal $actor): string
    {
        $id = Uuid::v4();
        $this->branches->create([
            'branch_id' => $id,
            'code' => strtoupper(trim($d['code'] ?? '')),
            'name' => trim($d['name'] ?? ''),
            'address' => trim($d['address'] ?? ''),
            'phone' => trim($d['phone'] ?? ''),
            'is_hq' => !empty($d['is_hq']) ? 1 : 0,
        ]);
        $this->audit->record($actor, 'BRANCH_CREATED', 'Branch', $id, $d['code'] ?? '', null, $d);
        return $id;
    }

    public function createRegion(array $d, UserPrincipal $actor): string
    {
        $id = Uuid::v4();
        $this->regions->create([
            'region_id' => $id,
            'name' => trim($d['name'] ?? ''),
            'description' => trim($d['description'] ?? ''),
        ]);
        $this->audit->record($actor, 'REGION_CREATED', 'Region', $id, $d['name'] ?? '', null, $d);
        return $id;
    }
}
