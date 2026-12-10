<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tags\Schemas;

use Filament\Infolists\Components\ColorEntry;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

final class TagInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Flex::make([
                    Section::make('Description')
                        ->icon(Heroicon::DocumentText)
                        ->schema([
                            TextEntry::make('description')
                                ->hiddenLabel()
                                ->placeholder('—'),
                        ]),
                    Section::make('Détails')
                        ->icon(Heroicon::Tag)
                        ->grow(false)
                        ->schema([
                            TextEntry::make('tagGroup.name')
                                ->label('Groupe'),
                            ColorEntry::make('color')
                                ->label('Couleur'),
                            IconEntry::make('private')
                                ->label('Privé')
                                ->boolean(),
                        ]),
                ])->from('md')
                    ->columnSpanFull(),
            ]);
    }
}
