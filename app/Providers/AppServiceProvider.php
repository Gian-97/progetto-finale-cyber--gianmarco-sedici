<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Tag;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        if(Schema::hasTable('categories')){
            $categories = Category::all();
            View::share(['categories' => $categories]);
        }
        if(Schema::hasTable('tags')){
            $tags = Tag::all();
            View::share(['tags' => $tags]);
        }

        // limitatore per la ricerca degli articoli, 15 richieste al minuto per IP e 100 richieste ogni 15 minuti per IP
        RateLimiter::for('article-search', function (Request $request) {
            return [
                Limit::perMinute(15)->by('search-minute:' . $request->ip()),

                Limit::perMinutes(15, 100)->by('search-quarter-hour:' . $request->ip()),
            ];
        });

        // limitatore globale per tutte le rotte web, 120 richieste al minuto per IP
        RateLimiter::for('global-web', function (Request $request) {
            return Limit::perMinute(120)->by('global-web:' . $request->ip());
        });
    }
}
