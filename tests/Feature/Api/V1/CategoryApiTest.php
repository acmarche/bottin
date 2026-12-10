<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Shop;

it('returns the category tree with nested children at any depth', function (): void {
    $root = Category::factory()->create(['name' => 'Alimentation', 'logo' => 'alim.png']);
    $child = Category::factory()->create(['name' => 'Boulangerie', 'parent_id' => $root->id]);
    $grandChild = Category::factory()->create(['name' => 'Patisserie', 'parent_id' => $child->id]);
    $greatGrandChild = Category::factory()->create(['name' => 'Chocolatier', 'parent_id' => $grandChild->id]);

    $this->getJson('/api/v1/categories')
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Alimentation')
        ->assertJsonPath('data.0.logo', 'https://www.marche.be/logo/adl/categories/alim.png')
        ->assertJsonPath('data.0.children.0.id', $child->id)
        ->assertJsonPath('data.0.children.0.children.0.id', $grandChild->id)
        ->assertJsonPath('data.0.children.0.children.0.children.0.id', $greatGrandChild->id)
        ->assertJsonPath('data.0.children.0.children.0.children.0.children', []);
});

it('shows a category by id with parent, children and active shops count', function (): void {
    $parent = Category::factory()->create(['name' => 'Alimentation']);
    $category = Category::factory()->create(['name' => 'Boulangerie', 'parent_id' => $parent->id, 'logo' => null]);
    $child = Category::factory()->create(['name' => 'Patisserie', 'parent_id' => $category->id]);

    $category->shops()->attach(Shop::factory()->create(), ['principal' => true]);
    $category->shops()->attach(Shop::factory()->inactive()->create(), ['principal' => true]);

    $this->getJson("/api/v1/categories/{$category->id}")
        ->assertSuccessful()
        ->assertJsonPath('data.id', $category->id)
        ->assertJsonPath('data.logo', null)
        ->assertJsonPath('data.parent.id', $parent->id)
        ->assertJsonPath('data.children.0.id', $child->id)
        ->assertJsonPath('data.shops_count', 1);
});

it('lists the active shops of a category ordered by company', function (): void {
    $category = Category::factory()->create();
    $zeta = Shop::factory()->create(['company' => 'Zeta']);
    $alpha = Shop::factory()->create(['company' => 'Alpha']);
    $inactive = Shop::factory()->inactive()->create();

    $category->shops()->attach([$zeta->id, $alpha->id, $inactive->id], ['principal' => true]);

    $this->getJson("/api/v1/categories/{$category->id}")
        ->assertSuccessful()
        ->assertJsonCount(2, 'data.shops')
        ->assertJsonPath('data.shops.0.id', $alpha->id)
        ->assertJsonPath('data.shops.1.id', $zeta->id)
        ->assertJsonPath('data.shops.0.slug', $alpha->slug);
});

it('does not list shops in the category tree', function (): void {
    $category = Category::factory()->create();
    $category->shops()->attach(Shop::factory()->create(), ['principal' => true]);

    $this->getJson('/api/v1/categories')
        ->assertSuccessful()
        ->assertJsonMissingPath('data.0.shops');
});

it('returns 404 for an unknown category or a slug', function (): void {
    $category = Category::factory()->create();

    $this->getJson('/api/v1/categories/999999')->assertNotFound();
    $this->getJson("/api/v1/categories/{$category->slug}")->assertNotFound();
});

it('builds category logo URLs from the configured base URL', function (): void {
    config(['bottin.category_logo_url' => 'https://cdn.example.test/categories/']);
    Category::factory()->create(['logo' => 'alim.png', 'icon' => null]);

    $this->getJson('/api/v1/categories')
        ->assertSuccessful()
        ->assertJsonPath('data.0.logo', 'https://cdn.example.test/categories/alim.png')
        ->assertJsonPath('data.0.icon', null);
});

it('sends an ETag and answers 304 when the content has not changed', function (): void {
    Category::factory()->create();

    $response = $this->getJson('/api/v1/categories')->assertSuccessful();

    $etag = $response->headers->get('ETag');

    expect($etag)->not->toBeEmpty()
        ->and($response->headers->get('Cache-Control'))->toContain('private')->toContain('no-cache');

    $this->getJson('/api/v1/categories', ['If-None-Match' => $etag])
        ->assertStatus(304);
});
