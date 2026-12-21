<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Core;

use Ascent\Chatbot\Infrastructure\Persistence\SettingsStore;
use Ascent\Chatbot\Infrastructure\Persistence\AppearanceStore;
use Ascent\Chatbot\Infrastructure\Persistence\RulesStore;
use Ascent\Chatbot\Infrastructure\Persistence\MenuStore;
use Ascent\Chatbot\Infrastructure\Persistence\WhatsAppStore;

final class Activator
{
    public const OPTION_NAME = 'ascent_chatbot_settings';

    public static function activate(): void
    {
        self::ensureOptions();
    }

    public static function ensureOptions(): void
    {
        $defaults = [
            'plugin_version' => ASCENT_CHATBOT_VERSION,
            'setup_completed' => false,
            'chatbot_enabled' => false,
        ];

        $settings = get_option(self::OPTION_NAME, null);
        if ($settings === null) {
            add_option(self::OPTION_NAME, $defaults, '', false);
        } elseif (is_array($settings)) {
            $updated = array_merge($defaults, $settings);
            $updated['plugin_version'] = ASCENT_CHATBOT_VERSION;
            if ($updated !== $settings) {
                update_option(self::OPTION_NAME, $updated, false);
            }
        }

        (new SettingsStore())->ensureBusinessDefaults();
        (new AppearanceStore())->ensureDefaults();
        (new RulesStore())->ensureDefaults();
        (new MenuStore())->ensureDefaults();
        (new WhatsAppStore())->ensureDefaults();
    }
}
