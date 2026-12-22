<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Infrastructure\WooCommerce;

use Ascent\Chatbot\Domain\Chatbot\ProductSearchQuery;

final class ProductCatalog
{
    private bool $partialMatch = false;

    public function isPartialMatch(): bool
    {
        return $this->partialMatch;
    }

    public function isAvailable(): bool
    {
        return class_exists('WooCommerce', false)
            && class_exists('WC_Data_Store')
            && function_exists('wc_get_products');
    }

    /** @return list<array{id: int, name: string, price_html: string, price_text: string, url: string, image_url: string, in_stock: bool}> */
    public function search(string $message, int $limit = 5, int $categoryId = 0): array
    {
        $this->partialMatch = false;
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
            $args = [
                'status' => 'publish', 'visibility' => 'search', 'limit' => $limit,
                'orderby' => 'date', 'order' => 'DESC',
            ];
            if ($categoryId > 0) {
                $args['product_category_id'] = [$categoryId];
            }
            return $this->formatProducts(wc_get_products($args));
        }

        $dataStore = \WC_Data_Store::load('product');
        $ids = [];
        $categoryIdsByTerm = $this->matchingCategoryIds($terms);
        foreach ($terms as $term) {
            if (isset($categoryIdsByTerm[$term])) {
                foreach (wc_get_products([
                    'product_category_id' => $categoryIdsByTerm[$term],
                    'status' => 'publish', 'visibility' => 'search', 'limit' => 40,
                    'return' => 'ids',
                ]) as $id) {
                    $ids[(int) $id] = (int) $id;
                }
                continue;
            }
            foreach ($dataStore->search_products($term, '', false, false, 40) as $id) {
                $ids[(int) $id] = (int) $id;
            }
        }
        if ($ids === []) {
            return [];
        }
        $args = [
            'include' => array_values($ids), 'status' => 'publish', 'visibility' => 'search',
            'limit' => min(200, count($ids)),
        ];
        if ($categoryId > 0) {
            $args['product_category_id'] = [$categoryId];
        }
        $candidates = wc_get_products($args);
        $ranked = [];
        $related = [];
        foreach ($candidates as $product) {
            if (! $product instanceof \WC_Product) {
                continue;
            }
            $name = ProductSearchQuery::normalize($product->get_name());
            $details = ProductSearchQuery::normalize($product->get_description() . ' ' . $product->get_short_description() . ' ' . $product->get_sku());
            $assignedCategories = get_the_terms($product->get_id(), 'product_cat');
            $assignedCategoryIds = is_array($assignedCategories) ? array_map(static fn ($term): int => (int) $term->term_id, $assignedCategories) : [];
            $score = 0;
            $matched = 0;
            $strongMatch = false;
            foreach ($terms as $term) {
                if (isset($categoryIdsByTerm[$term])) {
                    if (array_intersect($assignedCategoryIds, $categoryIdsByTerm[$term]) === []) {
                        continue;
                    }
                    $score += 4;
                    $strongMatch = true;
                } elseif (str_contains($name, $term)) {
                    $score += 3;
                    $strongMatch = true;
                } elseif (str_contains($details, $term)) {
                    $score++;
                } else {
                    continue;
                }
                $matched++;
            }
            if ($matched === count($terms)) {
                $ranked[] = ['product' => $product, 'score' => $score];
            } elseif ($matched > 0 && $strongMatch) {
                $related[] = ['product' => $product, 'score' => $score, 'matched' => $matched];
            }
        }
        if ($ranked === [] && $related !== []) {
            $ranked = $related;
            $this->partialMatch = true;
        }
        usort($ranked, static fn (array $a, array $b): int => (($b['matched'] ?? count($terms)) <=> ($a['matched'] ?? count($terms)))
            ?: (($b['score'] <=> $a['score']) ?: ($a['product']->get_id() <=> $b['product']->get_id())));
        return $this->formatProducts(array_map(static fn (array $row): \WC_Product => $row['product'], array_slice($ranked, 0, $limit)));
    }

    /** @param list<string> $terms
     *  @return array<string, list<int>>
     */
    private function matchingCategoryIds(array $terms): array
    {
        $categories = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => true]);
        if (is_wp_error($categories) || ! is_array($categories)) {
            return [];
        }
        $matches = [];
        foreach ($terms as $term) {
            $ids = [];
            foreach ($categories as $category) {
                if (! str_contains(ProductSearchQuery::normalize($category->name), $term)) {
                    continue;
                }
                $ids[] = (int) $category->term_id;
                $children = get_term_children((int) $category->term_id, 'product_cat');
                if (is_array($children)) {
                    $ids = array_merge($ids, array_map('intval', $children));
                }
            }
            if ($ids !== []) {
                $matches[$term] = array_values(array_unique($ids));
            }
        }
        return $matches;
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
                'price_text' => html_entity_decode(wp_strip_all_tags($product->get_price_html()), ENT_QUOTES | ENT_HTML5, get_bloginfo('charset') ?: 'UTF-8'),
                'url' => $product->get_permalink(),
                'image_url' => $imageId ? (string) wp_get_attachment_image_url($imageId, 'woocommerce_thumbnail') : '',
                'in_stock' => $product->is_in_stock(),
            ];
        }
        return $formatted;
    }

    public function detectCategoryId(string $message): int
    {
        if (! $this->isAvailable()) {
            return 0;
        }
        $terms = (new ProductSearchQuery())->parse($message)['terms'];
        $matches = $this->matchingCategoryIds($terms);
        foreach ($terms as $term) {
            if (isset($matches[$term][0])) {
                return $matches[$term][0];
            }
        }
        return 0;
    }
}
