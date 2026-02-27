<?php

declare(strict_types=1);

namespace App\Providers;

use Domains\Catalog\Repositories\Contracts\AttributeDefinitionRepositoryInterface;
use Domains\Catalog\Repositories\Contracts\BrandRepositoryInterface;
use Domains\Catalog\Repositories\Contracts\CategoryRepositoryInterface;
use Domains\Catalog\Repositories\Eloquent\EloquentAttributeDefinitionRepository;
use Domains\Catalog\Repositories\Eloquent\EloquentBrandRepository;
use Domains\Catalog\Repositories\Eloquent\EloquentCategoryRepository;
use Domains\Media\Repositories\Contracts\MediaRepositoryInterface;
use Domains\Media\Repositories\Eloquent\EloquentMediaRepository;
use Domains\Pricing\Repositories\Contracts\PriceHistoryRepositoryInterface;
use Domains\Pricing\Repositories\Contracts\SupplierOfferRepositoryInterface;
use Domains\Pricing\Repositories\Contracts\SupplierRepositoryInterface;
use Domains\Pricing\Repositories\Eloquent\EloquentPriceHistoryRepository;
use Domains\Pricing\Repositories\Eloquent\EloquentSupplierOfferRepository;
use Domains\Pricing\Repositories\Eloquent\EloquentSupplierRepository;
use Domains\Product\Repositories\Contracts\ProductRepositoryInterface;
use Domains\Product\Repositories\Contracts\VariantRepositoryInterface;
use Domains\Product\Repositories\Eloquent\EloquentProductRepository;
use Domains\Product\Repositories\Eloquent\EloquentVariantRepository;
use Domains\Shared\Repositories\Contracts\TranslationRepositoryInterface;
use Domains\Shared\Repositories\Eloquent\EloquentTranslationRepository;
use Illuminate\Support\ServiceProvider;

final class RepositoryServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    private const BINDINGS = [
        ProductRepositoryInterface::class             => EloquentProductRepository::class,
        VariantRepositoryInterface::class             => EloquentVariantRepository::class,
        SupplierOfferRepositoryInterface::class       => EloquentSupplierOfferRepository::class,
        BrandRepositoryInterface::class               => EloquentBrandRepository::class,
        CategoryRepositoryInterface::class            => EloquentCategoryRepository::class,
        SupplierRepositoryInterface::class            => EloquentSupplierRepository::class,
        MediaRepositoryInterface::class               => EloquentMediaRepository::class,
        PriceHistoryRepositoryInterface::class        => EloquentPriceHistoryRepository::class,
        TranslationRepositoryInterface::class         => EloquentTranslationRepository::class,
        AttributeDefinitionRepositoryInterface::class => EloquentAttributeDefinitionRepository::class,
    ];

    public function register(): void
    {
        foreach (self::BINDINGS as $interface => $implementation) {
            $this->app->singleton($interface, $implementation);
        }
    }
}
