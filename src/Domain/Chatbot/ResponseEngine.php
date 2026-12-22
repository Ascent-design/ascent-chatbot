<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Domain\Chatbot;

final class ResponseEngine
{
    /** @return array{response: string, matched_rule: ?string} */
    public function resolve(string $message, array $configuration): array
    {
        $normalizedMessage = $this->normalize($message);
        $rules = is_array($configuration['rules'] ?? null) ? $configuration['rules'] : [];
        $ordered = [];
        foreach ($rules as $index => $rule) {
            if (is_array($rule) && ! empty($rule['enabled'])) {
                $ordered[] = ['rule' => $rule, 'index' => $index];
            }
        }
        usort($ordered, static function (array $left, array $right): int {
            $priority = ((int) ($right['rule']['priority'] ?? 0)) <=> ((int) ($left['rule']['priority'] ?? 0));
            return $priority !== 0 ? $priority : $left['index'] <=> $right['index'];
        });

        if ($normalizedMessage !== '') {
            foreach ($ordered as $entry) {
                $rule = $entry['rule'];
                $keywords = is_array($rule['keywords'] ?? null) ? $rule['keywords'] : [];
                foreach ($keywords as $keyword) {
                    if (! is_string($keyword)) {
                        continue;
                    }
                    $normalizedKeyword = $this->normalize($keyword);
                    $greetings = ['hola', 'holi', 'hey', 'buenos dias', 'buenas tardes', 'buenas noches'];
                    if (in_array($normalizedKeyword, $greetings, true) && $normalizedMessage !== $normalizedKeyword) {
                        continue;
                    }
                    if ($normalizedKeyword !== '' && str_contains(' ' . $normalizedMessage . ' ', ' ' . $normalizedKeyword . ' ')) {
                        return [
                            'response' => (string) ($rule['response'] ?? ''),
                            'matched_rule' => (string) ($rule['id'] ?? ''),
                        ];
                    }
                }
            }
        }

        return [
            'response' => (string) ($configuration['fallback_response'] ?? ''),
            'matched_rule' => null,
        ];
    }

    private function normalize(string $text): string
    {
        $text = strtr($text, [
            'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'n',
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        ]);
        $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);
        return trim((string) $text);
    }
}
