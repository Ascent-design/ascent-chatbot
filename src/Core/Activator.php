<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Core;

final class Activator
{
    public const OPTION_NAME = 'ascent_chatbot_settings';

    public static function activate(): void
    {
        $defaults = [
            'plugin_version' => ASCENT_CHATBOT_VERSION,
            'setup_completed' => false,
            'chatbot_enabled' => false,
        ];

        $settings = get_option(self::OPTION_NAME, null);
        if ($settings === null) {
            add_option(self::OPTION_NAME, $defaults, '', false);
            return;
        }

        if (! is_array($settings)) {
            return;
        }

        $updated = array_merge($defaults, $settings);
        $updated['plugin_version'] = ASCENT_CHATBOT_VERSION;

        if ($updated !== $settings) {
            update_option(self::OPTION_NAME, $updated, false);
        }
    }
}
