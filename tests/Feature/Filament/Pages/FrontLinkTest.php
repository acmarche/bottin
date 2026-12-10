<?php

declare(strict_types=1);

use Filament\Pages\Dashboard;

it('shows a link to the public site in the admin navigation', function (): void {
    $this->get(Dashboard::getUrl())
        ->assertOk()
        ->assertSee('Voir le site')
        ->assertSee(route('home'), false);
});
