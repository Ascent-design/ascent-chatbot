<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Infrastructure\WooCommerce;

use Ascent\Chatbot\Domain\Chatbot\ProductSearchQuery;

final class ProductCatalog
{
    public function isAvailable(): bool
    {
        return class_exists('WooCommerce', false)
            && class_exists('WC_Data_Store')
            && function_exists('wc_get_products');
    }

    /** @return list<array{id: int, name: string, price_html: string, url: string, image_url: string, in_stock: bool}> */
    public function search(string $message, int $limit = 5): array
    {
        if (! $this->isAvailable()) {
            return [];
        }
        $limit = max(1, min(5, $limit));
        $query = (new ProductSearchQuery())->parse($message);
        $terms = $query['terms'];
        if ($terms === [] && ! $query['catalog_request']) {
            return [];
        }
        if ($terms === []) {
            return $this->formatProducts(wc_get_products([
                'status' => 'publish', 'visibility' => 'search', 'limit' => $limit,
                'orderby' => 'date', 'order' => 'DESC',
            ]));
        }

        $dataStore = \WC_Data_Store::load('product');
        $ids = [];
        foreach ($terms as $term) {
            foreach ($dataStore->search_products($term, '', false, false, 40) as $id) {
                $ids[(int) $id] = (int) $id;
            }
        }
        if ($ids === []) {
            return [];
        }
        $candidates = wc_get_products([
            'include' => array_values($ids), 'status' => 'publish', 'visibility' => 'search',
            'limit' => min(200, count($ids)),
        ]);
        $ranked = [];
        foreach ($candidates as $product) {
            if (! $product instanceof \WC_Product) {
                continue;
            }
            $name = ProductSearchQuery::normalize($product->get_name());
            $details = ProductSearchQuery::normalize($product->get_description() . ' ' . $product->get_short_description() . ' ' . $product->get_sku());
            $score = 0;
            foreach ($terms as $term) {
                if (str_contains($name, $term)) {
                    $score += 3;
                } elseif (str_contains($details, $term)) {
                    $score++;
                } else {
                    continue 2;
                }
            }
            $ranked[] = ['product' => $product, 'score' => $score];
        }
        usort($ranked, static fn (array $a, array $b): int => ($b['score'] <=> $a['score']) ?: ($a['product']->get_id() <=> $b['product']->get_id()));
        return $this->formatProducts(array_map(static fn (array $row): \WC_Product => $row['product'], array_slice($ranked, 0, $limit)));
    }

    private function formatProducts(array $products): array
    {
        $formatted = [];
        foreach ($products as $product) {
            if (! $product instanceof \WC_Product) {
                continue;
            }
            $imageId = $product->get_image_id();
            $formatted[] = [
                'id' => $product->get_id(),
                'name' => $product->get_name(),
                'price_html' => $product->get_price_html(),
                'url' => $product->get_permalink(),
                'image_url' => $imageId ? (string) wp_get_attachment_image_url($imageId, 'woocommerce_thumbnail') : '',
                'in_stock' => $product->is_in_stock(),
            ];
        }
        return $formatted;
    }
}
