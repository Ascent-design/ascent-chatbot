<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/../');
require __DIR__ . '/../autoload.php';

use Ascent\Chatbot\Domain\Chatbot\ResponseEngine;
use Ascent\Chatbot\Infrastructure\Persistence\RulesStore;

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

$store = new RulesStore();
$store->ensureDefaults();
$store->saveFallback('Contacta con nosotros.');
$store->upsert(['id' => 'greeting', 'name' => 'Saludo', 'keywords' => ['hola', 'buenos días'], 'response' => '¡Hola!', 'priority' => 0, 'enabled' => true]);
$store->upsert(['id' => 'shipping', 'name' => 'Envíos', 'keywords' => ['envío gratis'], 'response' => 'El envío es gratis.', 'priority' => 10, 'enabled' => true]);
$store->upsert(['id' => 'disabled', 'name' => 'Oculta', 'keywords' => ['precio'], 'response' => 'Oculta', 'priority' => 100, 'enabled' => false]);

$engine = new ResponseEngine();
$config = $store->get();
expectSame($engine->resolve('¿Hacen ENVIO gratis?', $config)['matched_rule'], 'shipping', 'Accents and case');
expectSame($engine->resolve('buenos días', $config)['response'], '¡Hola!', 'Phrase');
expectSame($engine->resolve('holanda', $config)['matched_rule'], null, 'Word boundary');
expectSame($engine->resolve('precio', $config)['response'], 'Contacta con nosotros.', 'Disabled rule and fallback');
$store->upsert(['id' => 'greeting', 'name' => 'Saludo editado', 'keywords' => ['hola'], 'response' => 'Saludos.', 'priority' => 20, 'enabled' => true]);
expectSame(count($store->get()['rules']), 3, 'Upsert without duplicate');
expectSame($engine->resolve('hola y envío gratis', $store->get())['matched_rule'], 'shipping', 'Generic greeting does not hide request');
$store->ensureDefaults();
expectSame($engine->resolve('hola', $store->get())['response'], 'Saludos.', 'Reactivation preserves rules');
$store->delete('greeting');
expectSame(count($store->get()['rules']), 2, 'Delete one rule');
expectSame($store->get()['fallback_response'], 'Contacta con nosotros.', 'Fallback persists');

echo "Phase 4 smoke checks passed\n";
