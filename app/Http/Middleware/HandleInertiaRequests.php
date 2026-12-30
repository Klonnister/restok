<?php

namespace App\Http\Middleware;

use App\Models\CompanyMeta;
use App\Models\ProductType;
use Illuminate\Http\Request;
use Inertia\Middleware;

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
            'auth' => [
                'user' => $request->user() ? array_merge(
                    $request->user()->toArray(),
                    ['avatar_url' => $request->user()->getFirstMediaUrl('avatar')]
                ) : null,
                'permissions' => $request->user()
                    ? $request->user()->getAllPermissions()->pluck('name')
                    : [],
                'roles' => $request->user()
                    ? $request->user()->getRoleNames()
                    : [],
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'productTypes' => ProductType::orderBy('id')->get(['id', 'code', 'icon', 'name', 'accepts_orders', 'accepts_brand', 'accepts_category']),
            'flash' => [
                'error' => fn () => session('error'),
                'success' => fn () => session('success'),
                'generated_password' => fn () => session('generated_password'),
            ],
            'turnstileSiteKey' => config('services.turnstile.site_key'),
            'companyMeta' => fn () => [
                'name' => CompanyMeta::where('code', 'name')->value('value') ?? config('app.name'),
                'logo' => ($logo = CompanyMeta::where('code', 'logo')->value('value'))
                    ? (str_starts_with($logo, 'http') ? $logo : asset($logo))
                    : asset('images/logos/logo-color.png'),
            ],
        ];
    }
}
