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
        $count = is_int($current) && $current > 0 ? $current : 0;
        if ($count >= self::MAX_REQUESTS) {
            return false;
        }
        set_transient($key, $count + 1, self::WINDOW_SECONDS);
        return true;
    }
}
