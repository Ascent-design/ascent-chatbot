<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Core;

use Ascent\Chatbot\Presentation\Admin\StatusPage;
use Ascent\Chatbot\Presentation\Admin\SettingsPage;
use Ascent\Chatbot\Presentation\Admin\AppearancePage;
use Ascent\Chatbot\Presentation\Admin\SetupWizardPage;
use Ascent\Chatbot\Presentation\Admin\RulesPage;

final class Plugin
{
    public function run(): void
    {
        Activator::ensureOptions();
        if (is_admin()) {
            $settingsPage = new SettingsPage();
            $appearancePage = new AppearancePage();
            $setupPage = new SetupWizardPage();
            $rulesPage = new RulesPage();
            add_action('admin_menu', static function () use ($settingsPage, $appearancePage, $setupPage, $rulesPage): void {
                (new StatusPage())->register();
                $settingsPage->register();
                $setupPage->register();
                $appearancePage->register();
                $rulesPage->register();
            });
            add_action('admin_post_ascent_chatbot_save_settings', [$settingsPage, 'save']);
            add_action('admin_post_ascent_chatbot_save_appearance', [$appearancePage, 'save']);
            add_action('admin_post_ascent_chatbot_setup_business', [$setupPage, 'saveBusiness']);
            add_action('admin_post_ascent_chatbot_setup_appearance', [$setupPage, 'saveAppearance']);
            add_action('admin_post_ascent_chatbot_setup_complete', [$setupPage, 'complete']);
            add_action('admin_enqueue_scripts', [$appearancePage, 'enqueueAssets']);
            add_action('admin_post_ascent_chatbot_save_rule', [$rulesPage, 'saveRule']);
            add_action('admin_post_ascent_chatbot_delete_rule', [$rulesPage, 'deleteRule']);
            add_action('admin_post_ascent_chatbot_save_fallback', [$rulesPage, 'saveFallback']);
        }
    }

    public static function isWooCommerceAvailable(): bool
    {
        return class_exists('WooCommerce', false);
    }
}
