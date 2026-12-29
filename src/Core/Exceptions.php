<?php
// src/Core/Exceptions.php

namespace App\Core;

use RuntimeException;

class DomainException extends RuntimeException {}
class UnauthorizedException extends RuntimeException {}
class ForbiddenException extends RuntimeException {}
class NotFoundException extends RuntimeException {}
class ValidationException extends RuntimeException {
    /** @var array */
    private $errors = [];

    public function __construct(string $message, array $errors = [])
    {
        parent::__construct($message);
        $this->errors = $errors;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
