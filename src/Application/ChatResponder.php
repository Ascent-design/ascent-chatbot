<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Application;

use Ascent\Chatbot\Domain\Chatbot\ProductSearchQuery;
use Ascent\Chatbot\Domain\Chatbot\ResponseEngine;
use Ascent\Chatbot\Infrastructure\WooCommerce\ProductCatalog;

final class ChatResponder
{
    /** @return array{response: string, matched_rule: ?string, products: array, source: string} */
    public function respond(string $message, array $configuration): array
    {
        $ruleResult = (new ResponseEngine())->resolve($message, $configuration);
        if ($ruleResult['matched_rule'] !== null) {
            return $ruleResult + ['products' => [], 'source' => 'rule'];
        }

        $query = (new ProductSearchQuery())->parse($message);
        $catalog = new ProductCatalog();
        if (! $catalog->isAvailable()) {
            if ($query['catalog_request']) {
                return [
                    'response' => 'La búsqueda de productos estará disponible cuando actives WooCommerce.',
                    'matched_rule' => null, 'products' => [], 'source' => 'woocommerce_unavailable',
                ];
            }
            return $ruleResult + ['products' => [], 'source' => 'fallback'];
        }
        $products = $catalog->search($message);
        if ($products !== []) {
            return [
                'response' => 'Encontré estos productos:',
                'matched_rule' => null, 'products' => $products, 'source' => 'products',
            ];
        }
        if ($query['catalog_request']) {
            return [
                'response' => 'No encontré productos para esa búsqueda.',
                'matched_rule' => null, 'products' => [], 'source' => 'products_empty',
            ];
        }
        return $ruleResult + ['products' => [], 'source' => 'fallback'];
    }
}
