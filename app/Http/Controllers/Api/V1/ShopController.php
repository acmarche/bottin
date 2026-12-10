<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Middleware\VerifyApiToken;
use App\Http\Resources\Api\V1\ShopResource;
use App\Models\Category;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

final class ShopController
{
    private const int DEFAULT_PER_PAGE = 25;

    private const int MAX_PER_PAGE = 100;

    /**
     * List active shops, optionally filtered by category (including its descendants) and tag.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'category' => ['sometimes', 'string', 'max:255', Rule::exists(Category::class, 'slug')],
            'tag' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ]);

        $isAuthenticated = $request->attributes->getBoolean(VerifyApiToken::AUTHENTICATED_ATTRIBUTE);

        $shops = Shop::query()
            ->active()
            ->when($validated['category'] ?? null, function (Builder $query, string $categorySlug): void {
                $categoryIds = Category::query()->where('slug', $categorySlug)->firstOrFail()->descendantsAndSelfIds()->all();

                $query->whereHas('categories', fn (Builder $categories) => $categories->whereKey($categoryIds));
            })
            ->when($validated['tag'] ?? null, fn (Builder $query, string $tagSlug) => $query->whereHas(
                'tags',
                fn (Builder $tags) => $tags
                    ->where('slug', $tagSlug)
                    ->when(! $isAuthenticated, fn (Builder $publicTags) => $publicTags->where('private', false)),
            ))
            ->with($this->relations($isAuthenticated))
            ->orderBy('company')
            ->paginate((int) ($validated['per_page'] ?? self::DEFAULT_PER_PAGE))
            ->withQueryString();

        return ShopResource::collection($shops);
    }

    public function show(Request $request, Shop $shop): ShopResource
    {
        abort_unless($shop->is_active, 404);

        $shop->load($this->relations($request->attributes->getBoolean(VerifyApiToken::AUTHENTICATED_ATTRIBUTE)));

        return new ShopResource($shop);
    }

    /**
     * @return array<int, string>
     */
    private function relations(bool $isAuthenticated): array
    {
        $relations = ['categories', 'tags', 'schedules', 'media'];

        if ($isAuthenticated) {
            $relations[] = 'token';
        }

        return $relations;
    }
}
