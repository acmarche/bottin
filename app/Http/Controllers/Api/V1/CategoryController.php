<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Middleware\VerifyApiToken;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;

final class CategoryController
{
    /**
     * Return the full category tree, starting from root categories.
     */
    public function index(): AnonymousResourceCollection
    {
        $categoriesByParent = Category::query()
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Category $category): int => $category->parent_id ?? 0);

        return CategoryResource::collection($this->buildTree($categoriesByParent, 0));
    }

    /**
     * Show a category with its parent, children and the active shops directly attached to it.
     */
    public function show(Request $request, Category $category): CategoryResource
    {
        $shopRelations = ['tags', 'schedules', 'media'];

        if ($request->attributes->getBoolean(VerifyApiToken::AUTHENTICATED_ATTRIBUTE)) {
            $shopRelations[] = 'token';
        }

        $category
            ->load([
                'parent',
                'children',
                'shops' => fn (BelongsToMany $query) => $query->active()->with($shopRelations)->orderBy('company'),
            ])
            ->loadCount(['shops' => fn ($query) => $query->active()]);

        return new CategoryResource($category);
    }

    /**
     * Attach children recursively from a single query, whatever the tree depth.
     *
     * @param  Collection<int, EloquentCollection<int, Category>>  $categoriesByParent
     * @return EloquentCollection<int, Category>
     */
    private function buildTree(Collection $categoriesByParent, int $parentId): EloquentCollection
    {
        /** @var EloquentCollection<int, Category> $categories */
        $categories = $categoriesByParent->get($parentId, new EloquentCollection);

        return $categories->each(fn (Category $category): Category => $category->setRelation(
            'children',
            $this->buildTree($categoriesByParent, $category->id),
        ));
    }
}
