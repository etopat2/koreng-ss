<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Cms\Models\NewsPost;
use App\Domain\Cms\Models\Notice;
use App\Domain\Settings\Models\Setting;
use App\Models\User;
use App\Observers\SyncableAuditObserver;
use App\Policies\AuditEntryPolicy;
use App\Policies\NewsPostPolicy;
use App\Policies\NoticePolicy;
use App\Policies\SettingPolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Setting::class, SettingPolicy::class);
        Gate::policy(Activity::class, AuditEntryPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(NewsPost::class, NewsPostPolicy::class);
        Gate::policy(Notice::class, NoticePolicy::class);
        foreach (config('sync.collections', []) as $definition) {
            $model = $definition['model'] ?? null;
            if (is_string($model) && is_subclass_of($model, Model::class)) {
                $model::observe(SyncableAuditObserver::class);
            }
        }
        Gate::before(fn (User $user): ?bool => $user->hasRole('Platform Owner') ? true : null);
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip().'|'.hash('sha256', strtolower((string) $request->input('login', $request->input('email', ''))))),
            Limit::perMinute(30)->by('login-ip:'.$request->ip()),
        ]);
        RateLimiter::for('sync', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
        RateLimiter::for('contact-enquiry', fn (Request $request) => Limit::perMinute(5)->by('contact:'.$request->ip()));
        RateLimiter::for('admissions-public', fn (Request $request) => Limit::perMinute(4)->by('admission:'.$request->ip()));
    }
}
