<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Search\ArraySearchEngine;
use App\Services\Search\OpenSearchEngine;
use App\Services\Search\SearchEngine;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SearchEngine::class, function (): SearchEngine {
            return match ((string) config('search.driver', 'array')) {
                'opensearch' => new OpenSearchEngine,
                default => new ArraySearchEngine,
            };
        });
    }

    public function boot(): void
    {
        //
    }
}
