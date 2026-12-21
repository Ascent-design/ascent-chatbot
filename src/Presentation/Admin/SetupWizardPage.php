<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Presentation\Admin;

use Ascent\Chatbot\Infrastructure\Persistence\AppearanceStore;
use Ascent\Chatbot\Infrastructure\Persistence\SettingsStore;

final class SetupWizardPage
{
    public function register(): void
    {
        add_submenu_page(
            'ascent-chatbot',
            __('Configuración inicial de ASCENT Chatbot', 'ascent-chatbot'),
            __('Configuración inicial', 'ascent-chatbot'),
            'manage_options',
            'ascent-chatbot-setup',
            [$this, 'render']
        );
    }

    public function render(): void
    {
        $this->requirePermission();
        $step = isset($_GET['step']) && is_scalar($_GET['step']) ? (int) $_GET['step'] : 1;
        $step = max(1, min(3, $step));
        $store = new SettingsStore();

        echo '<div class="wrap ascent-chatbot-setup"><h1>' . esc_html__('Configuración inicial', 'ascent-chatbot') . '</h1>';
        if (! empty($store->settings()['setup_completed'])) {
            echo '<div class="notice notice-info"><p>';
            echo esc_html__('La configuración inicial ya está completada. Puedes revisar los pasos sin perder tus ajustes.', 'ascent-chatbot');
            echo '</p></div>';
        }
        $this->renderProgress($step);

        if ($step === 1) {
            $this->renderBusinessStep($store->business());
        } elseif ($step === 2) {
            $this->renderAppearanceStep((new AppearanceStore())->get());
        } else {
            $this->renderFinishStep($store->business(), (new AppearanceStore())->get());
        }
        echo '</div>';
    }

    public function saveBusiness(): void
    {
        $this->requirePermission();
        check_admin_referer('ascent_chatbot_setup_business');
        $business = (new SettingsPage())->businessFromPost();
        if (trim($business['name']) === '') {
            wp_die(esc_html__('Ingresa el nombre del negocio para continuar.', 'ascent-chatbot'));
        }
        (new SettingsStore())->saveBusiness($business);
        $this->redirectToStep(2);
    }

    public function saveAppearance(): void
    {
        $this->requirePermission();
        check_admin_referer('ascent_chatbot_setup_appearance');
        (new AppearanceStore())->save((new AppearancePage())->appearanceFromPost());
        $this->redirectToStep(3);
    }

    public function complete(): void
    {
        $this->requirePermission();
        check_admin_referer('ascent_chatbot_setup_complete');
        if (trim((string) (new SettingsStore())->business()['name']) === '') {
            $this->redirectToStep(1);
        }
        (new SettingsStore())->completeSetup();
        wp_safe_redirect(add_query_arg(['page' => 'ascent-chatbot'], admin_url('admin.php')));
        exit;
    }

    private function renderProgress(int $current): void
    {
        $steps = [
            1 => __('Negocio', 'ascent-chatbot'),
            2 => __('Apariencia', 'ascent-chatbot'),
            3 => __('Finalizar', 'ascent-chatbot'),
        ];
        echo '<ol class="ascent-chatbot-steps">';
        foreach ($steps as $number => $label) {
            $class = $number === $current ? ' class="is-current"' : '';
            echo '<li' . $class . '>' . esc_html((string) $number) . '. ' . esc_html($label) . '</li>';
        }
        echo '</ol>';
    }

    private function renderBusinessStep(array $business): void
    {
        echo '<h2>' . esc_html__('Datos del negocio', 'ascent-chatbot') . '</h2>';
        echo '<p>' . esc_html__('Revisa los datos guardados o completa los campos para continuar.', 'ascent-chatbot') . '</p>';
        $this->openForm('ascent_chatbot_setup_business');
        echo '<table class="form-table" role="presentation"><tbody>';
        (new SettingsPage())->renderBusinessFields($business);
        echo '</tbody></table>';
        submit_button(__('Guardar y continuar', 'ascent-chatbot'));
        echo '</form>';
    }

    private function renderAppearanceStep(array $appearance): void
    {
        echo '<h2>' . esc_html__('Apariencia', 'ascent-chatbot') . '</h2>';
        echo '<p>' . esc_html__('Elige una apariencia y comprueba la vista previa del chat público.', 'ascent-chatbot') . '</p>';
        $this->openForm('ascent_chatbot_setup_appearance');
        (new AppearancePage())->renderFields($appearance);
        submit_button(__('Guardar y continuar', 'ascent-chatbot'));
        echo '</form>';
        echo '<p><a href="' . esc_url($this->stepUrl(1)) . '">' . esc_html__('Volver al negocio', 'ascent-chatbot') . '</a></p>';
    }

