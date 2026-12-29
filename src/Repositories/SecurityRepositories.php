<?php
// src/Repositories/SecurityRepositories.php - مستودعات الأمان والمستخدمين والأدوار والتدقيق (Page 6)

namespace App\Repositories;

class UserAccountRepository extends BaseRepository
{
    public function findByUsername(string $username): ?array
    {
        return $this->fetchOne(
            "SELECT u.*, e.full_name, e.branch_id, e.job_title, e.employee_role, e.status AS employee_status,
                    b.name AS branch_name, b.is_hq
             FROM user_accounts u
             LEFT JOIN employees e ON e.employee_id = u.employee_id
             LEFT JOIN branches b ON b.branch_id = e.branch_id
             WHERE u.username = ?",
            [$username]
        );
    }

    public function findById(string $userId): ?array
    {
        return $this->fetchOne(
            "SELECT u.*, e.full_name, e.branch_id, e.job_title, e.employee_role, e.status AS employee_status,
                    b.name AS branch_name, b.is_hq
             FROM user_accounts u
             LEFT JOIN employees e ON e.employee_id = u.employee_id
             LEFT JOIN branches b ON b.branch_id = e.branch_id
             WHERE u.user_id = ?",
            [$userId]
        );
    }

    public function existsByUsername(string $username): bool
    {
        return (bool)$this->fetchOne("SELECT 1 FROM user_accounts WHERE username = ?", [$username]);
    }

    public function listAll(): array
    {
        return $this->fetchAll(
            "SELECT u.user_id, u.employee_id, u.username, u.status, u.last_login_at, u.failed_attempts, u.locked_until,
                    e.full_name, e.job_title, b.name AS branch_name,
                    GROUP_CONCAT(DISTINCT r.label_ar SEPARATOR '، ') AS role_labels,
                    GROUP_CONCAT(DISTINCT r.name SEPARATOR ',') AS role_names
             FROM user_accounts u
             LEFT JOIN employees e ON e.employee_id = u.employee_id
             LEFT JOIN branches b ON b.branch_id = e.branch_id
             LEFT JOIN user_roles ur ON ur.user_id = u.user_id
             LEFT JOIN roles r ON r.role_id = ur.role_id
             GROUP BY u.user_id
             ORDER BY u.created_at DESC"
        );
    }

    public function create(array $data): void
    {
        $this->execute(
            "INSERT INTO user_accounts (user_id, employee_id, username, password_hash, status) VALUES (?, ?, ?, ?, ?)",
            [$data['user_id'], $data['employee_id'], $data['username'], $data['password_hash'], $data['status'] ?? 'ACTIVE']
        );
    }

    public function updateStatus(string $userId, string $status): void
    {
        $this->execute("UPDATE user_accounts SET status = ?, updated_at = NOW() WHERE user_id = ?", [$status, $userId]);
    }

    public function updatePassword(string $userId, string $passwordHash): void
    {
        $this->execute("UPDATE user_accounts SET password_hash = ?, updated_at = NOW() WHERE user_id = ?", [$passwordHash, $userId]);
    }

    public function recordLoginSuccess(string $userId): void
    {
        $this->execute(
            "UPDATE user_accounts SET last_login_at = NOW(), failed_attempts = 0, locked_until = NULL WHERE user_id = ?",
            [$userId]
        );
    }

    public function registerFailedAttempt(string $userId, int $attempts, ?string $lockedUntil): void
    {
        $this->execute(
            "UPDATE user_accounts SET failed_attempts = ?, locked_until = ? WHERE user_id = ?",
            [$attempts, $lockedUntil, $userId]
        );
    }

    public function getRolesAndGrants(string $userId): array
    {
        $roles = $this->fetchAll(
            "SELECT r.role_id, r.name, r.label_ar FROM user_roles ur JOIN roles r ON r.role_id = ur.role_id WHERE ur.user_id = ?",
            [$userId]
        );
        $perms = $this->fetchAll(
            "SELECT p.code, rp.scope
             FROM user_roles ur
             JOIN role_permissions rp ON rp.role_id = ur.role_id
             JOIN permissions p ON p.permission_id = rp.permission_id
             WHERE ur.user_id = ?",
            [$userId]
        );

        // عند امتلاك المستخدم لأكثر من دور نختار أوسع نطاق (ALL > BRANCH > ASSIGNED > OWN)
        $rank = ['OWN' => 1, 'ASSIGNED' => 2, 'BRANCH' => 3, 'ALL' => 4];
        $grants = [];
        foreach ($perms as $p) {
            $code = $p['code'];
            $scope = $p['scope'];
            if (!isset($grants[$code]) || ($rank[$scope] ?? 0) > ($rank[$grants[$code]] ?? 0)) {
                $grants[$code] = $scope;
            }
        }

        return [
            'roles' => array_column($roles, 'name'),
            'role_labels' => array_column($roles, 'label_ar'),
            'grants' => $grants,
        ];
    }

    public function assignRole(string $userId, string $roleId): void
    {
        $this->execute("INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)", [$userId, $roleId]);
    }

    public function revokeRole(string $userId, string $roleId): void
    {
        $this->execute("DELETE FROM user_roles WHERE user_id = ? AND role_id = ?", [$userId, $roleId]);
    }
}

class RoleRepository extends BaseRepository
{
    public function listAll(): array
    {
        return $this->fetchAll("SELECT * FROM roles ORDER BY name");
    }

    public function findById(string $roleId): ?array
    {
        return $this->fetchOne("SELECT * FROM roles WHERE role_id = ?", [$roleId]);
    }

