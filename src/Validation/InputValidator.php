<?php
declare(strict_types=1);

namespace App\Validation;

final class InputValidator
{
    public static function text(string $value, int $maxLength, bool $required = true): bool
    {
        $value = trim($value);
        if ($value === '') {
            return !$required;
        }

        $length = preg_match_all('/./us', $value);
        return $length !== false && $length <= $maxLength;
    }

    public static function digits(string $value, int $minLength, int $maxLength, bool $required = true): bool
    {
        $value = trim($value);
        if ($value === '') {
            return !$required;
        }

        $length = strlen($value);
        return $length >= $minLength && $length <= $maxLength && ctype_digit($value);
    }

    public static function date(string $value, bool $required = true): bool
    {
        $value = trim($value);
        if ($value === '') {
            return !$required;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }

    public static function email(string $value, int $maxLength = 255): bool
    {
        $value = trim($value);
        return self::text($value, $maxLength) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function password(string $value, int $minLength = 12): bool
    {
        $length = preg_match_all('/./us', $value);
        return $length !== false && $length >= $minLength && strlen($value) <= 4096;
    }
}
