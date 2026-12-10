<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\RolesEnum;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class VerifyApiToken
{
    public const string AUTHENTICATED_ATTRIBUTE = 'api_authenticated';

    public const string STRICT = 'strict';

    /**
     * Flag the request as authenticated when a valid bearer token is provided by
     * a user holding the API role. The token is optional: requests without one
     * always pass through. A token that cannot be used is ignored, unless the
     * middleware runs in strict mode, where it is rejected with a 401.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $token = $request->bearerToken();

        if (! is_string($token) || $token === '') {
            return $next($request);
        }

        $user = User::findByApiToken($token);

        if ($user instanceof User && $user->hasRole(RolesEnum::Api)) {
            $request->attributes->set(self::AUTHENTICATED_ATTRIBUTE, true);
        } elseif ($mode === self::STRICT) {
            abort(401, 'Invalid API token.', ['WWW-Authenticate' => 'Bearer error="invalid_token"']);
        }

        return $next($request);
    }
}
