<?php

namespace App\Providers;

use App\Models\Menu;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password as PasswordRule;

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
        PasswordRule::defaults(fn () => PasswordRule::min(8));

        // Worker yang berjalan lama tidak boleh memakai cache setting dari job sebelumnya.
        Queue::before(fn () => app()->forgetInstance('settings.cache'));

        View::composer('components.layouts.app', function ($view): void {
            $user = auth()->user();
            $menus = Menu::query()
                ->ordered()
                ->get()
                ->filter(fn (Menu $menu): bool => Route::has($menu->route)
                    && $menu->isVisibleFor($user)
                    && ($menu->slug !== 'env-editor' || (bool) config('env_editor.enabled')));

            $view->with('menuGroups', $menus->groupBy('group_name'));
        });
    }
}
