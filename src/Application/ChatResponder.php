<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Application;

use Ascent\Chatbot\Domain\Chatbot\ProductSearchQuery;
use Ascent\Chatbot\Domain\Chatbot\ResponseEngine;
use Ascent\Chatbot\Infrastructure\WooCommerce\ProductCatalog;

final class ChatResponder
{
    /** @return array{response: string, matched_rule: ?string, products: array, source: string, category_id: int} */
    public function respond(string $message, array $configuration, int $categoryId = 0): array
    {
        $ruleResult = (new ResponseEngine())->resolve($message, $configuration);
        if ($ruleResult['matched_rule'] !== null) {
            return $ruleResult + ['products' => [], 'source' => 'rule', 'category_id' => $categoryId];
        }

        $query = (new ProductSearchQuery())->parse($message);
        $catalog = new ProductCatalog();
        if (! $catalog->isAvailable()) {
            if ($query['catalog_request']) {
                return [
                    'response' => 'La búsqueda de productos estará disponible cuando actives WooCommerce.',
                    'matched_rule' => null, 'products' => [], 'source' => 'woocommerce_unavailable', 'category_id' => 0,
                ];
            }
            return $ruleResult + ['products' => [], 'source' => 'fallback', 'category_id' => 0];
        }
        $explicitCategoryId = $catalog->detectCategoryId($message);
        $effectiveCategoryId = $explicitCategoryId > 0 ? $explicitCategoryId : max(0, $categoryId);
        $products = $catalog->search($message, 5, $effectiveCategoryId);
        if ($products === [] && $effectiveCategoryId > 0 && $explicitCategoryId === 0) {
            $products = $catalog->search($message);
            if ($products !== []) {
                $effectiveCategoryId = 0;
            }
        }
        if ($products !== []) {
            return [
                'response' => 'Encontré estos productos:',
                'matched_rule' => null, 'products' => $products, 'source' => 'products', 'category_id' => $effectiveCategoryId,
            ];
        }
        if ($query['catalog_request']) {
            return [
                'response' => 'No encontré productos para esa búsqueda.',
                'matched_rule' => null, 'products' => [], 'source' => 'products_empty', 'category_id' => $effectiveCategoryId,
            ];
        }
        return $ruleResult + ['products' => [], 'source' => 'fallback', 'category_id' => $effectiveCategoryId];
    }
}
