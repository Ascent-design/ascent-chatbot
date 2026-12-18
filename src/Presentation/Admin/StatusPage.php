<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Presentation\Admin;

use Ascent\Chatbot\Core\Activator;
use Ascent\Chatbot\Core\Plugin;

final class StatusPage
{
    public function register(): void
    {
        add_menu_page(
            __('ASCENT Chatbot', 'ascent-chatbot'),
            __('ASCENT Chatbot', 'ascent-chatbot'),
            'manage_options',
            'ascent-chatbot',
            [$this, 'render'],
            'dashicons-format-chat'
        );
    }

    public function render(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('No tienes permiso para ver esta página.', 'ascent-chatbot'));
        }

        $settings = get_option(Activator::OPTION_NAME, null);
        $installed = is_array($settings);
        $setupCompleted = $installed && ! empty($settings['setup_completed']);
        $woocommerceAvailable = Plugin::isWooCommerceAvailable();

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('ASCENT Chatbot', 'ascent-chatbot') . '</h1>';
        echo '<p>' . esc_html__('Versión:', 'ascent-chatbot') . ' ' . esc_html(ASCENT_CHATBOT_VERSION) . '</p>';
        echo '<ul>';
        $this->renderStatus(__('Instalación', 'ascent-chatbot'), $installed);
        $this->renderStatus(__('WooCommerce disponible', 'ascent-chatbot'), $woocommerceAvailable);
        $this->renderStatus(__('Configuración inicial completada', 'ascent-chatbot'), $setupCompleted);
        echo '</ul>';
        if (! $setupCompleted) {
            echo '<p><a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=ascent-chatbot-setup')) . '">';
            echo esc_html__('Iniciar configuración inicial', 'ascent-chatbot') . '</a></p>';
        }
        echo '</div>';
    }

    private function renderStatus(string $label, bool $value): void
    {
        echo '<li><strong>' . esc_html($label) . ':</strong> ';
        echo esc_html($value ? __('Sí', 'ascent-chatbot') : __('No', 'ascent-chatbot'));
        echo '</li>';
    }
}
