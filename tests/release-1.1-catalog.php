<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/../');
require __DIR__ . '/../autoload.php';

use Ascent\Chatbot\Infrastructure\WooCommerce\ProductCatalog;

class WooCommerce {}
class WC_Product
{
    public function __construct(private int $id, private string $name) {}
    public function get_id(): int { return $this->id; }
    public function get_name(): string { return $this->name; }
    public function get_description(): string { return ''; }
    public function get_short_description(): string { return ''; }
    public function get_sku(): string { return ''; }
    public function get_image_id(): int { return 0; }
    public function get_price_html(): string { return '$10'; }
    public function get_permalink(): string { return 'https://example.test/product/' . $this->id; }
    public function is_in_stock(): bool { return true; }
}
class WC_Data_Store
{
    public static function load(string $type): self { return new self(); }
    public function search_products(string $term, string $unused, bool $a, bool $b, int $limit): array
    {
        global $catalogProducts;
        return array_keys(array_filter($catalogProducts, static fn (WC_Product $product): bool => str_contains(strtolower($product->get_name()), $term)));
    }
}
$catalogProducts = [1 => new WC_Product(1, 'Camisa azul'), 2 => new WC_Product(2, 'Camisa roja'), 3 => new WC_Product(3, 'Gorra negra')];
function wc_get_products(array $args): array
{
    global $catalogProducts;
    $products = isset($args['include']) ? array_intersect_key($catalogProducts, array_flip($args['include'])) : $catalogProducts;
    return ($args['return'] ?? '') === 'ids' ? array_keys($products) : array_values($products);
}
function get_terms(array $args): array { return []; }
function get_the_terms(int $id, string $taxonomy): array { return []; }
function is_wp_error(mixed $value): bool { return false; }
function wp_strip_all_tags(string $text): string { return strip_tags($text); }
function get_bloginfo(string $key): string { return 'UTF-8'; }

$catalog = new ProductCatalog();
$exact = $catalog->search('busco camisa azul');
if (array_column($exact, 'id') !== [1] || $catalog->isPartialMatch()) {
    throw new RuntimeException('Exact search failed');
}
$related = $catalog->search('busco camisa verde');
if (array_column($related, 'id') !== [1, 2] || ! $catalog->isPartialMatch()) {
    throw new RuntimeException('Related search failed');
}
$greeting = $catalog->search('Hola, busco gorras');
if (array_column($greeting, 'id') !== [3]) {
    throw new RuntimeException('Natural product search failed');
}

echo "Release 1.1 catalog checks passed\n";