    public function getRolePermissions(string $roleId): array
    {
        $rows = $this->fetchAll(
            "SELECT p.permission_id, p.code, rp.scope
             FROM role_permissions rp
             JOIN permissions p ON p.permission_id = rp.permission_id
             WHERE rp.role_id = ?",
            [$roleId]
        );
        $map = [];
        foreach ($rows as $r) {
            $map[$r['permission_id']] = $r['scope'];
        }
        return $map;
    }

    public function setPermissions(string $roleId, array $grants): void
    {
        $this->execute("DELETE FROM role_permissions WHERE role_id = ?", [$roleId]);
        foreach ($grants as $permissionId => $scope) {
            if (!in_array($scope, ['ALL', 'BRANCH', 'ASSIGNED', 'OWN'], true)) {
                continue;
            }
            $this->execute(
                "INSERT INTO role_permissions (role_id, permission_id, scope) VALUES (?, ?, ?)",
                [$roleId, $permissionId, $scope]
            );
        }
    }
}

class PermissionRepository extends BaseRepository
{
    public function listAll(): array
    {
        return $this->fetchAll("SELECT * FROM permissions ORDER BY is_sensitive DESC, code ASC");
    }
}

class LoginAttemptRepository extends BaseRepository
{
    public function log(string $id, string $username, bool $success, string $ip): void
    {
        $this->execute(
            "INSERT INTO login_attempts (attempt_id, username, success, ip_address) VALUES (?, ?, ?, ?)",
            [$id, $username, $success ? 1 : 0, $ip]
        );
    }

    public function recent(int $limit = 30): array
    {
        return $this->fetchAll("SELECT * FROM login_attempts ORDER BY attempted_at DESC LIMIT " . (int)$limit);
    }
}

// مستودع سجل التدقيق (Append-only: لا يحتوي update أو delete - FR-228, NFR-010)
class AuditLogRepository extends BaseRepository
{
    public function append(array $entry): void
    {
        $this->execute(
            "INSERT INTO audit_logs (log_id, user_id, username, operation, entity_type, entity_id, ref_no, old_value, new_value, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $entry['log_id'],
                $entry['user_id'] ?? null,
                $entry['username'] ?? null,
                $entry['operation'],
                $entry['entity_type'],
                $entry['entity_id'] ?? null,
                $entry['ref_no'] ?? null,
                $entry['old_value'] ?? null,
                $entry['new_value'] ?? null,
                $entry['ip_address'] ?? '127.0.0.1',
            ]
        );
    }

    public function search(array $filter = [], int $limit = 200): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filter['username'])) {
            $where[] = 'username LIKE ?';
            $params[] = '%' . $filter['username'] . '%';
        }
        if (!empty($filter['operation'])) {
            $where[] = 'operation LIKE ?';
            $params[] = '%' . $filter['operation'] . '%';
        }
        if (!empty($filter['ref_no'])) {
            $where[] = 'ref_no LIKE ?';
            $params[] = '%' . $filter['ref_no'] . '%';
        }
        if (!empty($filter['from'])) {
            $where[] = 'DATE(occurred_at) >= ?';
            $params[] = $filter['from'];
        }
        if (!empty($filter['to'])) {
            $where[] = 'DATE(occurred_at) <= ?';
            $params[] = $filter['to'];
        }

        $sql = "SELECT * FROM audit_logs WHERE " . implode(' AND ', $where) . " ORDER BY occurred_at DESC LIMIT " . (int)$limit;
        return $this->fetchAll($sql, $params);
    }
}

class NotificationRepository extends BaseRepository
{
    public function create(array $n): void
    {
        $this->execute(
            "INSERT INTO notifications (notification_id, user_id, role_name, title, message, link_url, severity) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$n['notification_id'], $n['user_id'] ?? null, $n['role_name'] ?? null, $n['title'], $n['message'], $n['link_url'] ?? null, $n['severity'] ?? 'INFO']
        );
    }

    public function forUser(?string $userId, array $roles, int $limit = 10): array
    {
        $params = [$userId ?? ''];
        $rolePlaceholders = '';
        if (!empty($roles)) {
            $rolePlaceholders = ' OR role_name IN (' . implode(',', array_fill(0, count($roles), '?')) . ')';
            foreach ($roles as $r) {
                $params[] = $r;
            }
        }
        return $this->fetchAll(
            "SELECT * FROM notifications WHERE user_id = ?{$rolePlaceholders} ORDER BY created_at DESC LIMIT " . (int)$limit,
            $params
        );
    }

    public function existsToday(string $title, ?string $linkUrl): bool
    {
        return (bool)$this->fetchOne(
            "SELECT 1 FROM notifications WHERE title = ? AND link_url = ? AND DATE(created_at) = CURDATE()",
            [$title, $linkUrl]
        );
    }
}

class SettingsRepository extends BaseRepository
{
    public function all(): array
    {
        return $this->fetchAll("SELECT * FROM system_settings ORDER BY setting_key");
    }

    public function map(): array
    {
        $rows = $this->all();
        $map = [];
        foreach ($rows as $r) {
            $map[$r['setting_key']] = $r['setting_value'];
        }
        return $map;
    }

    public function set(string $key, string $value, ?string $userId): void
    {
        $this->execute(
            "UPDATE system_settings SET setting_value = ?, updated_by = ?, updated_at = NOW() WHERE setting_key = ?",
            [$value, $userId, $key]
        );
    }
}
