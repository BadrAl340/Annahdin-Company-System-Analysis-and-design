<?php
// src/Services/NotificationService.php - التنبيهات الداخلية لمهلة اليومين وقرب الصلاحية (FR-127, FR-096)

namespace App\Services;

use App\Core\Uuid;
use App\Domain\Security\UserPrincipal;
use App\Repositories\NotificationRepository;

class NotificationService
{
    /** @var NotificationRepository */
    private $repo;

    public function __construct()
    {
        $this->repo = new NotificationRepository();
    }

    public function notify(?string $userId, ?string $roleName, string $title, string $message, ?string $linkUrl = null, string $severity = 'INFO'): void
    {
        if ($linkUrl && $this->repo->existsToday($title, $linkUrl)) {
            return;
        }
        $this->repo->create([
            'notification_id' => Uuid::v4(),
            'user_id' => $userId,
            'role_name' => $roleName,
            'title' => $title,
            'message' => $message,
            'link_url' => $linkUrl,
            'severity' => $severity,
        ]);
    }

    public function forUser(UserPrincipal $user, int $limit = 8): array
    {
        return $this->repo->forUser($user->userId, $user->roles, $limit);
    }
}
