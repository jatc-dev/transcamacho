<?php
declare(strict_types=1);

namespace App\Security;

final class LoginThrottle
{
    public const MAX_ATTEMPTS = 5;
    public const COOLDOWN_SECONDS = 900;

    public static function isLocked(array $state, int $now): bool
    {
        return (int) ($state['locked_until'] ?? 0) > $now;
    }

    public static function secondsRemaining(array $state, int $now): int
    {
        return max(0, (int) ($state['locked_until'] ?? 0) - $now);
    }

    public static function recordFailure(array $state, int $now): array
    {
        $windowStarted = (int) ($state['window_started'] ?? 0);
        if ($windowStarted <= 0 || $windowStarted + self::COOLDOWN_SECONDS <= $now) {
            $state = ['attempts' => 0, 'window_started' => $now, 'locked_until' => 0];
        }

        $state['attempts'] = (int) ($state['attempts'] ?? 0) + 1;
        if ($state['attempts'] >= self::MAX_ATTEMPTS) {
            $state['attempts'] = 0;
            $state['locked_until'] = $now + self::COOLDOWN_SECONDS;
        }

        return $state;
    }
}
