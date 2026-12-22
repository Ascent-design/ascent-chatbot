<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Core;

use Ascent\Chatbot\Presentation\Admin\StatusPage;
use Ascent\Chatbot\Presentation\Admin\SettingsPage;
use Ascent\Chatbot\Presentation\Admin\AppearancePage;
use Ascent\Chatbot\Presentation\Admin\SetupWizardPage;
use Ascent\Chatbot\Presentation\Admin\RulesPage;
use Ascent\Chatbot\Presentation\Admin\MenusPage;
use Ascent\Chatbot\Presentation\Admin\ProductSearchPage;
use Ascent\Chatbot\Presentation\Admin\WhatsAppPage;
use Ascent\Chatbot\Presentation\Admin\TransferPage;
use Ascent\Chatbot\Presentation\Rest\MessageController;
use Ascent\Chatbot\Presentation\Widget\ChatWidget;

final class Plugin
{
    public function run(): void
    {
        Activator::ensureOptions();
        $messageController = new MessageController();
        add_action('rest_api_init', [$messageController, 'register']);
        if (is_admin()) {
            $settingsPage = new SettingsPage();
            $appearancePage = new AppearancePage();
            $setupPage = new SetupWizardPage();
            $rulesPage = new RulesPage();
            $menusPage = new MenusPage();
            $productSearchPage = new ProductSearchPage();
            $whatsAppPage = new WhatsAppPage();
            $transferPage = new TransferPage();
            add_action('admin_menu', static function () use ($settingsPage, $appearancePage, $setupPage, $rulesPage, $menusPage, $productSearchPage, $whatsAppPage, $transferPage): void {
                (new StatusPage())->register();
                $settingsPage->register();
                $setupPage->register();
                $appearancePage->register();
                $rulesPage->register();
                $menusPage->register();
                $productSearchPage->register();
                $whatsAppPage->register();
                $transferPage->register();
            });
            add_action('admin_post_ascent_chatbot_export', [$transferPage, 'export']);
            add_action('admin_post_ascent_chatbot_import', [$transferPage, 'import']);
            add_action('admin_post_ascent_chatbot_save_whatsapp', [$whatsAppPage, 'save']);
            add_action('admin_post_ascent_chatbot_save_settings', [$settingsPage, 'save']);
            add_action('admin_post_ascent_chatbot_save_appearance', [$appearancePage, 'save']);
            add_action('admin_post_ascent_chatbot_setup_business', [$setupPage, 'saveBusiness']);
            add_action('admin_post_ascent_chatbot_setup_appearance', [$setupPage, 'saveAppearance']);
            add_action('admin_post_ascent_chatbot_setup_complete', [$setupPage, 'complete']);
            add_action('admin_enqueue_scripts', [$appearancePage, 'enqueueAssets']);
            add_action('admin_post_ascent_chatbot_save_rule', [$rulesPage, 'saveRule']);
            add_action('admin_post_ascent_chatbot_delete_rule', [$rulesPage, 'deleteRule']);
            add_action('admin_post_ascent_chatbot_save_fallback', [$rulesPage, 'saveFallback']);
            add_action('admin_post_ascent_chatbot_save_menu', [$menusPage, 'saveMenu']);
            add_action('admin_post_ascent_chatbot_delete_menu', [$menusPage, 'deleteMenu']);
            add_action('admin_post_ascent_chatbot_save_root_menu', [$menusPage, 'saveRoot']);
            add_action('admin_post_ascent_chatbot_save_menu_option', [$menusPage, 'saveOption']);
            add_action('admin_post_ascent_chatbot_delete_menu_option', [$menusPage, 'deleteOption']);
        } else {
            $widget = new ChatWidget();
            add_action('wp_enqueue_scripts', [$widget, 'enqueueAssets']);
            add_action('wp_footer', [$widget, 'render']);
        }
    }

    public static function isWooCommerceAvailable(): bool
    {
        return class_exists('WooCommerce', false);
    }
}
