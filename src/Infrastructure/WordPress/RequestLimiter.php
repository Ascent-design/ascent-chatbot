<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Infrastructure\WordPress;

final class RequestLimiter
{
    private const MAX_REQUESTS = 30;
    private const WINDOW_SECONDS = 60;

    public function allow(string $address): bool
    {
        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return false;
        }
        $key = 'ascent_chatbot_rate_' . hash_hmac('sha256', $address, wp_salt('auth'));
        $current = get_transient($key);
        $now = time();
        $resetAt = is_array($current) && is_int($current['reset_at'] ?? null)
            ? $current['reset_at']
            : $now + self::WINDOW_SECONDS;
        $count = is_array($current) && is_int($current['count'] ?? null)
            ? $current['count']
            : 0;
        if ($resetAt <= $now) {
            $resetAt = $now + self::WINDOW_SECONDS;
            $count = 0;
        }
        if ($count >= self::MAX_REQUESTS) {
            return false;
        }
        set_transient($key, ['count' => $count + 1, 'reset_at' => $resetAt], max(1, $resetAt - $now));
        return true;
    }
}
