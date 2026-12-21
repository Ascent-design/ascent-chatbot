<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Application;

final class MenuDestination
{
    public function normalize(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (strlen($value) > 500 || str_contains($value, '\\') || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            return '';
        }
        if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            return esc_url_raw($value);
        }
        $parts = wp_parse_url($value);
        if (! is_array($parts) || ! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return '';
        }
        return esc_url_raw($value, ['http', 'https']);
    }

    public function resolve(string $value): string
    {
        $destination = $this->normalize($value);
        if ($destination === '') {
            return '';
        }
        return str_starts_with($destination, '/')
            ? esc_url_raw(home_url($destination), ['http', 'https'])
            : $destination;
    }
}
