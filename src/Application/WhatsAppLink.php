<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Application;

final class WhatsAppLink
{
    public function normalizeNumber(string $number): string
    {
        if (! preg_match('/^\+?[0-9\s().-]+$/D', $number)) {
            return '';
        }
        $digits = preg_replace('/\D/', '', $number);
        return is_string($digits) && preg_match('/^[1-9][0-9]{7,14}$/D', $digits) ? $digits : '';
    }

    public function build(string $number, string $message): string
    {
        $digits = $this->normalizeNumber($number);
        if ($digits === '') {
            return '';
        }
        $url = 'https://wa.me/' . $digits;
        return $message === '' ? $url : $url . '?text=' . rawurlencode($message);
    }
}
