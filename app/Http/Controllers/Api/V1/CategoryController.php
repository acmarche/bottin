<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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

    public function show(Category $category): CategoryResource
    {
        $category
            ->load(['parent', 'children'])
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
