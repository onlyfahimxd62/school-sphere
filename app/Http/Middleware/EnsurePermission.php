<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route-level permission gate. Usage in routes:
 *   Route::get('/students', ...)->middleware('perm:students.view');
 *
 * Multiple permissions can be supplied as additional middleware
 * parameters, with `&` between to mean "all of these" or `|` to mean
 * "any of these". Defaults to "any of these".
 */
final class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        $allRequired = false;
        $effective = $permissions;

        if (count($permissions) === 1 && str_contains($permissions[0], '&')) {
            $effective = explode('&', $permissions[0]);
            $allRequired = true;
        } elseif (count($permissions) === 1 && str_contains($permissions[0], '|')) {
            $effective = explode('|', $permissions[0]);
        }

        $check = $allRequired
            ? $user->hasAllPermissions($effective)
            : $user->hasAnyPermission($effective);

        if (! $check) {
            throw new AuthorizationException(
                'Missing required permission: ' . implode(', ', $effective)
            );
        }

        return $next($request);
    }
}
