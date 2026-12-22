<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Infrastructure\WordPress;

final class RequestLimiter
{
    private const MAX_REQUESTS = 30;
    private const WINDOW_SECONDS = 60;

    public function allow(string $address, string $visitorId = ''): bool
    {
        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return false;
        }
        // A browser identifier separates visitors who share a reverse proxy IP.
        // Never trust forwarding headers supplied by an unverified proxy.
        $identity = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $visitorId)
            ? $address . '|' . strtolower($visitorId)
            : $address;
        $key = 'ascent_chatbot_rate_' . hash_hmac('sha256', $identity, wp_salt('auth'));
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
