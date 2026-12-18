<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Infrastructure\Persistence;

use Ascent\Chatbot\Core\Activator;

final class SettingsStore
{
    public const BUSINESS_OPTION = 'ascent_chatbot_business';

    public function business(): array
    {
        $saved = get_option(self::BUSINESS_OPTION, []);
        return array_merge(self::businessDefaults(), is_array($saved) ? $saved : []);
    }

    public function settings(): array
    {
        $saved = get_option(Activator::OPTION_NAME, []);
        return array_merge([
            'plugin_version' => ASCENT_CHATBOT_VERSION,
            'setup_completed' => false,
            'chatbot_enabled' => false,
        ], is_array($saved) ? $saved : []);
    }

    public function ensureBusinessDefaults(): void
    {
        if (get_option(self::BUSINESS_OPTION, null) === null) {
            add_option(self::BUSINESS_OPTION, self::businessDefaults(), '', false);
        }
    }

    public function save(array $business, bool $enabled): void
    {
        $this->saveBusiness($business);
        $this->saveGeneral($enabled);
    }

    public function saveBusiness(array $business): void
    {
        update_option(self::BUSINESS_OPTION, array_merge($this->business(), $business), false);
    }

    public function saveGeneral(bool $enabled): void
    {
        update_option(
            Activator::OPTION_NAME,
            array_merge($this->settings(), ['chatbot_enabled' => $enabled]),
            false
        );
    }

    public function completeSetup(): void
    {
        update_option(
            Activator::OPTION_NAME,
            array_merge($this->settings(), ['setup_completed' => true]),
            false
        );
    }

    private static function businessDefaults(): array
    {
        return [
            'name' => '',
            'description' => '',
            'contact_email' => '',
        ];
    }
}
