<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Infrastructure\Persistence;

final class WhatsAppStore
{
    public const OPTION_NAME = 'ascent_chatbot_whatsapp';

    public function get(): array
    {
        $saved = get_option(self::OPTION_NAME, []);
        return array_merge(self::defaults(), is_array($saved) ? $saved : []);
    }

    public function ensureDefaults(): void
    {
        if (get_option(self::OPTION_NAME, null) === null) {
            add_option(self::OPTION_NAME, self::defaults(), '', false);
        }
    }

    public function save(array $values): void
    {
        update_option(self::OPTION_NAME, array_merge($this->get(), $values), false);
    }

    private static function defaults(): array
    {
        return [
            'enabled' => false,
            'number' => '',
            'message' => 'Hola, quisiera hacer una consulta.',
        ];
    }
}
