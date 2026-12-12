<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use App\Services\StudyRecorder;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
        public function share(Request $request): array
        {
            return [
                ...parent::share($request),
                'isSeller' => (bool) ($request->user() && ($request->user()->account_type === 'seller' || $request->user()->brand()->exists())),
            'loginAs' => $request->session()->get('login_as'),
            'isAdmin' => (bool) $request->user()?->is_admin,
            'site' => fn () => \App\Models\Setting::site(),
            'i18nExtra' => fn () => \App\Support\BrandOptions::translations(),
            'categoryTiles' => fn () => \App\Models\Category::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'slug', 'image_path'])->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug, 'image_url' => $c->image_url])->values(),
            'siteCategories' => fn () => \App\Models\Category::where('is_active', true)->orderBy('sort_order')->orderBy('id')->pluck('name'),
            'lkrRate' => (float) config('services.payhere.lkr_rate', 300),
            'auth' => [
                    'user' => $request->user(),
                ],
                'study' => fn () => app(StudyRecorder::class)->banner($request->user()),
            ];
        }
}
