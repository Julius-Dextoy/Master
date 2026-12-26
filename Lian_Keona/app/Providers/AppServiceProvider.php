<?php

namespace App\Providers;

use App\Services\NavigationMenu;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View;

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
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(5)->by(
            Str::lower($request->string('username')->toString()).'|'.$request->ip()
        ));

        ViewFactory::composer('layouts.app', function (View $view): void {
            $view->with('menu', app(NavigationMenu::class)->for(request()->user()));
            $notifications = request()->user()->notifications()->where('channel', 'in-app');
            $view->with('unreadCount', (clone $notifications)->where('status', '!=', 'read')->count());
            $view->with('notifications', $notifications->latest('id')->limit(10)->get());
        });
    }
}
