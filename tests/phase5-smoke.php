<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/../');
require __DIR__ . '/../autoload.php';

use Ascent\Chatbot\Domain\Chatbot\MenuNavigator;
use Ascent\Chatbot\Infrastructure\Persistence\MenuStore;

$options = [];
function get_option(string $name, mixed $default = false): mixed
{
    global $options;
    return $options[$name] ?? $default;
}
function add_option(string $name, mixed $value): bool
{
    global $options;
    if (array_key_exists($name, $options)) {
        return false;
    }
    $options[$name] = $value;
    return true;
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

$store = new MenuStore();
$store->ensureDefaults();
$store->upsertMenu(['id' => 'home', 'title' => 'Inicio', 'prompt' => '¿Qué buscas?']);
$store->upsertMenu(['id' => 'categories', 'title' => 'Categorías', 'prompt' => 'Elige una categoría']);
expectSame($store->get()['root_menu_id'], 'home', 'First menu becomes root');
$store->upsertOption('home', ['id' => 'buy', 'label' => 'Comprar', 'response' => 'Estas son las categorías.', 'next_menu_id' => 'categories']);
$store->upsertOption('categories', ['id' => 'clothes', 'label' => 'Ropa', 'response' => 'Tenemos ropa.', 'next_menu_id' => '']);
$navigator = new MenuNavigator();
expectSame($navigator->initial($store->get())['title'], 'Inicio', 'Initial menu');
$choice = $navigator->choose($store->get(), 'home', 'buy');
expectSame($choice['response'], 'Estas son las categorías.', 'Button response');
expectSame($choice['next_menu']['title'], 'Categorías', 'Submenu navigation');
expectSame($navigator->choose($store->get(), 'categories', 'clothes')['next_menu'], null, 'Terminal button');
expectSame($navigator->choose($store->get(), 'home', 'missing'), null, 'Invalid button');
$store->upsertMenu(['id' => 'home', 'title' => 'Inicio editado', 'prompt' => '¿En qué ayudamos?']);
expectSame(count($store->get()['menus']), 2, 'Menu update without duplicate');
expectSame(count($store->findMenu('home')['options']), 1, 'Menu edit preserves buttons');
$store->ensureDefaults();
expectSame($navigator->initial($store->get())['title'], 'Inicio editado', 'Reactivation preserves menus');
$store->setRoot('categories');
expectSame($navigator->initial($store->get())['title'], 'Categorías', 'Root selection');
$store->deleteOption('home', 'buy');
expectSame($store->findMenu('home')['options'], [], 'Delete button');
$store->deleteMenu('categories');
expectSame($store->get()['root_menu_id'], 'home', 'Deleting root selects remaining menu');

echo "Phase 5 smoke checks passed\n";
