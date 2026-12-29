<?php
// src/Controllers/AdminController.php - المستخدمون، الأدوار والصلاحيات، الموظفون، الفروع، الإعدادات، سجل التدقيق

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\Request;
use App\Services\AuditService;
use App\Services\EmployeeService;
use App\Services\RoleService;
use App\Services\SettingsService;
use App\Services\UserService;

class AdminController extends BaseController
{
    public function users(Request $req): void
    {
        $this->requirePermission('USER_MANAGE');
        $userService = new UserService();
        $empService = new EmployeeService();
        $roleService = new RoleService();

        $this->render('admin.users', [
            'pageTitle' => 'إدارة المستخدمين',
            'users' => $userService->listAll(),
            'employees' => $empService->listAll(),
            'roles' => $roleService->listRoles(),
        ]);
    }

    public function createUser(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('USER_MANAGE');
        try {
            (new UserService())->createUser($req->allPost(), $actor);
            $this->flash('success', 'تم إنشاء حساب المستخدم بنجاح.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/admin/users');
    }

    public function toggleUserStatus(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('USER_MANAGE');
        try {
            (new UserService())->toggleStatus($params['id'], (string)$req->post('status'), $actor);
            $this->flash('success', 'تم تحديث حالة المستخدم مع الاحتفاظ بسجله التاريخي.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/admin/users');
    }

    public function roles(Request $req): void
    {
        $this->requirePermission('ROLE_MANAGE');
        $roleService = new RoleService();
        $roles = $roleService->listRoles();
        $selectedRoleId = $req->get('role_id') ?: ($roles[0]['role_id'] ?? '');
        $currentGrants = $selectedRoleId ? $roleService->getRolePermissions($selectedRoleId) : [];

        $this->render('admin.roles', [
            'pageTitle' => 'إدارة الأدوار والصلاحيات (RBAC)',
            'roles' => $roles,
            'permissions' => $roleService->listPermissions(),
            'selectedRoleId' => $selectedRoleId,
            'currentGrants' => $currentGrants,
        ]);
    }

    public function saveRolePermissions(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('ROLE_MANAGE');
        $grants = $req->post('grants', []);
        if (!is_array($grants)) {
            $grants = [];
        }
        try {
            (new RoleService())->setPermissions($params['id'], $grants, $actor);
            $this->flash('success', 'تم تحديث صلاحيات الدور بنجاح.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/admin/roles?role_id=' . urlencode($params['id']));
    }

    public function employees(Request $req): void
    {
        $this->requirePermission('USER_MANAGE');
        $empService = new EmployeeService();
        $this->render('admin.employees', [
            'pageTitle' => 'إدارة الموظفين والمندوبين والمحصلين',
            'employees' => $empService->listAll(),
            'branches' => $empService->listBranches(),
            'regions' => $empService->listRegions(),
        ]);
    }

    public function createEmployee(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('USER_MANAGE');
        try {
            (new EmployeeService())->create($req->allPost(), $actor);
            $this->flash('success', 'تم تسجيل الموظف بنجاح.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/admin/employees');
    }

    public function toggleEmployeeStatus(Request $req, array $params): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('USER_MANAGE');
        try {
            (new EmployeeService())->toggleStatus($params['id'], (string)$req->post('status'), $actor);
            $this->flash('success', 'تم تحديث حالة الموظف.');
        } catch (DomainException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/admin/employees');
    }

    public function branchesRegions(Request $req): void
    {
        $this->requirePermission('USER_MANAGE');
        $empService = new EmployeeService();
        $this->render('admin.branches_regions', [
            'pageTitle' => 'إدارة الفروع والمناطق',
            'branches' => $empService->listBranches(),
            'regions' => $empService->listRegions(),
        ]);
    }

    public function createBranch(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('USER_MANAGE');
        try {
            (new EmployeeService())->createBranch($req->allPost(), $actor);
            $this->flash('success', 'تم إضافة الفرع بنجاح.');
        } catch (\Throwable $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/admin/branches');
    }

    public function createRegion(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('USER_MANAGE');
        try {
            (new EmployeeService())->createRegion($req->allPost(), $actor);
            $this->flash('success', 'تم إضافة المنطقة بنجاح.');
        } catch (\Throwable $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect('/admin/branches');
    }

    public function settings(Request $req): void
    {
        $this->requirePermission('ROLE_MANAGE');
        $this->render('admin.settings', [
            'pageTitle' => 'إعدادات وسياسات العمل (OPEN-01..OPEN-20)',
            'settings' => (new SettingsService())->all(),
        ]);
    }

    public function saveSettings(Request $req): void
    {
        $this->verifyCsrf($req);
        $actor = $this->requirePermission('ROLE_MANAGE');
        $vals = $req->post('settings', []);
        if (is_array($vals)) {
            (new SettingsService())->updateMany($vals, $actor);
            $this->flash('success', 'تم حفظ سياسات العمل وتوثيقها في سجل التدقيق.');
        }
        $this->redirect('/admin/settings');
    }

    public function audit(Request $req): void
    {
        $this->requirePermission('AUDIT_VIEW');
        $filter = $req->allGet();
        $logs = (new AuditService())->search($filter);
        $this->render('admin.audit', [
            'pageTitle' => 'سجل التدقيق والمراقبة (Append-Only)',
            'logs' => $logs,
            'filter' => $filter,
        ]);
    }
}
