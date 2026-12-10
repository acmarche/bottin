<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Schedule;
use App\Models\Shop;
use App\Models\Tag;
use App\Models\Token;
use App\Models\User;

it('lists active shops with pagination', function (): void {
    $activeShop = Shop::factory()->create(['company' => 'Alpha']);
    $inactiveShop = Shop::factory()->inactive()->create();

    $response = $this->getJson('/api/v1/shops')
        ->assertSuccessful()
        ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'per_page', 'total']])
        ->assertJsonPath('meta.per_page', 50);

    $ids = collect($response->json('data'))->pluck('id');

    expect($ids)->toContain($activeShop->id)
        ->not->toContain($inactiveShop->id);
});

it('respects the per_page parameter and rejects values above the maximum', function (): void {
    Shop::factory()->count(3)->create();

    $this->getJson('/api/v1/shops?per_page=2')
        ->assertSuccessful()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3);

    $this->getJson('/api/v1/shops?per_page=500')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
});

it('filters shops by category including its descendants', function (): void {
    $parent = Category::factory()->create(['name' => 'Alimentation']);
    $child = Category::factory()->create(['name' => 'Boulangerie', 'parent_id' => $parent->id]);
    $other = Category::factory()->create(['name' => 'Garage']);

    $shopInChild = Shop::factory()->create();
    $shopInChild->categories()->attach($child, ['principal' => true]);
    $shopElsewhere = Shop::factory()->create();
    $shopElsewhere->categories()->attach($other, ['principal' => true]);

    $ids = collect($this->getJson("/api/v1/shops?category={$parent->id}")->assertSuccessful()->json('data'))->pluck('id');

    expect($ids)->toContain($shopInChild->id)
        ->not->toContain($shopElsewhere->id);
});

it('rejects an unknown category with a 422', function (): void {
    Shop::factory()->create();

    $this->getJson('/api/v1/shops?category=999999')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('category');

    $this->getJson('/api/v1/shops?category='.Category::factory()->create()->slug)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('category');
});

it('filters shops by public tag', function (): void {
    $tag = Tag::factory()->create(['name' => 'Pmr', 'private' => false]);
    $taggedShop = Shop::factory()->create();
    $taggedShop->tags()->attach($tag);
    $otherShop = Shop::factory()->create();

    $ids = collect($this->getJson("/api/v1/shops?tag={$tag->id}")->assertSuccessful()->json('data'))->pluck('id');

    expect($ids)->toContain($taggedShop->id)
        ->not->toContain($otherShop->id);
});

it('ignores private tags when filtering without a token', function (): void {
    $privateTag = Tag::factory()->create(['name' => 'Secret', 'private' => true]);
    Shop::factory()->create()->tags()->attach($privateTag);

    $this->getJson("/api/v1/shops?tag={$privateTag->id}")
        ->assertSuccessful()
        ->assertJsonCount(0, 'data');
});

it('shows a shop by id with its relations', function (): void {
    $shop = Shop::factory()->create([
        'company' => 'Boulangerie Dupont',
        'street' => 'Rue de la Gare',
        'postal_code' => '6900',
        'city' => 'Marche',
    ]);
    $category = Category::factory()->create(['name' => 'Boulangerie']);
    $shop->categories()->attach($category, ['principal' => true]);
    $shop->tags()->attach(Tag::factory()->create(['name' => 'Pmr', 'private' => false]));
    Schedule::factory()->create(['shop_id' => $shop->id, 'day' => 1, 'is_closed' => false]);

    $this->getJson("/api/v1/shops/{$shop->id}")
        ->assertSuccessful()
        ->assertJsonPath('data.id', $shop->id)
        ->assertJsonPath('data.company', 'Boulangerie Dupont')
        ->assertJsonPath('data.address.street', 'Rue de la Gare')
        ->assertJsonPath('data.address.city', 'Marche')
        ->assertJsonPath('data.categories.0.name', 'Boulangerie')
        ->assertJsonPath('data.categories.0.is_principal', true)
        ->assertJsonPath('data.tags.0.name', 'Pmr')
        ->assertJsonPath('data.schedules.0.day', 1)
        ->assertJsonPath('data.images', []);
});

it('returns 404 for an inactive or unknown shop, or a slug', function (): void {
    $activeShop = Shop::factory()->create();
    $inactiveShop = Shop::factory()->inactive()->create();

    $this->getJson("/api/v1/shops/{$inactiveShop->id}")->assertNotFound();
    $this->getJson('/api/v1/shops/999999')->assertNotFound();
    $this->getJson("/api/v1/shops/{$activeShop->slug}")->assertNotFound();
});

it('hides private data without a token', function (): void {
    $shop = Shop::factory()->create(['last_name' => 'Dupont', 'note' => 'Internal note']);
    $shop->tags()->attach(Tag::factory()->create(['name' => 'Secret', 'private' => true]));
    Token::factory()->create(['shop_id' => $shop->id]);

    $this->getJson("/api/v1/shops/{$shop->id}")
        ->assertSuccessful()
        ->assertJsonMissingPath('data.contact')
        ->assertJsonMissingPath('data.comments')
        ->assertJsonMissingPath('data.token')
        ->assertJsonCount(0, 'data.tags');
});

it('includes private data with a valid API token', function (): void {
    User::factory()->api('secret-token')->create();

    $shop = Shop::factory()->create(['last_name' => 'Dupont', 'note' => 'Internal note']);
    $shop->tags()->attach(Tag::factory()->create(['name' => 'Secret', 'private' => true]));
    $token = Token::factory()->create(['shop_id' => $shop->id]);

    $this->getJson("/api/v1/shops/{$shop->id}", ['Authorization' => 'Bearer secret-token'])
        ->assertSuccessful()
        ->assertJsonPath('data.contact.last_name', 'Dupont')
        ->assertJsonPath('data.comments.note', 'Internal note')
        ->assertJsonPath('data.token', $token->uuid)
        ->assertJsonPath('data.tags.0.name', 'Secret');
});

it('rejects the stored hash used as a bearer token', function (): void {
    $user = User::factory()->api('secret-token')->create();

    $this->getJson('/api/v1/shops', ['Authorization' => "Bearer {$user->api_token}"])
        ->assertUnauthorized();
});

it('rejects an invalid bearer token with a 401', function (): void {
    User::factory()->api('secret-token')->create();
    $shop = Shop::factory()->create();

    $this->getJson("/api/v1/shops/{$shop->id}", ['Authorization' => 'Bearer wrong-token'])
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Bearer error="invalid_token"')
        ->assertJsonPath('message', 'Invalid API token.');
});

it('rejects a token belonging to a user without the API role', function (): void {
    User::factory()->create(['api_token' => User::hashApiToken('secret-token')]);

    $this->getJson('/api/v1/shops', ['Authorization' => 'Bearer secret-token'])
        ->assertUnauthorized();
});

it('returns JSON errors even without an Accept header', function (): void {
    $this->get('/api/v1/shops/999999')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonStructure(['message']);

    $this->get('/api/v1/shops?per_page=500')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');

    $this->get('/api/v1/shops', ['Authorization' => 'Bearer wrong-token'])
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/json');
});
