<?php

namespace App\Providers;

use App\Models\Category;
use App\Services\CartService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(CartService::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Paginator::defaultView('vendor.pagination.shop');
        Paginator::defaultSimpleView('vendor.pagination.shop');

        // Shared data for the storefront layout (cart badge + nav categories)
        View::composer('layouts.shop', function ($view) {
            $count = 0;
            $categories = collect();
            try {
                $count = app(CartService::class)->count();
                if (Schema::hasTable('categories')) {
                    $categories = Category::active()->orderBy('name')->get();
                }
            } catch (\Throwable $e) {
                // never break page rendering because of the badge
            }
            $view->with('cartCount', $count)->with('navCategories', $categories);
        });
    }
}
