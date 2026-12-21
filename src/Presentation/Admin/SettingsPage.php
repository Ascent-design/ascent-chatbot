<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Presentation\Admin;

use Ascent\Chatbot\Infrastructure\Persistence\SettingsStore;

final class SettingsPage
{
    public function register(): void
    {
        add_submenu_page(
            'ascent-chatbot',
            __('Configuración de ASCENT Chatbot', 'ascent-chatbot'),
            __('Configuración', 'ascent-chatbot'),
            'manage_options',
            'ascent-chatbot-settings',
            [$this, 'render']
        );
    }

    public function render(): void
    {
        $this->requirePermission();
        $store = new SettingsStore();
        $business = $store->business();
        $settings = $store->settings();

        echo '<div class="wrap"><h1>' . esc_html__('Configuración de ASCENT Chatbot', 'ascent-chatbot') . '</h1>';
        if (isset($_GET['saved']) && $_GET['saved'] === '1') {
            echo '<div class="notice notice-success is-dismissible"><p>';
            echo esc_html__('Configuración guardada.', 'ascent-chatbot');
            echo '</p></div>';
        }
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="ascent_chatbot_save_settings">';
        wp_nonce_field('ascent_chatbot_save_settings');
        echo '<table class="form-table" role="presentation"><tbody>';
        $this->renderBusinessFields($business);
        echo '<tr><th scope="row">' . esc_html__('Estado general', 'ascent-chatbot') . '</th><td><label>';
        echo '<input type="checkbox" name="chatbot_enabled" value="1" ' . checked(! empty($settings['chatbot_enabled']), true, false) . '> ';
        echo esc_html__('Chatbot habilitado', 'ascent-chatbot') . '</label>';
        echo '<p class="description">' . esc_html__('Cuando está habilitado, el chat se muestra en las páginas públicas del sitio.', 'ascent-chatbot') . '</p>';
        echo '</td></tr></tbody></table>';
        submit_button(__('Guardar cambios', 'ascent-chatbot'));
        echo '</form></div>';
    }

    public function save(): void
    {
        $this->requirePermission();
        check_admin_referer('ascent_chatbot_save_settings');

        (new SettingsStore())->save(
            $this->businessFromPost(),
            isset($_POST['chatbot_enabled']) && $_POST['chatbot_enabled'] === '1'
        );

        wp_safe_redirect(add_query_arg(
            ['page' => 'ascent-chatbot-settings', 'saved' => '1'],
            admin_url('admin.php')
        ));
        exit;
    }

    private function requirePermission(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('No tienes permiso para modificar esta configuración.', 'ascent-chatbot'));
        }
    }

    public function renderBusinessFields(array $business): void
    {
        $this->textField('business_name', __('Nombre del negocio', 'ascent-chatbot'), (string) ($business['name'] ?? ''));
        echo '<tr><th scope="row"><label for="business_description">' . esc_html__('Descripción', 'ascent-chatbot') . '</label></th><td>';
        echo '<textarea id="business_description" name="business_description" class="large-text" rows="4">' . esc_textarea((string) ($business['description'] ?? '')) . '</textarea>';
        echo '</td></tr>';
        $this->textField('contact_email', __('Correo de contacto', 'ascent-chatbot'), (string) ($business['contact_email'] ?? ''), 'email');
    }

    public function businessFromPost(): array
    {
        $name = sanitize_text_field($this->postedText('business_name'));
        $description = sanitize_textarea_field($this->postedText('business_description'));
        $email = sanitize_email($this->postedText('contact_email'));
        if ($email !== '' && ! is_email($email)) {
            wp_die(esc_html__('El correo de contacto no es válido.', 'ascent-chatbot'));
        }

        return [
            'name' => $name,
            'description' => $description,
            'contact_email' => $email,
        ];
    }

    private function textField(string $key, string $label, string $value, string $type = 'text'): void
    {
        echo '<tr><th scope="row"><label for="' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td>';
        echo '<input id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" type="' . esc_attr($type) . '" class="regular-text" value="' . esc_attr($value) . '">';
        echo '</td></tr>';
    }

    private function postedText(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? wp_unslash($value) : '';
    }
}
