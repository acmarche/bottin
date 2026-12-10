<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

final class GenerateApiTokenAction extends Action
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Générer un token API')
            ->icon('tabler-key')
            ->visible(fn (User $record): bool => $record->api_token === null)
            ->requiresConfirmation()
            ->modalDescription('Un token API sera créé pour cet utilisateur.')
            ->action(function (User $record): void {
                $plainTextToken = $record->issueApiToken();

                Notification::make()
                    ->title('Token API généré')
                    ->body("Copiez-le maintenant, il ne sera plus affiché : {$plainTextToken}")
                    ->success()
                    ->persistent()
                    ->send();
            });
    }

    public static function getDefaultName(): ?string
    {
        return 'generateApiToken';
    }
}
