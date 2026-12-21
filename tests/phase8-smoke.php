<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/../');
require __DIR__ . '/../autoload.php';

use Ascent\Chatbot\Application\WhatsAppLink;
use Ascent\Chatbot\Infrastructure\Persistence\WhatsAppStore;

$options = [];
function get_option(string $name, mixed $default = false): mixed
{
    global $options;
    return $options[$name] ?? $default;
}
function add_option(string $name, mixed $value): bool
{
    global $options;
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

$links = new WhatsAppLink();
expectSame($links->build('+51 999 247 629', 'Hola, ¿tienen ropa?'), 'https://wa.me/51999247629?text=Hola%2C%20%C2%BFtienen%20ropa%3F', 'International link and encoded message');
expectSame($links->build('51999247629', ''), 'https://wa.me/51999247629', 'Empty message');
foreach (['', '123', '00123456789', '+51<script>', '1234567890123456'] as $invalid) {
    expectSame($links->build($invalid, 'Hola'), '', 'Invalid number rejected');
}

$store = new WhatsAppStore();
$store->ensureDefaults();
expectSame($store->get()['enabled'], false, 'Disabled by default');
$store->save(['enabled' => true, 'number' => '51999247629', 'message' => 'Hola']);
$store->ensureDefaults();
expectSame($store->get(), ['enabled' => true, 'number' => '51999247629', 'message' => 'Hola'], 'Reactivation preserves configuration');

echo "Phase 8 smoke checks passed\n";
