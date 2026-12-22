<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Presentation\Widget;

use Ascent\Chatbot\Application\ConversationService;
use Ascent\Chatbot\Application\WhatsAppLink;
use Ascent\Chatbot\Infrastructure\Persistence\AppearanceStore;
use Ascent\Chatbot\Infrastructure\Persistence\SettingsStore;
use Ascent\Chatbot\Infrastructure\Persistence\WhatsAppStore;

final class ChatWidget
{
    public function enqueueAssets(): void
    {
        if (! $this->isEnabled()) {
            return;
        }
        wp_enqueue_style(
            'ascent_chatbot_public',
            ASCENT_CHATBOT_URL . 'resources/assets/public/chat.css',
            [],
            ASCENT_CHATBOT_VERSION
        );
        wp_enqueue_script(
            'ascent_chatbot_public',
            ASCENT_CHATBOT_URL . 'resources/assets/public/chat.js',
            [],
            ASCENT_CHATBOT_VERSION,
            true
        );
        $config = [
            'endpoint' => esc_url_raw(rest_url('ascent-chatbot/v1/message')),
            'initialMenu' => (new ConversationService())->initialMenu(),
            'labels' => [
                'send' => __('Enviar', 'ascent-chatbot'),
                'typing' => __('Escribiendo…', 'ascent-chatbot'),
                'error' => __('Uy, algo salió mal. ¿Lo intentamos otra vez?', 'ascent-chatbot'),
                'rateLimit' => __('Recibí muchos mensajes seguidos. Espera un minuto y continuamos.', 'ascent-chatbot'),
                'priceMissing' => __('Precio no disponible', 'ascent-chatbot'),
                'outOfStock' => __('Agotado', 'ascent-chatbot'),
            ],
        ];
        $whatsApp = (new WhatsAppStore())->get();
        $number = (new WhatsAppLink())->normalizeNumber((string) $whatsApp['number']);
        if (! empty($whatsApp['enabled']) && $number !== '') {
            $config['whatsapp'] = [
                'number' => $number,
                'message' => (string) $whatsApp['message'],
                'productLabel' => __('Consultar por WhatsApp', 'ascent-chatbot'),
                'productInterest' => __('Me interesa:', 'ascent-chatbot'),
            ];
        }
        wp_add_inline_script(
            'ascent_chatbot_public',
            'window.ascentChatbotPublicConfig = ' . wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';',
            'before'
        );
    }

