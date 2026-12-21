<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Presentation\Admin;

final class ProductResults
{
    public static function render(array $products): void
    {
        if ($products === []) {
            return;
        }
        echo '<ul style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px;max-width:1050px;margin-top:12px">';
        foreach ($products as $product) {
            echo '<li style="display:flex;gap:12px;align-items:center;background:#fff;border:1px solid #dcdcde;padding:12px">';
            if ($product['image_url'] !== '') {
                echo '<img src="' . esc_url($product['image_url']) . '" alt="" width="72" height="72" style="object-fit:cover">';
            }
            echo '<div><a href="' . esc_url($product['url']) . '" target="_blank" rel="noopener noreferrer"><strong>' . esc_html($product['name']) . '</strong></a><br>';
            echo $product['price_html'] !== '' ? wp_kses_post($product['price_html']) : esc_html__('Precio no disponible', 'ascent-chatbot');
            if (! $product['in_stock']) {
                echo '<br>' . esc_html__('Agotado', 'ascent-chatbot');
            }
            echo '</div></li>';
        }
        echo '</ul>';
    }
}
