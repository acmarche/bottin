<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shops\Schemas;

use App\Input\PhoneInput;
use App\Models\Locality;
use App\Models\Tag;
use App\Models\User;
use App\Repository\TagRepository;
use App\Services\BelgianAddressService;
use Dotswan\MapPicker\Fields\Map;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Http;
use Throwable;

final class ShopFormColumns
{
    public static function generalColumns(): array
    {
        return [
            TextInput::make('company')
                ->label('Société')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            TextInput::make('postal_code')
                ->label('Code postal')
                ->integer()
                ->dehydrateStateUsing(fn ($state): ?int => filled($state) ? (int) $state : null)
                ->live(onBlur: true),
            TextInput::make('city')
                ->label('Ville')
                ->maxLength(255)
                ->datalist(Locality::query()->orderBy('name')->pluck('name')->toArray()),
            TextInput::make('street')
                ->label('Rue')
                ->maxLength(255)
                ->live(debounce: 500)
                ->datalist(
                    fn (Get $get): array => BelgianAddressService::streetsByPostalCode(
                        $get->string('postal_code'),
                        $get->string('street')
                    )
                ),
            TextInput::make('number')
                ->label('Numéro')
                ->maxLength(255),
            TextInput::make('vat_number')
                ->label('Numéro de TVA')
                ->maxLength(255),
        ];
    }

    public static function contactColumns(): array
    {
        return [
            PhoneInput::create('phone', 'Téléphone'),
            PhoneInput::create('phone_other', 'Autre téléphone'),
            PhoneInput::create('mobile', 'Mobile'),
            TextInput::make('email')
                ->label('Email')
                ->email()
                ->maxLength(255),
            TextInput::make('website')
                ->label('Site web')
                ->rule('url')
                ->maxLength(255),
        ];
    }

    public static function notesColumns(): array
    {
        return [
            Textarea::make('comment1')
                ->label('Commentaire 1')
                ->rows(4)
                ->columnSpanFull(),
            Textarea::make('comment2')
                ->label('Commentaire 2')
                ->rows(4)
                ->columnSpanFull(),
            Textarea::make('comment3')
                ->label('Commentaire 3')
                ->rows(4)
                ->columnSpanFull(),
            Textarea::make('note')
                ->label('Note')
                ->helperText('Ce champ n\'est pas visible par le public')
                ->rows(4)
                ->columnSpanFull()
                ->visible(fn () => auth()->user() instanceof User),
        ];
    }

    public static function adminColumns(): array
    {
        return [
            TextEntry::make('description')
                ->hiddenLabel()
                ->state('Ces données ne sont pas visibles par le public')
                ->columnSpanFull(),
            TextInput::make('admin_civility')
                ->label('Civilité')
                ->maxLength(255),
            TextInput::make('admin_function')
                ->label('Fonction')
                ->maxLength(255),
            TextInput::make('admin_last_name')
                ->label('Nom')
                ->maxLength(255),
            TextInput::make('admin_first_name')
                ->label('Prénom')
                ->maxLength(255),
            PhoneInput::create('admin_phone', 'Téléphone'),
            PhoneInput::create('admin_phone_other', 'Autre téléphone'),
            PhoneInput::create('admin_mobile', 'Mobile'),
            TextInput::make('admin_email')
                ->label('Email')
                ->email()
                ->maxLength(255),
        ];
    }

    public static function socialColumns(): array
    {
        return [
            TextInput::make('facebook')
                ->label('Facebook')
                ->rule('url')
                ->maxLength(255),
            TextInput::make('twitter')
                ->label('X')
                ->rule('url')
                ->maxLength(255),
            TextInput::make('instagram')
                ->label('Instagram')
                ->rule('url')
                ->maxLength(255),
            TextInput::make('tiktok')
                ->label('TikTok')
                ->rule('url')
                ->maxLength(255),
            TextInput::make('youtube')
                ->label('YouTube')
                ->rule('url')
                ->maxLength(255),
            TextInput::make('linkedin')
                ->label('LinkedIn')
                ->rule('url')
                ->maxLength(255),
        ];
    }

