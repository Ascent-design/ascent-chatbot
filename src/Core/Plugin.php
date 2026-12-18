<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Core;

use Ascent\Chatbot\Presentation\Admin\StatusPage;

final class Plugin
{
    public function run(): void
    {
        if (is_admin()) {
            add_action('admin_menu', [new StatusPage(), 'register']);
        }
    }

    public static function isWooCommerceAvailable(): bool
    {
        return class_exists('WooCommerce', false);
    }
}
