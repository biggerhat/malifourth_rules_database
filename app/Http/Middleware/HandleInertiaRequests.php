<?php

namespace App\Http\Middleware;

use App\Models\NavigationItem;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'flash' => [
                'message' => fn () => $request->hasSession() ? $request->session()->get('message') : null,
                'messageTitle' => fn () => $request->hasSession() ? $request->session()->get('messageTitle') : null,
                'messageType' => fn () => $request->hasSession() ? $request->session()->get('messageType') : null,
            ],
            'auth' => [
                'user' => $request->user(),
                'permissions' => $request->user()?->getPermissionsViaRoles()->pluck('name'),
            ],
            'ziggy' => [
                ...(new Ziggy($request->user() ? null : 'public'))->toArray(),
                'location' => $request->url(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'navigationItems' => fn () => NavigationItem::active()
                ->with('linkable:id,title,slug')
                ->get()
                ->map(fn ($item) => [
                    'title' => $item->title,
                    'href' => $item->resolvedUrl(),
                ]),
        ];
    }
}
