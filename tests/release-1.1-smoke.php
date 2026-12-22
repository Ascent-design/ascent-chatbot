<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/../');
require __DIR__ . '/../autoload.php';

use Ascent\Chatbot\Domain\Chatbot\ProductSearchQuery;
use Ascent\Chatbot\Domain\Chatbot\ResponseEngine;
use Ascent\Chatbot\Infrastructure\Persistence\AppearanceStore;
use Ascent\Chatbot\Infrastructure\WordPress\RequestLimiter;

function expectSame(mixed $actual, mixed $expected, string $case): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($case . ': ' . var_export($actual, true));
    }
}

$options = [];
$transients = [];
function get_option(string $name, mixed $default = false): mixed { global $options; return $options[$name] ?? $default; }
function wp_salt(string $scheme): string { return 'test-salt'; }
function get_transient(string $key): mixed { global $transients; return $transients[$key] ?? false; }
function set_transient(string $key, mixed $value, int $seconds): bool { global $transients; $transients[$key] = $value; return true; }

$parser = new ProductSearchQuery();
expectSame($parser->parse('Hola, busco gorras'), ['terms' => ['gorra'], 'catalog_request' => true], 'Greeting does not pollute search');
expectSame($parser->parse('¿Cuánto cuesta la camisa?'), ['terms' => ['camisa'], 'catalog_request' => true], 'Price question keeps product term');

$engine = new ResponseEngine();
$rules = ['fallback_response' => 'No sé', 'rules' => [[
    'id' => 'hello', 'enabled' => true, 'priority' => 100, 'keywords' => ['hola'], 'response' => 'Hola',
]]];
expectSame($engine->resolve('hola', $rules)['matched_rule'], 'hello', 'Exact greeting may still match an existing rule');
expectSame($engine->resolve('hola, busco gorras', $rules)['matched_rule'], null, 'Greeting rule does not block product query');

$appearance = (new AppearanceStore())->get();
expectSame($appearance['icon_size'], 28, 'Default icon size');
expectSame($appearance['launcher_animation'], 'sway', 'Default sway');
expectSame($appearance['banner_text'], '', 'Banner remains optional');

$limiter = new RequestLimiter();
$first = '11111111-1111-4111-8111-111111111111';
$second = '22222222-2222-4222-8222-222222222222';
for ($i = 0; $i < 30; $i++) {
    expectSame($limiter->allow('192.0.2.1', $first), true, 'First visitor request ' . $i);
}
expectSame($limiter->allow('192.0.2.1', $first), false, 'First visitor limited');
expectSame($limiter->allow('192.0.2.1', $second), true, 'Second visitor on same proxy still allowed');
expectSame($limiter->allow('not-an-ip', $second), false, 'Invalid server address rejected');

echo "Release 1.1 smoke checks passed\n";
