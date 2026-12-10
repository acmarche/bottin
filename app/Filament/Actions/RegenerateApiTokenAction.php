<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

final class RegenerateApiTokenAction extends Action
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Régénérer le token API')
            ->icon(Heroicon::ArrowPath)
            ->visible(fn (User $record): bool => $record->api_token !== null)
            ->requiresConfirmation()
            ->modalDescription('L\'ancien token API sera remplacé par un nouveau.')
            ->color('warning')
            ->action(function (User $record): void {
                $plainTextToken = $record->issueApiToken();

                Notification::make()
                    ->title('Token API régénéré')
                    ->body("Copiez-le maintenant, il ne sera plus affiché : {$plainTextToken}")
                    ->success()
                    ->persistent()
                    ->send();
            });
    }

    public static function getDefaultName(): ?string
    {
        return 'regenerateApiToken';
    }
}
