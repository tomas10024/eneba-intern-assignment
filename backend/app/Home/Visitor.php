<?php

namespace App\Home;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Whose views these are: the signed-in user, or a guest by the random ID the browser made (decision 134).
 * Guests get no session and no cookie.
 */
final readonly class Visitor
{
    public const string GUEST_HEADER = 'X-Guest-Id';

    private function __construct(public ?int $userId, public ?string $guestId) {}

    public static function of(Request $request): self
    {
        $user = $request->user('web');

        return $user ? new self($user->id, null) : new self(null, self::guestIdOf($request));
    }

    public static function guestIdOf(Request $request): ?string
    {
        $id = $request->header(self::GUEST_HEADER);

        return is_string($id) && Str::isUuid($id) ? strtolower($id) : null;
    }

    public function isKnown(): bool
    {
        return $this->userId !== null || $this->guestId !== null;
    }

    /** @return array{0: string, 1: int|string} the column of `product_views` and its value */
    public function column(): array
    {
        return $this->userId !== null ? ['user_id', $this->userId] : ['guest_id', (string) $this->guestId];
    }

    public function ownViews(Builder $views): Builder
    {
        [$column, $value] = $this->column();

        return $views->where("product_views.{$column}", $value);
    }
}
