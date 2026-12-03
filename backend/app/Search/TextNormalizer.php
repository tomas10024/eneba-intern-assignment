<?php

namespace App\Search;

use RuntimeException;
use Transliterator;

/**
 * Stored titles and typed searches go through the same steps, so they can be compared.
 * "GTA V" and "gta 5" both become "gta 5", "Pokémon™" becomes "pokemon".
 */
class TextNormalizer
{
    /** A single "I" is left alone, because it is also an ordinary word. */
    private const array ROMAN_NUMBERS = [
        'ii' => '2', 'iii' => '3', 'iv' => '4', 'v' => '5', 'vi' => '6', 'vii' => '7', 'viii' => '8',
        'ix' => '9', 'x' => '10', 'xi' => '11', 'xii' => '12', 'xiii' => '13', 'xiv' => '14',
        'xv' => '15', 'xvi' => '16', 'xvii' => '17', 'xviii' => '18', 'xix' => '19', 'xx' => '20',
    ];

    public function normalize(string $text): string
    {
        // Symbols like ™ first, or they would turn into letters.
        $text = preg_replace('/[™®©℠]/u', '', mb_scrub($text));
        $text = $this->transliterator()->transliterate($text);

        // "Baldur's" is one word, "Spider-Man" is two.
        $text = preg_replace("/['`\x{2019}]/u", '', $text);
        $text = preg_replace('/[^a-z0-9]+/', ' ', $text);

        $words = array_map(
            fn (string $word): string => self::ROMAN_NUMBERS[$word] ?? $word,
            explode(' ', trim($text)),
        );

        return implode(' ', $words);
    }

    private function transliterator(): Transliterator
    {
        static $transliterator = null;

        return $transliterator ??= Transliterator::create('Any-Latin; Latin-ASCII; Lower()')
            ?? throw new RuntimeException('The intl extension could not create the transliterator.');
    }
}
