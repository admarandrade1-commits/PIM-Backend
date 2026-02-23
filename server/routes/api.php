<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AttributeDefinitionController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ImportController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SupplierController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::put('/products/{id}', [ProductController::class, 'update']);

Route::get('/attribute-definitions', [AttributeDefinitionController::class, 'index']);

Route::get('/brands', [BrandController::class, 'index']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/suppliers', [SupplierController::class, 'index']);

Route::post('/products/{id}/media', [ProductController::class, 'uploadMedia']);
Route::patch('/products/{id}/media/{mediaId}/cover', [ProductController::class, 'setCover']);
Route::get('/products/{id}/price-history', [ProductController::class, 'priceHistory']);

Route::post('/imports/products/upload', [ImportController::class, 'uploadCsv']);
Route::post('/imports/products',        [ImportController::class, 'importProducts']);
