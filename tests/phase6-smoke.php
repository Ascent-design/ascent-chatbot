<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/../');
require __DIR__ . '/../autoload.php';

use Ascent\Chatbot\Application\ChatResponder;
use Ascent\Chatbot\Domain\Chatbot\ProductSearchQuery;

function expectSame(mixed $actual, mixed $expected, string $case): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($case . ': ' . var_export($actual, true));
    }
}

$parser = new ProductSearchQuery();
expectSame($parser->parse('¿Tienes camisetas azules?')['terms'], ['camiseta', 'azul'], 'Plural product query');
expectSame($parser->parse('Muéstrame productos'), ['terms' => [], 'catalog_request' => true], 'Catalog listing request');
expectSame($parser->parse('categoría ropa negra'), ['terms' => ['ropa', 'negra'], 'catalog_request' => true], 'Category request');
expectSame($parser->parse('Hola')['catalog_request'], false, 'Greeting is not a catalog request');

$responder = new ChatResponder();
$configuration = [
    'fallback_response' => 'Sin respuesta.',
    'rules' => [[
        'id' => 'hello', 'name' => 'Saludo', 'keywords' => ['hola'],
        'response' => '¡Hola!', 'priority' => 10, 'enabled' => true,
    ]],
];
expectSame($responder->respond('Hola', $configuration)['source'], 'rule', 'Rule takes priority');
expectSame($responder->respond('productos', $configuration)['source'], 'woocommerce_unavailable', 'Missing WooCommerce is handled');
expectSame($responder->respond('horario', $configuration)['source'], 'fallback', 'Ordinary fallback');

echo "Phase 6 smoke checks passed\n";
