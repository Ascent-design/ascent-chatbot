<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Presentation\Admin;

use Ascent\Chatbot\Infrastructure\Persistence\AppearanceStore;

final class AppearancePage
{
    public function register(): void
    {
        add_submenu_page(
            'ascent-chatbot',
            __('Apariencia de ASCENT Chatbot', 'ascent-chatbot'),
            __('Apariencia', 'ascent-chatbot'),
            'manage_options',
            'ascent-chatbot-appearance',
            [$this, 'render']
        );
    }

    public function enqueueAssets(string $hook): void
    {
        if (! in_array($hook, [
            'ascent-chatbot_page_ascent-chatbot-appearance',
            'ascent-chatbot_page_ascent-chatbot-setup',
        ], true)) {
            return;
        }

        wp_enqueue_style(
            'ascent_chatbot_admin_appearance',
            ASCENT_CHATBOT_URL . 'resources/assets/admin/appearance.css',
            [],
            ASCENT_CHATBOT_VERSION
        );
        wp_enqueue_script(
            'ascent_chatbot_admin_appearance',
            ASCENT_CHATBOT_URL . 'resources/assets/admin/appearance.js',
            [],
            ASCENT_CHATBOT_VERSION,
            true
        );
    }

    public function render(): void
    {
        $this->requirePermission();
        $appearance = (new AppearanceStore())->get();
        echo '<div class="wrap"><h1>' . esc_html__('Apariencia de ASCENT Chatbot', 'ascent-chatbot') . '</h1>';
        if (isset($_GET['saved']) && $_GET['saved'] === '1') {
            echo '<div class="notice notice-success is-dismissible"><p>';
            echo esc_html__('Apariencia guardada.', 'ascent-chatbot');
            echo '</p></div>';
        }
        echo '<p>' . esc_html__('Vista previa administrativa; el widget público se agregará más adelante.', 'ascent-chatbot') . '</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="ascent_chatbot_save_appearance">';
        wp_nonce_field('ascent_chatbot_save_appearance');
        $this->renderFields($appearance);
        submit_button(__('Guardar apariencia', 'ascent-chatbot'));
        echo '</form></div>';
    }

    public function save(): void
    {
        $this->requirePermission();
        check_admin_referer('ascent_chatbot_save_appearance');
        (new AppearanceStore())->save($this->appearanceFromPost());
        wp_safe_redirect(add_query_arg(
            ['page' => 'ascent-chatbot-appearance', 'saved' => '1'],
            admin_url('admin.php')
        ));
        exit;
    }

    public function renderFields(array $appearance): void
    {
        $color = (string) ($appearance['primary_color'] ?? '#2563eb');
        $message = (string) ($appearance['welcome_message'] ?? '');
        $position = (string) ($appearance['position'] ?? 'right');

        echo '<div class="ascent-chatbot-appearance-layout"><div>';
        echo '<table class="form-table" role="presentation"><tbody>';
        echo '<tr><th scope="row"><label for="primary_color">' . esc_html__('Color principal', 'ascent-chatbot') . '</label></th><td>';
        echo '<input id="primary_color" name="primary_color" type="color" value="' . esc_attr($color) . '">';
        echo '</td></tr>';
        echo '<tr><th scope="row"><label for="welcome_message">' . esc_html__('Mensaje de bienvenida', 'ascent-chatbot') . '</label></th><td>';
        echo '<input id="welcome_message" name="welcome_message" type="text" class="regular-text" maxlength="160" value="' . esc_attr($message) . '">';
        echo '</td></tr>';
        echo '<tr><th scope="row"><label for="chat_position">' . esc_html__('Posición del chat', 'ascent-chatbot') . '</label></th><td>';
        echo '<select id="chat_position" name="chat_position">';
        echo '<option value="right"' . selected($position, 'right', false) . '>' . esc_html__('Derecha', 'ascent-chatbot') . '</option>';
        echo '<option value="left"' . selected($position, 'left', false) . '>' . esc_html__('Izquierda', 'ascent-chatbot') . '</option>';
        echo '</select></td></tr></tbody></table></div>';
        echo '<div class="ascent-chatbot-preview-wrap"><h2>' . esc_html__('Vista previa', 'ascent-chatbot') . '</h2>';
        echo '<div class="ascent-chatbot-preview" data-ascent-preview data-position="' . esc_attr($position) . '" style="--ascent-chatbot-primary:' . esc_attr($color) . '">';
        echo '<div class="ascent-chatbot-preview__bubble">';
        echo '<strong>' . esc_html__('ASCENT Chatbot', 'ascent-chatbot') . '</strong>';
        echo '<p data-ascent-preview-message>' . esc_html($message) . '</p>';
        echo '</div><span class="ascent-chatbot-preview__launcher" aria-hidden="true">✦</span>';
        echo '</div></div></div>';
    }

    public function appearanceFromPost(): array
    {
        $color = sanitize_hex_color($this->postedText('primary_color'));
        if ($color === null || ! preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            wp_die(esc_html__('El color principal debe tener seis dígitos hexadecimales.', 'ascent-chatbot'));
        }

        $position = $this->postedText('chat_position');
        if (! in_array($position, ['left', 'right'], true)) {
            wp_die(esc_html__('La posición del chat no es válida.', 'ascent-chatbot'));
        }

        return [
            'primary_color' => $color,
            'welcome_message' => sanitize_text_field($this->postedText('welcome_message')),
            'position' => $position,
        ];
    }

    private function postedText(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? wp_unslash($value) : '';
    }

    private function requirePermission(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('No tienes permiso para modificar esta apariencia.', 'ascent-chatbot'));
        }
    }
}
