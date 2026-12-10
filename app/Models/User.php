<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\RolesEnum;
use App\Ldap\UserLdap;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * @property \Illuminate\Support\Collection<int, RolesEnum>|null $roles
 * @property string|null $api_token SHA-256 hash of the API token, never the plain token
 */
#[UseFactory(UserFactory::class)]
final class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasName
{
    use HasFactory, Notifiable;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'first_name',
        'last_name',
        'roles',
        'api_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'app_authentication_secret',
        'app_authentication_recovery_codes',
        'api_token',
    ];

    public static function generateDataFromLdap(UserLdap $userLdap): array
    {
        $email = $userLdap->getFirstAttribute('mail');

        return [
            'first_name' => $userLdap->getFirstAttribute('givenname'),
            'last_name' => $userLdap->getFirstAttribute('sn'),
            'email' => $email,
        ];
    }

    public static function hashApiToken(string $plainTextToken): string
    {
        return hash('sha256', $plainTextToken);
    }

    public static function findByApiToken(string $plainTextToken): ?self
    {
        return self::query()->where('api_token', self::hashApiToken($plainTextToken))->first();
    }

    public function getFilamentName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return $this->hasRole(RolesEnum::Admin);
        }

        return false;
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(?string $secret): void
    {
        $this->app_authentication_secret = $secret;
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    /** @phpstan-ignore-next-line */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        /** @phpstan-ignore-next-line */
        return $this->app_authentication_recovery_codes;
    }

    public function saveAppAuthenticationRecoveryCodes(?array $codes): void
    {
        /** @phpstan-ignore-next-line */
        $this->app_authentication_recovery_codes = $codes;
        $this->save();
    }

    /**
     * Generate a new API token, store only its hash and return the plain token,
     * which cannot be retrieved afterwards.
     */
    public function issueApiToken(): string
    {
        $plainTextToken = Str::random(60);

        $this->update(['api_token' => self::hashApiToken($plainTextToken)]);

        return $plainTextToken;
    }

    public function hasRole(RolesEnum $role): bool
    {
        return $this->roles?->contains($role) ?? false;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
            'roles' => AsEnumCollection::of(RolesEnum::class),
        ];
    }
}
