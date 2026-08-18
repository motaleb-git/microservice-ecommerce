<?php

declare(strict_types=1);

use App\Http\Controllers\AnalyticsController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\AuthenticateViaAuthService;
use App\Http\Middleware\RequireAdminRole;
use Illuminate\Support\Facades\Route;

Route::middleware([
    AssignCorrelationId::class,
    AuthenticateViaAuthService::class,
    RequireAdminRole::class,
])->group(function (): void {
    Route::get('/analytics/dashboard', [AnalyticsController::class, 'dashboard']);
    Route::get('/analytics/revenue', [AnalyticsController::class, 'revenue']);
    Route::get('/analytics/orders', [AnalyticsController::class, 'orders']);
    Route::get('/analytics/customers', [AnalyticsController::class, 'customers']);
    Route::get('/analytics/products/top', [AnalyticsController::class, 'topProducts']);
    Route::get('/analytics/categories/top', [AnalyticsController::class, 'topCategories']);
    Route::get('/analytics/sales/daily', [AnalyticsController::class, 'dailySales']);
    Route::get('/analytics/sales/monthly', [AnalyticsController::class, 'monthlySales']);
});
