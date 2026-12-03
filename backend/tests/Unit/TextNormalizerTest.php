<?php

namespace Tests\Unit;

use App\Search\TextNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TextNormalizerTest extends TestCase
{
    public static function texts(): array
    {
        return [
            'capital letters' => ['ELDEN Ring', 'elden ring'],
            'accents' => ['Pokémon', 'pokemon'],
            'Lithuanian letters' => ['Žaidimų ąžuolas', 'zaidimu azuolas'],
            'Roman number' => ['GTA V', 'gta 5'],
            'the same number typed' => ['gta 5', 'gta 5'],
            'longer Roman number' => ['Civilization VI', 'civilization 6'],
            'Roman letters inside a word stay' => ['Vivid mix', 'vivid mix'],
            'a single I is a word' => ['Can I Play', 'can i play'],
            'straight apostrophe' => ["Baldur's Gate 3", 'baldurs gate 3'],
            'curly apostrophe' => ['Baldur’s Gate 3', 'baldurs gate 3'],
            'hyphen and colon' => ["Marvel's Spider-Man: Remastered", 'marvels spider man remastered'],
            'trademark signs' => ['The Sims™ 4®', 'the sims 4'],
            'extra spaces' => ["  rust \n\t steam ", 'rust steam'],
            'other alphabet' => ['Ведьмак', 'vedmak'],
            'only symbols' => ['!!! %_', ''],
            'empty' => ['', ''],
        ];
    }

    #[DataProvider('texts')]
    public function test_it_normalizes(string $text, string $expected): void
    {
        $this->assertSame($expected, (new TextNormalizer)->normalize($text));
    }

    public function test_normalizing_twice_changes_nothing(): void
    {
        $normalizer = new TextNormalizer;

        foreach (self::texts() as [$text]) {
            $once = $normalizer->normalize($text);
            $this->assertSame($once, $normalizer->normalize($once));
        }
    }

    public function test_broken_text_does_not_crash(): void
    {
        $this->assertMatchesRegularExpression('/^[a-z0-9 ]+$/', (new TextNormalizer)->normalize("a\xC3\x28b"));
    }
}
