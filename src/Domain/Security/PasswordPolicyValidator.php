<?php
// src/Domain/Security/PasswordPolicyValidator.php - سياسة كلمات المرور (FR-008)

namespace App\Domain\Security;

use App\Core\DomainException;

class PasswordPolicyValidator
{
    /** @var int */
    private $minLength;

    /** @var bool */
    private $requireMixedCase;

    /** @var bool */
    private $requireDigit;

    public function __construct(int $minLength = 8, bool $requireMixedCase = true, bool $requireDigit = true)
    {
        $this->minLength = $minLength;
        $this->requireMixedCase = $requireMixedCase;
        $this->requireDigit = $requireDigit;
    }

    public function validate(string $password): void
    {
        if (strlen($password) < $this->minLength) {
            throw new DomainException("كلمة المرور يجب أن لا تقل عن {$this->minLength} أحرف.");
        }
        if ($this->requireMixedCase && (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password))) {
            throw new DomainException('كلمة المرور يجب أن تحتوي على أحرف إنجليزية كبيرة وصغيرة معاً.');
        }
        if ($this->requireDigit && !preg_match('/[0-9]/', $password)) {
            throw new DomainException('كلمة المرور يجب أن تحتوي على رقم واحد على الأقل.');
        }
    }
}
