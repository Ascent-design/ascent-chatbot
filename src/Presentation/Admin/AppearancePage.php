<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Presentation\Admin;

use Ascent\Chatbot\Infrastructure\Persistence\AppearanceStore;

final class AppearancePage
{
    private const COLOR_KEYS = [
        'primary_color',
        'button_text_color',
        'header_background_color',
        'header_text_color',
        'panel_background_color',
        'message_background_color',
        'message_text_color',
    ];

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
        $appearancePage = $hook === 'ascent-chatbot_page_ascent-chatbot-appearance';
        $setupPage = $hook === 'ascent-chatbot_page_ascent-chatbot-setup';
        if (! $appearancePage && ! $setupPage) {
            return;
        }

        wp_enqueue_style(
            'ascent_chatbot_admin_appearance',
            ASCENT_CHATBOT_URL . 'resources/assets/admin/appearance.css',
            [],
            ASCENT_CHATBOT_VERSION
        );
        $setupStep = isset($_GET['step']) && is_scalar($_GET['step']) ? (int) $_GET['step'] : 1;
        if ($setupPage && $setupStep !== 2) {
            return;
        }

        wp_enqueue_media();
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
        echo '<p>' . esc_html__('Personaliza el chat público y comprueba la vista previa.', 'ascent-chatbot') . '</p>';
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
        $appearance = array_merge((new AppearanceStore())->get(), $appearance);
        foreach (self::COLOR_KEYS as $key) {
            $appearance[$key] = $this->validColor((string) $appearance[$key], '#2563eb');
        }
        $iconId = absint($appearance['button_icon_attachment_id']);
        $iconUrl = $iconId > 0 && wp_attachment_is_image($iconId)
            ? wp_get_attachment_image_url($iconId, 'thumbnail')
            : false;

        echo '<div class="ascent-chatbot-appearance-layout"><div>';
        echo '<table class="form-table" role="presentation"><tbody>';
        $this->section(__('Identidad', 'ascent-chatbot'));
        $this->textField('chat_title', __('Título del chat', 'ascent-chatbot'), (string) $appearance['chat_title'], 80);
        $this->textField('welcome_message', __('Mensaje de bienvenida', 'ascent-chatbot'), (string) $appearance['welcome_message'], 160);
        $this->section(__('Colores', 'ascent-chatbot'));
        foreach ($this->colorLabels() as $key => $label) {
            $this->colorField($key, $label, (string) $appearance[$key]);
        }
        $this->section(__('Botón', 'ascent-chatbot'));
        $this->selectField('button_icon', __('Icono', 'ascent-chatbot'), (string) $appearance['button_icon'], [
            'chat' => __('Chat', 'ascent-chatbot'),
            'sparkle' => __('Estrella', 'ascent-chatbot'),
            'cart' => __('Carrito', 'ascent-chatbot'),
            'custom' => __('Imagen personalizada', 'ascent-chatbot'),
        ]);
        echo '<tr><th scope="row">' . esc_html__('Imagen del icono', 'ascent-chatbot') . '</th><td>';
        echo '<input type="hidden" id="button_icon_attachment_id" name="button_icon_attachment_id" value="' . esc_attr((string) $iconId) . '">';
        echo '<button type="button" class="button" data-ascent-select-icon data-title="' . esc_attr__('Elegir imagen del icono', 'ascent-chatbot') . '" data-button="' . esc_attr__('Usar como icono', 'ascent-chatbot') . '">';
        echo esc_html__('Elegir imagen', 'ascent-chatbot') . '</button> ';
        echo '<button type="button" class="button" data-ascent-remove-icon>' . esc_html__('Quitar imagen', 'ascent-chatbot') . '</button>';
        echo '<p class="description">' . esc_html__('Usa una imagen de la biblioteca de WordPress si eliges «Imagen personalizada».', 'ascent-chatbot') . '</p>';
        echo '</td></tr>';
        $this->selectField('button_shape', __('Forma del botón', 'ascent-chatbot'), (string) $appearance['button_shape'], [
            'circle' => __('Círculo', 'ascent-chatbot'),
            'rounded' => __('Cuadrado redondeado', 'ascent-chatbot'),
            'square' => __('Cuadrado', 'ascent-chatbot'),
        ]);
        $this->selectField('button_size', __('Tamaño del botón', 'ascent-chatbot'), (string) $appearance['button_size'], [
            'small' => __('Pequeño', 'ascent-chatbot'),
            'medium' => __('Mediano', 'ascent-chatbot'),
            'large' => __('Grande', 'ascent-chatbot'),
        ]);
        echo '<tr><th scope="row"><label for="icon_size">' . esc_html__('Tamaño del icono', 'ascent-chatbot') . '</label></th><td>';
        echo '<input id="icon_size" name="icon_size" type="number" min="16" max="56" step="1" value="' . esc_attr((string) $appearance['icon_size']) . '"> px';
        echo '<p class="description">' . esc_html__('Entre 16 y 56 px. El icono siempre cabe dentro del botón.', 'ascent-chatbot') . '</p></td></tr>';
        $this->selectField('launcher_animation', __('Animación del botón', 'ascent-chatbot'), (string) $appearance['launcher_animation'], [
            'sway' => __('Oscilación suave', 'ascent-chatbot'),
            'none' => __('Sin animación', 'ascent-chatbot'),
        ]);
        $this->textField('banner_text', __('Mensaje junto al botón', 'ascent-chatbot'), (string) $appearance['banner_text'], 80);
        echo '<tr><th></th><td><p class="description">' . esc_html__('Opcional. Se muestra como invitación sobre el botón cuando el chat está cerrado.', 'ascent-chatbot') . '</p></td></tr>';
        $this->selectField('chat_position', __('Posición del chat', 'ascent-chatbot'), (string) $appearance['position'], [
            'right' => __('Derecha', 'ascent-chatbot'),
            'left' => __('Izquierda', 'ascent-chatbot'),
        ]);
        echo '</tbody></table></div>';

