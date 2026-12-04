<?php

namespace App\Catalogue;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * What the visitor chose on the store page, read from an address like
 * `?q=elden&platform=steam&platform=gog&genre=rpg&price_from=5&sort=price_asc&page=2` (decisions 120 and 125).
 */
final readonly class StoreQuery
{
    /** Filter groups with checkboxes. Options of one group are joined with "or", groups with "and". */
    public const array GROUPS = ['platform', 'region', 'genre', 'type'];

    /** "relevance" is the best search match first. Without a search text it is "popular". */
    public const array SORTS = ['relevance', 'popular', 'discount', 'price_asc', 'price_desc', 'newest', 'oldest', 'name_asc', 'name_desc'];

    public const array TYPES = ['game', 'dlc', 'gift_card'];

    /** @param array<string, list<string>> $chosen options by group */
    public function __construct(
        public array $chosen = [],
        public ?int $priceFromCents = null,
        public ?int $priceToCents = null,
        public string $sort = 'popular',
        public int $page = 1,
        public string $text = '',
    ) {}

    public static function fromRequest(Request $request): self
    {
        // PHP keeps only the last of repeated names, so the address is read here.
        $values = [];
        foreach (explode('&', (string) $request->server('QUERY_STRING')) as $pair) {
            if ($pair === '') {
                continue;
            }
            [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $values[urldecode($name)][] = urldecode($value);
        }

        $single = fn (string $name) => $values[$name][0] ?? null;
        $data = [
            ...array_combine(self::GROUPS, array_map(fn ($group) => array_values(array_unique($values[$group] ?? [])), self::GROUPS)),
            'price_from' => $single('price_from'),
            'price_to' => $single('price_to'),
            'sort' => $single('sort'),
            'page' => $single('page'),
            'q' => $single('q'),
        ];

        $valid = Validator::make($data, [
            'platform' => ['array', 'max:20'], 'platform.*' => ['string', 'max:50'],
            'region' => ['array', 'max:20'], 'region.*' => ['string', 'max:50'],
            'genre' => ['array', 'max:20'], 'genre.*' => ['string', 'max:50'],
            'type' => ['array'], 'type.*' => ['in:'.implode(',', self::TYPES)],
            'price_from' => ['nullable', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'],
            'price_to' => ['nullable', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'],
            'sort' => ['nullable', 'in:'.implode(',', self::SORTS)],
            'page' => ['nullable', 'integer', 'between:1,10000'],
            'q' => ['nullable', 'string', 'max:100'],
        ])->validate();

        $cents = fn (?string $euros) => $euros === null || $euros === '' ? null : (int) round((float) $euros * 100);

        $text = trim((string) ($valid['q'] ?? ''));
        $sort = $valid['sort'] ?? ($text === '' ? 'popular' : 'relevance');

        return new self(
            chosen: array_intersect_key($valid, array_flip(self::GROUPS)),
            priceFromCents: $cents($valid['price_from'] ?? null),
            priceToCents: $cents($valid['price_to'] ?? null),
            sort: $sort === 'relevance' && $text === '' ? 'popular' : $sort,
            page: (int) ($valid['page'] ?? 1),
            text: $text,
        );
    }

    /** @return list<string> */
    public function chosenIn(string $group): array
    {
        return $this->chosen[$group] ?? [];
    }
}
