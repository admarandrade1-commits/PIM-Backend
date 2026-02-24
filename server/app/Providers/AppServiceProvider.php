<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Import\CsvParser;
use App\Services\Import\ImportService;
use App\Services\Media\MediaService;
use App\Services\Product\ProductService;
use App\Services\Product\SlugService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SlugService::class);
        $this->app->singleton(CsvParser::class);
        $this->app->singleton(ImportService::class);
        $this->app->singleton(ProductService::class);
        $this->app->singleton(MediaService::class);
    }

    public function boot(): void
    {
        JsonResource::withoutWrapping();

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