        echo '<div class="ascent-chatbot-preview-wrap"><h2>' . esc_html__('Vista previa', 'ascent-chatbot') . '</h2>';
        echo '<div class="ascent-chatbot-preview" data-ascent-preview data-position="' . esc_attr((string) $appearance['position']) . '" data-icon="' . esc_attr((string) $appearance['button_icon']) . '" data-shape="' . esc_attr((string) $appearance['button_shape']) . '" data-size="' . esc_attr((string) $appearance['button_size']) . '" data-animation="' . esc_attr((string) $appearance['launcher_animation']) . '"';
        echo ' style="' . esc_attr($this->previewStyle($appearance) . ';--ascent-chatbot-icon-size:' . (int) $appearance['icon_size'] . 'px') . '">';
        echo '<div class="ascent-chatbot-preview__window">';
        echo '<div class="ascent-chatbot-preview__header" data-ascent-preview-title>' . esc_html((string) $appearance['chat_title']) . '</div>';
        echo '<div class="ascent-chatbot-preview__body"><p data-ascent-preview-message>' . esc_html((string) $appearance['welcome_message']) . '</p></div>';
        echo '</div><span class="ascent-chatbot-preview__banner" data-ascent-preview-banner' . ($appearance['banner_text'] === '' ? ' hidden' : '') . '>' . esc_html((string) $appearance['banner_text']) . '</span><span class="ascent-chatbot-preview__launcher" aria-hidden="true">';
        echo '<span class="dashicons dashicons-format-chat" data-ascent-icon="chat"></span>';
        echo '<span class="dashicons dashicons-star-filled" data-ascent-icon="sparkle"></span>';
        echo '<span class="dashicons dashicons-cart" data-ascent-icon="cart"></span>';
        echo '<img data-ascent-custom-icon' . ($iconUrl ? ' src="' . esc_url($iconUrl) . '"' : '') . ' alt="">';
        echo '</span></div></div></div>';
    }

    public function appearanceFromPost(): array
    {
        $colors = [];
        foreach (self::COLOR_KEYS as $key) {
            $value = sanitize_hex_color($this->postedText($key));
            if ($value === null || ! preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
                wp_die(esc_html__('Todos los colores deben tener seis dígitos hexadecimales.', 'ascent-chatbot'));
            }
            $colors[$key] = $value;
        }

        $title = sanitize_text_field($this->postedText('chat_title'));
        if ($title === '') {
            wp_die(esc_html__('El título del chat no puede estar vacío.', 'ascent-chatbot'));
        }

        $position = $this->allowedValue('chat_position', ['left', 'right']);
        $shape = $this->allowedValue('button_shape', ['circle', 'rounded', 'square']);
        $size = $this->allowedValue('button_size', ['small', 'medium', 'large']);
        $icon = $this->allowedValue('button_icon', ['chat', 'sparkle', 'cart', 'custom']);
        $iconId = absint($this->postedText('button_icon_attachment_id'));
        $iconSize = (int) $this->postedText('icon_size');
        if ($iconSize < 16 || $iconSize > 56) {
            wp_die(esc_html__('El tamaño del icono debe estar entre 16 y 56 px.', 'ascent-chatbot'));
        }
        $bannerText = sanitize_text_field($this->postedText('banner_text'));
        $bannerLength = function_exists('mb_strlen') ? mb_strlen($bannerText, 'UTF-8') : strlen($bannerText);
        if ($bannerLength > 80) {
            wp_die(esc_html__('El mensaje del botón no puede superar 80 caracteres.', 'ascent-chatbot'));
        }
        if ($icon === 'custom' && ($iconId === 0 || ! wp_attachment_is_image($iconId))) {
            wp_die(esc_html__('Elige una imagen válida para el icono personalizado.', 'ascent-chatbot'));
        }

        return array_merge($colors, [
            'chat_title' => $title,
            'welcome_message' => sanitize_text_field($this->postedText('welcome_message')),
            'position' => $position,
            'button_shape' => $shape,
            'button_size' => $size,
            'icon_size' => $iconSize,
            'launcher_animation' => $this->allowedValue('launcher_animation', ['sway', 'none']),
            'banner_text' => $bannerText,
            'button_icon' => $icon,
            'button_icon_attachment_id' => $iconId,
        ]);
    }

    private function previewStyle(array $appearance): string
    {
        $keys = [
            '--ascent-chatbot-primary' => 'primary_color',
            '--ascent-chatbot-button-text' => 'button_text_color',
            '--ascent-chatbot-header' => 'header_background_color',
            '--ascent-chatbot-header-text' => 'header_text_color',
            '--ascent-chatbot-panel' => 'panel_background_color',
            '--ascent-chatbot-message-bg' => 'message_background_color',
            '--ascent-chatbot-message-text' => 'message_text_color',
        ];
        $parts = [];
        foreach ($keys as $variable => $key) {
            $parts[] = $variable . ':' . $appearance[$key];
        }
        return implode(';', $parts);
    }

    private function validColor(string $value, string $fallback): string
    {
        $color = sanitize_hex_color($value);
        return $color !== null && preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : $fallback;
    }

    private function colorLabels(): array
    {
        return [
            'primary_color' => __('Color del botón', 'ascent-chatbot'),
            'button_text_color' => __('Color del icono', 'ascent-chatbot'),
            'header_background_color' => __('Fondo del encabezado', 'ascent-chatbot'),
            'header_text_color' => __('Texto del encabezado', 'ascent-chatbot'),
            'panel_background_color' => __('Fondo de la ventana', 'ascent-chatbot'),
            'message_background_color' => __('Fondo del mensaje', 'ascent-chatbot'),
            'message_text_color' => __('Texto del mensaje', 'ascent-chatbot'),
        ];
    }

    private function section(string $label): void
    {
        echo '<tr class="ascent-chatbot-form-section"><th colspan="2">' . esc_html($label) . '</th></tr>';
    }

    private function textField(string $key, string $label, string $value, int $maxLength): void
    {
        echo '<tr><th scope="row"><label for="' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td>';
        echo '<input id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" type="text" class="regular-text" maxlength="' . esc_attr((string) $maxLength) . '" value="' . esc_attr($value) . '">';
        echo '</td></tr>';
    }

    private function colorField(string $key, string $label, string $value): void
    {
        echo '<tr><th scope="row"><label for="' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td>';
        echo '<input id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" type="color" value="' . esc_attr($value) . '">';
        echo '</td></tr>';
    }

    private function selectField(string $key, string $label, string $value, array $options): void
    {
        echo '<tr><th scope="row"><label for="' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td>';
        echo '<select id="' . esc_attr($key) . '" name="' . esc_attr($key) . '">';
        foreach ($options as $option => $text) {
            echo '<option value="' . esc_attr($option) . '"' . selected($value, $option, false) . '>' . esc_html($text) . '</option>';
        }
        echo '</select></td></tr>';
    }

    private function allowedValue(string $key, array $allowed): string
    {
        $value = $this->postedText($key);
        if (! in_array($value, $allowed, true)) {
            wp_die(esc_html__('Una opción de apariencia no es válida.', 'ascent-chatbot'));
        }
        return $value;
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
