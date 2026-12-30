<?php

namespace App\Providers;

use App\Models\MenuModel;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer(['layouts.app', 'templates.header'], function ($view) {
            static $menu = null;

            if ($menu === null) {
                $group = session('GROUP_ID');
                $menu = $group ? app(MenuModel::class)->getMenu($group) : [];
            }

            $view->with('menu', $menu);
        });
    }
}