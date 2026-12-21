<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/../');
require __DIR__ . '/../autoload.php';

use Ascent\Chatbot\Application\ConversationService;
use Ascent\Chatbot\Infrastructure\Persistence\MenuStore;

$options = [
    'ascent_chatbot_rules' => [
        'fallback_response' => 'No entendí.',
        'rules' => [[
            'id' => 'hello', 'name' => 'Saludo', 'keywords' => ['hola'],
            'response' => '¡Hola!', 'priority' => 10, 'enabled' => true,
        ]],
    ],
];
function get_option(string $name, mixed $default = false): mixed
{
    global $options;
    return $options[$name] ?? $default;
}
function update_option(string $name, mixed $value): bool
{
    global $options;
    $options[$name] = $value;
    return true;
}
function expectSame(mixed $actual, mixed $expected, string $case): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($case . ': ' . var_export($actual, true));
    }
}

$menuStore = new MenuStore();
$menuStore->upsertMenu(['id' => 'home', 'title' => 'Inicio', 'prompt' => 'Elige una opción']);
$menuStore->upsertOption('home', [
    'id' => 'clothes', 'label' => 'Ver ropa', 'response' => '',
    'product_query' => 'ropa', 'next_menu_id' => '',
]);
$service = new ConversationService();
$initial = $service->initialMenu();
expectSame($initial['options'], [['id' => 'clothes', 'label' => 'Ver ropa']], 'Public menu only exposes button labels');
expectSame($service->message('hola', 5)['response'], '¡Hola!', 'Rule response');
expectSame($service->message('buenos días')['source'], 'greeting', 'Natural greeting without a matching rule');
expectSame($service->choose('home', 'clothes')['source'], 'menu', 'Menu choice');
expectSame($service->choose('home', 'clothes')['products'], [], 'Missing WooCommerce does not fail');
expectSame($service->choose('home', 'clothes')['category_id'], 0, 'Missing WooCommerce clears category');
expectSame($service->choose('home', 'missing'), null, 'Invalid option rejected');

echo "Phase 7 smoke checks passed\n";