    public function render(): void
    {
        if (! $this->isEnabled()) {
            return;
        }
        $appearance = (new AppearanceStore())->get();
        $position = $appearance['position'] === 'left' ? 'left' : 'right';
        $shape = in_array($appearance['button_shape'], ['circle', 'rounded', 'square'], true) ? $appearance['button_shape'] : 'circle';
        $size = in_array($appearance['button_size'], ['small', 'medium', 'large'], true) ? $appearance['button_size'] : 'medium';
        $iconSize = max(16, min(56, (int) $appearance['icon_size']));
        $animation = $appearance['launcher_animation'] === 'sway' ? 'sway' : 'none';
        $banner = trim((string) $appearance['banner_text']);
        $icon = in_array($appearance['button_icon'], ['chat', 'sparkle', 'cart', 'custom'], true) ? $appearance['button_icon'] : 'chat';
        $iconId = (int) $appearance['button_icon_attachment_id'];
        $customIcon = $icon === 'custom' && $iconId > 0 && wp_attachment_is_image($iconId)
            ? wp_get_attachment_image_url($iconId, 'thumbnail') : false;
        if (! $customIcon && $icon === 'custom') {
            $icon = 'chat';
        }
        $colors = [
            '--asc-primary' => $appearance['primary_color'],
            '--asc-button-text' => $appearance['button_text_color'],
            '--asc-header-bg' => $appearance['header_background_color'],
            '--asc-header-text' => $appearance['header_text_color'],
            '--asc-panel-bg' => $appearance['panel_background_color'],
            '--asc-message-bg' => $appearance['message_background_color'],
            '--asc-message-text' => $appearance['message_text_color'],
        ];
        $style = '';
        foreach ($colors as $property => $value) {
            $color = sanitize_hex_color((string) $value);
            if (is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
                $style .= $property . ':' . $color . ';';
            }
        }
        $style .= '--asc-icon-size:' . $iconSize . 'px;';
        $title = (string) $appearance['chat_title'];
        echo '<div id="ascent-chatbot-widget" class="ascent-chatbot" data-position="' . esc_attr($position) . '" data-shape="' . esc_attr($shape) . '" data-size="' . esc_attr($size) . '" data-animation="' . esc_attr($animation) . '" style="' . esc_attr($style) . '">';
        echo '<button type="button" class="ascent-chatbot__launcher" data-ascent-launcher aria-expanded="false" aria-controls="ascent-chatbot-panel" aria-label="' . esc_attr(sprintf(__('Abrir chat: %s', 'ascent-chatbot'), $title)) . '">';
        if ($customIcon) {
            echo '<img src="' . esc_url($customIcon) . '" alt="" width="32" height="32">';
        } else {
            $paths = [
                'chat' => '<path d="M4 5h16v12H8l-4 3V5z"/>',
                'sparkle' => '<path d="m12 2 2.5 7.5L22 12l-7.5 2.5L12 22l-2.5-7.5L2 12l7.5-2.5L12 2z"/>',
                'cart' => '<path d="M3 4h2l2 11h12l2-8H6M9 20h.01M18 20h.01"/>',
            ];
            echo '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$icon] . '</svg>';
        }
        echo '</button>';
        if ($banner !== '') {
            echo '<button type="button" class="ascent-chatbot__banner" data-ascent-banner>' . esc_html($banner) . '</button>';
        }
        echo '<section id="ascent-chatbot-panel" class="ascent-chatbot__panel" role="dialog" aria-label="' . esc_attr($title) . '" hidden>';
        echo '<header class="ascent-chatbot__header"><strong>' . esc_html($title) . '</strong><button type="button" class="ascent-chatbot__close" data-ascent-close aria-label="' . esc_attr__('Cerrar chat', 'ascent-chatbot') . '">×</button></header>';
        echo '<div class="ascent-chatbot__messages" data-ascent-messages role="log" aria-live="polite"></div>';
        echo '<div class="ascent-chatbot__options" data-ascent-options></div>';
        $whatsApp = (new WhatsAppStore())->get();
        $whatsAppUrl = ! empty($whatsApp['enabled'])
            ? (new WhatsAppLink())->build((string) $whatsApp['number'], (string) $whatsApp['message']) : '';
        if ($whatsAppUrl !== '') {
            echo '<a class="ascent-chatbot__whatsapp" href="' . esc_url($whatsAppUrl) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Hablar por WhatsApp', 'ascent-chatbot') . '</a>';
        }
        echo '<form class="ascent-chatbot__form" data-ascent-form><label class="ascent-chatbot__sr-only" for="ascent-chatbot-message">' . esc_html__('Escribe un mensaje', 'ascent-chatbot') . '</label>';
        echo '<input id="ascent-chatbot-message" data-ascent-input type="text" maxlength="300" autocomplete="off" placeholder="' . esc_attr__('Escribe un mensaje…', 'ascent-chatbot') . '" required>';
        echo '<button type="submit" data-ascent-send>' . esc_html__('Enviar', 'ascent-chatbot') . '</button></form>';
        echo '<button type="button" class="ascent-chatbot__reset" data-ascent-reset>' . esc_html__('Reiniciar conversación', 'ascent-chatbot') . '</button>';
        echo '<span class="ascent-chatbot__sr-only" data-ascent-welcome>' . esc_html((string) $appearance['welcome_message']) . '</span>';
        echo '</section></div>';
    }

    private function isEnabled(): bool
    {
        return ! empty((new SettingsStore())->settings()['chatbot_enabled']);
    }
}
