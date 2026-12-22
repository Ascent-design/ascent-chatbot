<?php

declare(strict_types=1);

namespace Ascent\Chatbot\Domain\Chatbot;

final class ProductSearchQuery
{
    /** @return array{terms: list<string>, catalog_request: bool} */
    public function parse(string $message): array
    {
        $message = function_exists('mb_substr') ? mb_substr($message, 0, 300) : substr($message, 0, 300);
        $normalized = self::normalize($message);
        $words = preg_split('/\s+/u', $normalized) ?: [];
        $intentWords = ['producto', 'productos', 'articulo', 'articulos', 'catalogo', 'categoria', 'categorias', 'busco', 'buscar', 'comprar', 'precio', 'precios', 'venden', 'vendes', 'muestrame', 'mostrar', 'tienes', 'cuesta', 'cuestan', 'cuanto', 'cuantos', 'vale', 'valen', 'sale', 'salen'];
        $stopWords = array_merge($intentWords, [
            'a', 'al', 'de', 'del', 'el', 'en', 'la', 'las', 'lo', 'los', 'un', 'una', 'unos', 'unas',
            'y', 'o', 'con', 'para', 'por', 'favor', 'me', 'mi', 'que', 'hay', 'quiero', 'necesito',
            'ver', 'tienen', 'tengo', 'alguna', 'alguno', 'disponible', 'disponibles', 'stock', 'prueba',
            'hola', 'holi', 'hey', 'buenos', 'buenas', 'dias', 'tardes', 'noches', 'quisiera', 'saber',
            'podrias', 'puedes', 'ayudarme', 'dime', 'cual', 'cuales', 'esto', 'esta', 'este', 'esos',
        ]);
        $terms = [];
        $catalogRequest = false;
        foreach ($words as $word) {
            if (in_array($word, $intentWords, true)) {
                $catalogRequest = true;
            }
            if (in_array($word, $stopWords, true) || self::length($word) < 3) {
                continue;
            }
            if (self::length($word) > 5 && str_ends_with($word, 'es')) {
                $word = substr($word, 0, -2);
            } elseif (self::length($word) > 4 && str_ends_with($word, 's')) {
                $word = substr($word, 0, -1);
            }
            if (! in_array($word, $terms, true)) {
                $terms[] = $word;
            }
            if (count($terms) === 5) {
                break;
            }
        }
        return ['terms' => $terms, 'catalog_request' => $catalogRequest];
    }

    public static function normalize(string $text): string
    {
        $text = strtr($text, [
            'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'n',
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        ]);
        $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text));
    }

    private static function length(string $text): int
    {
        return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    }
}
