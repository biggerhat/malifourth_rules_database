<?php

namespace App\Http\Middleware;

use App\Enums\ApprovablesEnum;
use App\Models\Approval;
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
            'workflow' => fn () => $this->workflow($request),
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

    /**
     * Counts for the admin menu: items waiting on this user's review, and unread notifications.
     *
     * @return array{review: int, unread: int}|null
     */
    private function workflow(Request $request): ?array
    {
        $user = $request->user();

        if (! $user) {
            return null;
        }

        $classes = collect(ApprovablesEnum::cases())
            ->filter(fn (ApprovablesEnum $type) => $user->can('approve_'.$type->value))
            ->map(fn (ApprovablesEnum $type) => $type->modelClass())
            ->values()
            ->all();

        return [
            'review' => $classes === [] ? 0 : Approval::pending()->whereIn('approvable_type', $classes)->where('initiated_by', '!=', $user->id)->count(),
            'unread' => $user->unreadNotifications()->count(),
        ];
    }
}
