<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Infrastructure\Persistence;

final class RulesStore
{
    public const OPTION_NAME = 'ascent_chatbot_rules';

    public function get(): array
    {
        $saved = get_option(self::OPTION_NAME, []);
        $configuration = array_merge(self::defaults(), is_array($saved) ? $saved : []);
        $configuration['rules'] = is_array($configuration['rules']) ? $configuration['rules'] : [];
        return $configuration;
    }

    public function ensureDefaults(): void
    {
        if (get_option(self::OPTION_NAME, null) === null) {
            add_option(self::OPTION_NAME, self::defaults(), '', false);
        }
    }

    public function saveFallback(string $response): void
    {
        update_option(self::OPTION_NAME, array_merge($this->get(), ['fallback_response' => $response]), false);
    }

    public function upsert(array $rule): void
    {
        $configuration = $this->get();
        $found = false;
        foreach ($configuration['rules'] as $index => $existing) {
            if (is_array($existing) && ($existing['id'] ?? null) === $rule['id']) {
                $configuration['rules'][$index] = $rule;
                $found = true;
                break;
            }
        }
        if (! $found) {
            $configuration['rules'][] = $rule;
        }
        update_option(self::OPTION_NAME, $configuration, false);
    }

    public function delete(string $id): void
    {
        $configuration = $this->get();
        $configuration['rules'] = array_values(array_filter(
            $configuration['rules'],
            static fn ($rule): bool => ! is_array($rule) || ($rule['id'] ?? null) !== $id
        ));
        update_option(self::OPTION_NAME, $configuration, false);
    }

    private static function defaults(): array
    {
        return [
            'fallback_response' => 'No estoy seguro de haberte entendido. ¿Puedes contármelo de otra forma?',
            'rules' => [],
        ];
    }
}
