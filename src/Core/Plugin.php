<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Core;

use Ascent\Chatbot\Presentation\Admin\StatusPage;
use Ascent\Chatbot\Presentation\Admin\SettingsPage;

final class Plugin
{
    public function run(): void
    {
        Activator::ensureOptions();
        if (is_admin()) {
            $settingsPage = new SettingsPage();
            add_action('admin_menu', static function () use ($settingsPage): void {
                (new StatusPage())->register();
                $settingsPage->register();
            });
            add_action('admin_post_ascent_chatbot_save_settings', [$settingsPage, 'save']);
        }
    }

    public static function isWooCommerceAvailable(): bool
    {
        return class_exists('WooCommerce', false);
    }
}
