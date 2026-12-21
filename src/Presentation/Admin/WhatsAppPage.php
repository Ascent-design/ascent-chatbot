<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Presentation\Admin;

use Ascent\Chatbot\Application\WhatsAppLink;
use Ascent\Chatbot\Infrastructure\Persistence\WhatsAppStore;

final class WhatsAppPage
{
    public function register(): void
    {
        add_submenu_page(
            'ascent-chatbot',
            __('WhatsApp', 'ascent-chatbot'),
            __('WhatsApp', 'ascent-chatbot'),
            'manage_options',
            'ascent-chatbot-whatsapp',
            [$this, 'render']
        );
    }

    public function render(): void
    {
        $this->requirePermission();
        $values = (new WhatsAppStore())->get();
        echo '<div class="wrap"><h1>' . esc_html__('WhatsApp', 'ascent-chatbot') . '</h1>';
        echo '<p>' . esc_html__('Añade un enlace de contacto al chat. Al pulsarlo, el visitante abre WhatsApp con un mensaje preparado y decide si lo envía.', 'ascent-chatbot') . '</p>';
        if (isset($_GET['saved']) && $_GET['saved'] === '1') {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Configuración guardada.', 'ascent-chatbot') . '</p></div>';
        }
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="ascent_chatbot_save_whatsapp">';
        wp_nonce_field('ascent_chatbot_save_whatsapp');
        echo '<table class="form-table" role="presentation"><tbody>';
        echo '<tr><th scope="row">' . esc_html__('Estado', 'ascent-chatbot') . '</th><td><label>';
        echo '<input type="checkbox" name="whatsapp_enabled" value="1" ' . checked(! empty($values['enabled']), true, false) . '> ';
        echo esc_html__('Mostrar enlaces de WhatsApp en el chat', 'ascent-chatbot') . '</label></td></tr>';
        echo '<tr><th scope="row"><label for="whatsapp_number">' . esc_html__('Número de WhatsApp', 'ascent-chatbot') . '</label></th><td>';
        echo '<input id="whatsapp_number" name="whatsapp_number" type="tel" class="regular-text" value="' . esc_attr((string) $values['number']) . '" placeholder="+51 999 247 629" maxlength="30">';
        echo '<p class="description">' . esc_html__('Incluye el código de país. Ejemplo: +51 999 247 629. El número debe tener entre 8 y 15 dígitos.', 'ascent-chatbot') . '</p></td></tr>';
        echo '<tr><th scope="row"><label for="whatsapp_message">' . esc_html__('Mensaje preparado', 'ascent-chatbot') . '</label></th><td>';
        echo '<textarea id="whatsapp_message" name="whatsapp_message" class="large-text" rows="3" maxlength="500">' . esc_textarea((string) $values['message']) . '</textarea>';
        echo '<p class="description">' . esc_html__('Se muestra al abrir WhatsApp. Si el visitante consulta un producto, se añaden su nombre y enlace. El visitante puede editar el mensaje antes de enviarlo.', 'ascent-chatbot') . '</p></td></tr>';
        echo '</tbody></table>';
        submit_button(__('Guardar cambios', 'ascent-chatbot'));
        echo '</form></div>';
    }

    public function save(): void
    {
        $this->requirePermission();
        check_admin_referer('ascent_chatbot_save_whatsapp');
        $enabled = isset($_POST['whatsapp_enabled']) && $_POST['whatsapp_enabled'] === '1';
        $number = sanitize_text_field($this->postedText('whatsapp_number'));
        $message = sanitize_textarea_field($this->postedText('whatsapp_message'));
        $messageLength = function_exists('mb_strlen') ? mb_strlen($message) : strlen($message);
        if ($messageLength > 500) {
            wp_die(esc_html__('El mensaje no puede superar 500 caracteres.', 'ascent-chatbot'));
        }
        $normalized = (new WhatsAppLink())->normalizeNumber($number);
        if (($enabled || $number !== '') && $normalized === '') {
            wp_die(esc_html__('Introduce un número internacional válido para activar WhatsApp.', 'ascent-chatbot'));
        }
        (new WhatsAppStore())->save([
            'enabled' => $enabled,
            'number' => $normalized,
            'message' => $message,
        ]);
        wp_safe_redirect(add_query_arg(
            ['page' => 'ascent-chatbot-whatsapp', 'saved' => '1'],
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

    private function postedText(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? wp_unslash($value) : '';
    }
}
