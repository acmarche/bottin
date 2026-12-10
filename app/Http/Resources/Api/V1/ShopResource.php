<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Http\Middleware\VerifyApiToken;
use App\Models\Shop;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** @mixin Shop */
final class ShopResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAuthenticated = $request->attributes->getBoolean(VerifyApiToken::AUTHENTICATED_ATTRIBUTE);

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'company' => $this->company,
            'vat_number' => $this->vat_number,
            'address' => [
                'street' => $this->street,
                'number' => $this->number,
                'postal_code' => $this->postal_code,
                'city' => $this->city,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
            ],
            'phone' => $this->phone,
            'phone_other' => $this->phone_other,
            'mobile' => $this->mobile,
            'email' => $this->email,
            'website' => $this->website,
            'social' => [
                'facebook' => $this->facebook,
                'twitter' => $this->twitter,
                'instagram' => $this->instagram,
                'tiktok' => $this->tiktok,
                'youtube' => $this->youtube,
                'linkedin' => $this->linkedin,
            ],
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'tags' => TagResource::collection($this->whenLoaded(
                'tags',
                fn () => $isAuthenticated ? $this->tags : $this->tags->reject(fn (Tag $tag): bool => $tag->isPrivate())->values(),
            )),
            'schedules' => ScheduleResource::collection($this->whenLoaded('schedules')),
            'images' => $this->whenLoaded('media', fn (): array => $this->media
                ->where('collection_name', 'images')
                ->map(fn (Media $image): array => [
                    'id' => $image->id,
                    'is_main' => (bool) $image->getCustomProperty('is_main', false),
                    'url' => $image->getUrl(),
                    'thumb_url' => $image->getUrl('thumb'),
                ])
                ->values()
                ->all()),
            'contact' => $this->when($isAuthenticated, fn (): array => [
                'function' => $this->function,
                'civility' => $this->civility,
                'last_name' => $this->last_name,
                'first_name' => $this->first_name,
                'street' => $this->contact_street,
                'number' => $this->contact_number,
                'postal_code' => $this->contact_postal_code,
                'city' => $this->contact_city,
                'phone' => $this->contact_phone,
                'phone_other' => $this->contact_phone_other,
                'mobile' => $this->contact_mobile,
                'email' => $this->contact_email,
            ]),
            'comments' => $this->when($isAuthenticated, fn (): array => [
                'comment1' => $this->comment1,
                'comment2' => $this->comment2,
                'comment3' => $this->comment3,
                'note' => $this->note,
            ]),
            'token' => $this->when($isAuthenticated, fn (): ?string => $this->token?->uuid),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
