<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Presentation\Admin;

use Ascent\Chatbot\Application\ChatResponder;
use Ascent\Chatbot\Infrastructure\Persistence\RulesStore;
use Ascent\Chatbot\Infrastructure\WooCommerce\ProductCatalog;

final class ProductSearchPage
{
    public function register(): void
    {
        add_submenu_page(
            'ascent-chatbot',
            __('Buscar productos', 'ascent-chatbot'),
            __('Buscar productos', 'ascent-chatbot'),
            'manage_options',
            'ascent-chatbot-products',
            [$this, 'render']
        );
    }

    public function render(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('No tienes permiso para buscar productos.', 'ascent-chatbot'));
        }
        $message = '';
        if (isset($_POST['ascent_chatbot_product_query'])) {
            check_admin_referer('ascent_chatbot_test_products');
            $posted = $_POST['ascent_chatbot_product_query'];
            $message = is_string($posted) ? sanitize_text_field(wp_unslash($posted)) : '';
            $message = function_exists('mb_substr') ? mb_substr($message, 0, 300) : substr($message, 0, 300);
        }

        echo '<div class="wrap"><h1>' . esc_html__('Buscar productos', 'ascent-chatbot') . '</h1>';
        echo '<p>' . esc_html__('Prueba cómo ASCENT encuentra productos publicados de WooCommerce. Las reglas activas tienen prioridad. Esta prueba no guarda la pregunta.', 'ascent-chatbot') . '</p>';
        if (! (new ProductCatalog())->isAvailable()) {
            echo '<div class="notice notice-warning inline"><p>' . esc_html__('WooCommerce no está activo. Actívalo para buscar productos.', 'ascent-chatbot') . '</p></div>';
        }
        echo '<form method="post" action="' . esc_url(add_query_arg(['page' => 'ascent-chatbot-products'], admin_url('admin.php'))) . '">';
        wp_nonce_field('ascent_chatbot_test_products');
        echo '<p><label for="ascent_chatbot_product_query">' . esc_html__('Escribe una consulta', 'ascent-chatbot') . '</label></p>';
        echo '<input id="ascent_chatbot_product_query" name="ascent_chatbot_product_query" type="text" class="regular-text" maxlength="300" value="' . esc_attr($message) . '" required> ';
        echo '<button type="submit" class="button button-primary">' . esc_html__('Buscar', 'ascent-chatbot') . '</button></form>';
        echo '<p class="description">' . esc_html__('Ejemplos: «camiseta azul», «ropa», «ropa negra», «¿tienes gorras?», «muéstrame productos».', 'ascent-chatbot') . '</p>';
        if ($message !== '') {
            $result = (new ChatResponder())->respond($message, (new RulesStore())->get());
            echo '<h2>' . esc_html__('Resultado', 'ascent-chatbot') . '</h2>';
            echo '<p>' . esc_html($result['response']) . '</p>';
            ProductResults::render($result['products']);
        }
        echo '</div>';
    }
}