    private function renderFinishStep(array $business, array $appearance): void
    {
        echo '<h2>' . esc_html__('Revisar y finalizar', 'ascent-chatbot') . '</h2>';
        echo '<dl class="ascent-chatbot-summary">';
        $this->summaryRow(__('Negocio', 'ascent-chatbot'), (string) $business['name']);
        $this->summaryRow(__('Correo de contacto', 'ascent-chatbot'), (string) $business['contact_email']);
        $this->summaryRow(__('Título del chat', 'ascent-chatbot'), (string) $appearance['chat_title']);
        $this->summaryRow(__('Color del botón', 'ascent-chatbot'), (string) $appearance['primary_color']);
        $this->summaryRow(__('Color del icono', 'ascent-chatbot'), (string) $appearance['button_text_color']);
        $this->summaryRow(__('Fondo del encabezado', 'ascent-chatbot'), (string) $appearance['header_background_color']);
        $this->summaryRow(__('Texto del encabezado', 'ascent-chatbot'), (string) $appearance['header_text_color']);
        $this->summaryRow(__('Fondo de la ventana', 'ascent-chatbot'), (string) $appearance['panel_background_color']);
        $this->summaryRow(__('Fondo del mensaje', 'ascent-chatbot'), (string) $appearance['message_background_color']);
        $this->summaryRow(__('Texto del mensaje', 'ascent-chatbot'), (string) $appearance['message_text_color']);
        $this->summaryRow(__('Mensaje de bienvenida', 'ascent-chatbot'), (string) $appearance['welcome_message']);
        $icons = [
            'chat' => __('Chat', 'ascent-chatbot'),
            'sparkle' => __('Estrella', 'ascent-chatbot'),
            'cart' => __('Carrito', 'ascent-chatbot'),
            'custom' => __('Imagen personalizada', 'ascent-chatbot'),
        ];
        $shapes = [
            'circle' => __('Círculo', 'ascent-chatbot'),
            'rounded' => __('Cuadrado redondeado', 'ascent-chatbot'),
            'square' => __('Cuadrado', 'ascent-chatbot'),
        ];
        $sizes = [
            'small' => __('Pequeño', 'ascent-chatbot'),
            'medium' => __('Mediano', 'ascent-chatbot'),
            'large' => __('Grande', 'ascent-chatbot'),
        ];
        $this->summaryRow(__('Icono', 'ascent-chatbot'), $icons[$appearance['button_icon']] ?? $icons['chat']);
        $this->summaryRow(__('Forma del botón', 'ascent-chatbot'), $shapes[$appearance['button_shape']] ?? $shapes['circle']);
        $this->summaryRow(__('Tamaño del botón', 'ascent-chatbot'), $sizes[$appearance['button_size']] ?? $sizes['medium']);
        $this->summaryRow(__('Posición del chat', 'ascent-chatbot'), $appearance['position'] === 'left' ? __('Izquierda', 'ascent-chatbot') : __('Derecha', 'ascent-chatbot'));
        echo '</dl>';
        echo '<p>' . esc_html__('Finalizar marca el setup como completado. Para mostrar el chat, habilítalo en Configuración.', 'ascent-chatbot') . '</p>';
        $this->openForm('ascent_chatbot_setup_complete');
        submit_button(__('Finalizar configuración inicial', 'ascent-chatbot'));
        echo '</form>';
        echo '<p><a href="' . esc_url($this->stepUrl(2)) . '">' . esc_html__('Volver a apariencia', 'ascent-chatbot') . '</a></p>';
    }

    private function summaryRow(string $label, string $value): void
    {
        echo '<dt>' . esc_html($label) . '</dt><dd>' . esc_html($value) . '</dd>';
    }

    private function openForm(string $action): void
    {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr($action) . '">';
        wp_nonce_field($action);
    }

    private function stepUrl(int $step): string
    {
        return add_query_arg(
            ['page' => 'ascent-chatbot-setup', 'step' => $step],
            admin_url('admin.php')
        );
    }

    private function redirectToStep(int $step): void
    {
        wp_safe_redirect($this->stepUrl($step));
        exit;
    }

    private function requirePermission(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('No tienes permiso para usar el asistente.', 'ascent-chatbot'));
        }
    }
}
