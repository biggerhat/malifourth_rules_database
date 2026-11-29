<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Approve directly" / "Publish directly" are privileged shortcuts. The admin UI hides the switches from
 * users without the matching permission, but the server must enforce it too, otherwise anyone with
 * add/edit rights could self-approve and publish by posting the flags themselves.
 *
 * Usage: `direct.actions:page` checks `approve_page` / `publish_page`.
 */
class EnforceDirectActionPermissions
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $model): Response
    {
        $user = $request->user();

        if (! $user?->can("approve_{$model}")) {
            $request->merge(['approve_directly' => false]);
        }

        if (! $user?->can("publish_{$model}")) {
            $request->merge(['publish_directly' => false]);
        }

        return $next($request);
    }
}
