<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Infrastructure\Persistence;

final class AppearanceStore
{
    public const OPTION_NAME = 'ascent_chatbot_appearance';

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

    public function save(array $appearance): void
    {
        update_option(self::OPTION_NAME, array_merge($this->get(), $appearance), false);
    }

    private static function defaults(): array
    {
        return [
            'chat_title' => 'ASCENT Chatbot',
            'primary_color' => '#2563eb',
            'header_background_color' => '#2563eb',
            'header_text_color' => '#ffffff',
            'panel_background_color' => '#f4f7fb',
            'message_background_color' => '#ffffff',
            'message_text_color' => '#1d2327',
            'button_text_color' => '#ffffff',
            'welcome_message' => '¡Hola! ¿Qué te gustaría encontrar hoy?',
            'position' => 'right',
            'button_shape' => 'circle',
            'button_size' => 'medium',
            'icon_size' => 28,
            'launcher_animation' => 'sway',
            'banner_text' => '',
            'button_icon' => 'chat',
            'button_icon_attachment_id' => 0,
        ];
    }
}
