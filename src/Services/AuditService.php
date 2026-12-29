<?php
// src/Services/AuditService.php - سجل التدقيق والمراقبة (FR-224..230, NFR-010/011)

namespace App\Services;

use App\Core\Uuid;
use App\Domain\Security\UserPrincipal;
use App\Repositories\AuditLogRepository;

class AuditService
{
    /** @var AuditLogRepository */
    private $repo;

    public function __construct()
    {
        $this->repo = new AuditLogRepository();
    }

    public function record(?UserPrincipal $user, string $operation, string $entityType, ?string $entityId, ?string $refNo, $oldValue = null, $newValue = null, ?string $ip = null): void
    {
        $this->repo->append([
            'log_id' => Uuid::v4(),
            'user_id' => $user ? $user->userId : null,
            'username' => $user ? $user->username : 'SYSTEM',
            'operation' => $operation,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'ref_no' => $refNo,
            'old_value' => $this->sanitize($oldValue),
            'new_value' => $this->sanitize($newValue),
            'ip_address' => $ip ?: ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
        ]);
    }

    private function sanitize($value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_array($value)) {
            // إخفاء أي كلمات مرور من سجلات النظام (NFR-011)
            foreach (['password', 'password_hash', 'old_password', 'new_password'] as $secretKey) {
                if (isset($value[$secretKey])) {
                    $value[$secretKey] = '***REDACTED***';
                }
            }
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        return (string)$value;
    }

    public function search(array $filter = []): array
    {
        return $this->repo->search($filter);
    }
}
