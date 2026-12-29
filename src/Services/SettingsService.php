<?php
// src/Services/SettingsService.php - إدارة السياسات القابلة للتعديل (NFR-047, OPEN-01..OPEN-20)

namespace App\Services;

use App\Domain\Security\UserPrincipal;
use App\Repositories\SettingsRepository;

class SettingsService
{
    /** @var SettingsRepository */
    private $repo;
    /** @var AuditService */
    private $audit;

    public function __construct()
    {
        $this->repo = new SettingsRepository();
        $this->audit = new AuditService();
    }

    public function all(): array
    {
        return $this->repo->all();
    }

    public function get(string $key, $default = null)
    {
        $map = $this->repo->map();
        return array_key_exists($key, $map) ? $map[$key] : $default;
    }

    public function map(): array
    {
        return $this->repo->map();
    }

    public function updateMany(array $values, UserPrincipal $actor): void
    {
        $old = $this->repo->map();
        foreach ($values as $k => $v) {
            if (array_key_exists($k, $old) && (string)$old[$k] !== (string)$v) {
                $this->repo->set($k, trim((string)$v), $actor->userId);
                $this->audit->record($actor, 'SETTING_UPDATED', 'SystemSetting', $k, $k, ['value' => $old[$k]], ['value' => $v]);
            }
        }
    }
}
