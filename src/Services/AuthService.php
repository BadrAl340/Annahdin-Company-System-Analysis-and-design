<?php
// src/Services/AuthService.php - المصادقة الآمنة بالجلسات وقفل الحساب بعد المحاولات الفاشلة (NFR-001..007)

namespace App\Services;

use App\Core\DomainException;
use App\Core\Session;
use App\Core\Uuid;
use App\Domain\Security\BCryptPasswordEncoder;
use App\Domain\Security\PasswordPolicyValidator;
use App\Domain\Security\UserPrincipal;
use App\Repositories\LoginAttemptRepository;
use App\Repositories\UserAccountRepository;

class AuthService
{
    /** @var UserAccountRepository */
    private $users;
    /** @var LoginAttemptRepository */
    private $attempts;
    /** @var BCryptPasswordEncoder */
    private $encoder;
    /** @var PasswordPolicyValidator */
    private $policy;
    /** @var AuditService */
    private $audit;
    /** @var array */
    private $secConfig;

    public function __construct(array $secConfig = [])
    {
        $this->users = new UserAccountRepository();
        $this->attempts = new LoginAttemptRepository();
        $this->encoder = new BCryptPasswordEncoder();
        $this->policy = new PasswordPolicyValidator(
            (int)($secConfig['password_min_length'] ?? 8),
            (bool)($secConfig['password_require_mixed_case'] ?? true),
            (bool)($secConfig['password_require_digit'] ?? true)
        );
        $this->audit = new AuditService();
        $this->secConfig = $secConfig;
    }

    public function authenticate(string $username, string $password, string $ip): UserPrincipal
    {
        $username = trim($username);
        $row = $this->users->findByUsername($username);
        $now = date('Y-m-d H:i:s');

        if (!$row) {
            $this->attempts->log(Uuid::v4(), $username, false, $ip);
            throw new DomainException('اسم المستخدم أو كلمة المرور غير صحيحة.');
        }

        if ($row['status'] !== 'ACTIVE' || (isset($row['employee_status']) && $row['employee_status'] !== 'ACTIVE')) {
            $this->attempts->log(Uuid::v4(), $username, false, $ip);
            throw new DomainException('هذا الحساب موقوف. يرجى مراجعة مدير النظام.');
        }

        if (!empty($row['locked_until']) && $row['locked_until'] > $now) {
            $this->attempts->log(Uuid::v4(), $username, false, $ip);
            throw new DomainException('الحساب مقفل مؤقتاً بسبب محاولات دخول فاشلة متكررة. حاول بعد: ' . $row['locked_until']);
        }

        if (!$this->encoder->matches($password, $row['password_hash'])) {
            $this->attempts->log(Uuid::v4(), $username, false, $ip);
            $maxAttempts = (int)($this->secConfig['max_failed_attempts'] ?? 5);
            $lockMinutes = (int)($this->secConfig['lockout_minutes'] ?? 15);
            $newCount = (int)$row['failed_attempts'] + 1;
            $lockedUntil = $newCount >= $maxAttempts ? date('Y-m-d H:i:s', strtotime("+{$lockMinutes} minutes")) : null;
            $this->users->registerFailedAttempt($row['user_id'], $newCount, $lockedUntil);
            throw new DomainException('اسم المستخدم أو كلمة المرور غير صحيحة.');
        }

        $this->users->recordLoginSuccess($row['user_id']);
        $this->attempts->log(Uuid::v4(), $username, true, $ip);

        $principal = $this->buildPrincipal($row);
        Session::regenerate();
        Session::set('user_id', $principal->userId);

        $this->audit->record($principal, 'LOGIN_SUCCESS', 'UserAccount', $principal->userId, $principal->username, null, ['event' => 'تسجيل دخول ناجح'], $ip);
        return $principal;
    }

    public function currentUser(): ?UserPrincipal
    {
        $userId = Session::get('user_id');
        if (!$userId) {
            return null;
        }
        $row = $this->users->findById((string)$userId);
        if (!$row || $row['status'] !== 'ACTIVE') {
            Session::destroy();
            return null;
        }
        return $this->buildPrincipal($row);
    }

    public function logout(?UserPrincipal $user): void
    {
        if ($user) {
            $this->audit->record($user, 'LOGOUT', 'UserAccount', $user->userId, $user->username);
        }
        Session::destroy();
    }

    public function changePassword(UserPrincipal $user, string $oldPassword, string $newPassword): void
    {
        $row = $this->users->findById($user->userId);
        if (!$row || !$this->encoder->matches($oldPassword, $row['password_hash'])) {
            throw new DomainException('كلمة المرور الحالية غير صحيحة.');
        }
        $this->policy->validate($newPassword);
        $hash = $this->encoder->encode($newPassword);
        $this->users->updatePassword($user->userId, $hash);
        $this->audit->record($user, 'PASSWORD_CHANGED', 'UserAccount', $user->userId, $user->username, null, ['changed' => true]);
    }

    private function buildPrincipal(array $row): UserPrincipal
    {
        $authData = $this->users->getRolesAndGrants($row['user_id']);
        $row['roles'] = $authData['roles'];
        $row['role_labels'] = $authData['role_labels'];
        $row['grants'] = $authData['grants'];
        return new UserPrincipal($row);
    }
}
