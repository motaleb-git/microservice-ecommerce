<?php

declare(strict_types=1);

use App\Http\Controllers\SearchController;
use App\Http\Middleware\AssignCorrelationId;
use Illuminate\Support\Facades\Route;

Route::middleware([AssignCorrelationId::class])->group(function (): void {
    Route::get('/search/products', [SearchController::class, 'products']);
    Route::get('/search/autocomplete', [SearchController::class, 'autocomplete']);
    Route::get('/search/suggestions', [SearchController::class, 'suggestions']);
});
