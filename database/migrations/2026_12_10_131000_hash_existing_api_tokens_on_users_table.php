<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Replace plain-text API tokens by their SHA-256 hash, so existing clients keep
     * using the same token. Values that already look like a hash are left untouched,
     * which makes the migration safe to run twice.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereNotNull('api_token')
            ->select(['id', 'api_token'])
            ->orderBy('id')
            ->each(function (object $user): void {
                if (preg_match('/^[0-9a-f]{64}$/', (string) $user->api_token) === 1) {
                    return;
                }

                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['api_token' => User::hashApiToken((string) $user->api_token)]);
            });
    }

    /**
     * Hashes cannot be turned back into plain tokens: the hashed values are kept.
     */
    public function down(): void
    {
        //
    }
};
