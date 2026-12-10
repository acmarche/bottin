<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Category */
final class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'color' => $this->color,
            'logo' => $this->assetUrl($this->logo),
            'logo_white' => $this->assetUrl($this->logo_white),
            'icon' => $this->assetUrl($this->icon),
            'is_principal' => $this->whenPivotLoaded('category_shop', fn (): bool => (bool) $this->resource->getRelation('pivot')->getAttribute('principal')),
            'shops_count' => $this->whenCounted('shops'),
            'parent' => self::make($this->whenLoaded('parent')),
            'children' => self::collection($this->whenLoaded('children')),
            'shops' => ShopResource::collection($this->whenLoaded('shops')),
        ];
    }

    private function assetUrl(?string $fileName): ?string
    {
        return $fileName === null || $fileName === '' ? null : config()->string('bottin.category_logo_url').$fileName;
    }
}
