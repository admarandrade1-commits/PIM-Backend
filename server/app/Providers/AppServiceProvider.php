<?php

declare(strict_types=1);

namespace App\Providers;

use Domains\Catalog\Services\AttributeDefinitionService;
use Domains\Catalog\Services\BrandService;
use Domains\Catalog\Services\CategoryService;
use Domains\Import\Services\CsvParser;
use Domains\Import\Services\ImportService;
use Domains\Media\Services\MediaService;
use Domains\Pricing\Services\SalePriceCalculator;
use Domains\Pricing\Services\SupplierService;
use Domains\Product\Services\DescriptionGeneratorService;
use Domains\Product\Services\ProductGroupingService;
use Domains\Product\Services\ProductMergeService;
use Domains\Product\Services\ProductSearchService;
use Domains\Product\Services\ProductService;
use Domains\Product\Services\SlugService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SalePriceCalculator::class);
        $this->app->singleton(SlugService::class);
        $this->app->singleton(CsvParser::class);
        $this->app->singleton(ImportService::class);
        $this->app->singleton(ProductService::class);
        $this->app->singleton(MediaService::class);
        $this->app->singleton(BrandService::class);
        $this->app->singleton(CategoryService::class);
        $this->app->singleton(SupplierService::class);
        $this->app->singleton(AttributeDefinitionService::class);
        $this->app->singleton(ProductMergeService::class);
        $this->app->singleton(ProductGroupingService::class);
        $this->app->singleton(ProductSearchService::class);
        $this->app->singleton(DescriptionGeneratorService::class);
    }

    public function boot(): void
    {
        JsonResource::withoutWrapping();

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