    public static function mapColumns(): array
    {
        return [
            Hidden::make('latitude')
                ->rules(['nullable', 'numeric']),
            Hidden::make('longitude')
                ->rules(['nullable', 'numeric']),
            Map::make('location')
                ->label('Localisation')
                ->defaultLocation(latitude: 50.2268, longitude: 5.3442)
                ->zoom(13)
                ->draggable()
                ->clickable(true)
                ->showMarker()
                ->markerColor('#059669')
                ->showFullscreenControl()
                ->showMyLocationButton()
                ->extraStyles(['min-height: 400px'])
                ->dehydrated(false)
                ->afterStateUpdated(function (Set $set, ?array $state): void {
                    $set('latitude', $state['lat'] ?? null);
                    $set('longitude', $state['lng'] ?? null);
                    $set('latitude_display', $state['lat'] ?? null);
                    $set('longitude_display', $state['lng'] ?? null);
                })
                ->afterStateHydrated(function (Set $set, $record): void {
                    if ($record === null) {
                        return;
                    }

                    $lat = $record->latitude;
                    $lng = $record->longitude;

                    if ($lat === null || $lng === null) {
                        [$lat, $lng] = self::geocodeAddress($record);
                        $set('latitude', $lat);
                        $set('longitude', $lng);
                    }

                    if ($lat !== null && $lng !== null) {
                        $set('location', ['lat' => (float) $lat, 'lng' => (float) $lng]);
                    }
                })
                ->columnSpanFull(),
            TextInput::make('latitude_display')
                ->label('Latitude')
                ->disabled()
                ->dehydrated(false)
                ->afterStateHydrated(fn (TextInput $component, $record) => $component->state($record?->latitude)),
            TextInput::make('longitude_display')
                ->label('Longitude')
                ->disabled()
                ->dehydrated(false)
                ->afterStateHydrated(fn (TextInput $component, $record) => $component->state($record?->longitude)),
        ];
    }

    public static function contactPersonColumns(): array
    {
        return [
            TextInput::make('civility')
                ->label('Civilité')
                ->maxLength(255),
            TextInput::make('function')
                ->label('Fonction')
                ->maxLength(255),
            TextInput::make('last_name')
                ->label('Nom')
                ->maxLength(255),
            TextInput::make('first_name')
                ->label('Prénom')
                ->maxLength(255),
            TextInput::make('contact_street')
                ->label('Rue')
                ->maxLength(255),
            TextInput::make('contact_number')
                ->label('Numéro')
                ->maxLength(255),
            TextInput::make('contact_postal_code')
                ->label('Code postal')
                ->maxLength(255)
                ->dehydrateStateUsing(fn ($state): ?string => filled($state) ? (string) $state : null),
            TextInput::make('contact_city')
                ->label('Ville')
                ->maxLength(255),
            TextInput::make('contact_email')
                ->label('Email')
                ->email()
                ->maxLength(255),
            PhoneInput::create('contact_phone', 'Téléphone'),
            PhoneInput::create('contact_phone_other', 'Autre téléphone'),
            PhoneInput::create('contact_mobile', 'Mobile'),
        ];
    }

    public static function tagColumns(): array
    {
        return [
            Select::make('tags')
                ->label('Tags')
                ->relationship(
                    name: 'tags',
                    titleAttribute: 'name',
                    modifyQueryUsing: fn (Builder $query) => TagRepository::listTags($query),
                )
                ->getOptionLabelFromRecordUsing(fn (Tag $record): string => $record->tagGroup
                    ? "{$record->tagGroup->name} - {$record->name}"
                    : $record->name)
                ->multiple()
                ->searchable()
                ->preload()
                ->createOptionForm([
                    TextInput::make('name')
                        ->label('Nom')
                        ->required()
                        ->maxLength(255),
                    Select::make('tag_group_id')
                        ->label('Groupe')
                        ->relationship('tagGroup', 'name')
                        ->searchable()
                        ->preload(),
                ]),
        ];
    }

    /**
     * Geocode the record's address through Nominatim.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private static function geocodeAddress(object $record): array
    {
        $address = implode(' ', array_filter([
            $record->street,
            $record->number,
            $record->postal_code,
            $record->city,
        ]));

        if ($address === '') {
            return [null, null];
        }

        try {
            $results = Http::withHeaders([
                'User-Agent' => 'Bottin/1.0',
            ])->get('https://nominatim.openstreetmap.org/search', [
                'q' => $address,
                'format' => 'json',
                'limit' => 1,
            ])->json();

            if (! empty($results[0]['lat']) && ! empty($results[0]['lon'])) {
                return [$results[0]['lat'], $results[0]['lon']];
            }
        } catch (Throwable) {
            // Geocoding failed, fall back to the default location
        }

        return [null, null];
    }
}
