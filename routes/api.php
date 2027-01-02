<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ReceiptSettingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\RequireRole;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/password', [AuthController::class, 'password'])->middleware('throttle:5,1');

    Route::middleware(RequireRole::class.':super_admin')->group(function () {
        Route::get('/branches', [\App\Http\Controllers\BranchController::class, 'index']);
        Route::post('/branches', [\App\Http\Controllers\BranchController::class, 'store']);
        Route::put('/branches/{branch}', [\App\Http\Controllers\BranchController::class, 'update']);
        Route::get('/cooperatives', [\App\Http\Controllers\BranchController::class, 'cooperatives']);
        Route::post('/cooperatives', [\App\Http\Controllers\BranchController::class, 'storeCooperative']);
        Route::put('/cooperatives/{cooperative}', [\App\Http\Controllers\BranchController::class, 'renameCooperative']);
    });

    Route::middleware(RequireRole::class.':super_admin,manager')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{user}', [UserController::class, 'update']);
    });

    Route::middleware(RequireRole::class.':manager,kepala_gudang')->group(function () {
        Route::get('/warehouse/stock', [\App\Http\Controllers\WarehouseController::class, 'stock']);
        Route::get('/warehouse/receipts', [\App\Http\Controllers\WarehouseController::class, 'index']);
        Route::post('/warehouse/receipts', [\App\Http\Controllers\WarehouseController::class, 'store']);
    });

    Route::middleware(RequireRole::class.':manager,kasir')->group(function () {
        Route::get('/sales/options', [SaleController::class, 'options']);
        Route::post('/sales', [SaleController::class, 'store']);
        Route::get('/sales/today', [SaleController::class, 'today']);
        Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt']);
        Route::get('/receipt-settings', [ReceiptSettingController::class, 'show']);
    });

    Route::middleware(RequireRole::class.':manager')->group(function () {
        Route::get('/products', [ProductController::class, 'index']);
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{product}', [ProductController::class, 'update']);
        Route::post('/products/{product}/split', [ProductController::class, 'split']);
        Route::get('/members', [MemberController::class, 'index']);
        Route::post('/members', [MemberController::class, 'store']);
        Route::get('/members/{member}/sales', [SaleController::class, 'member']);
        Route::put('/sales/{sale}/allocations', [SaleController::class, 'allocate']);
        Route::post('/warehouse/receipts/{receipt}/price', [\App\Http\Controllers\WarehouseController::class, 'price']);
        Route::delete('/warehouse/receipts/{receipt}', [\App\Http\Controllers\WarehouseController::class, 'destroy']);
        Route::get('/allocation-types', [\App\Http\Controllers\AllocationTypeController::class, 'index']);
        Route::post('/allocation-types', [\App\Http\Controllers\AllocationTypeController::class, 'store']);
        Route::put('/allocation-types/{type}', [\App\Http\Controllers\AllocationTypeController::class, 'update']);
        Route::get('/stock-ins', [StockInController::class, 'index']);
        Route::post('/stock-ins', [StockInController::class, 'store']);
        Route::put('/receipt-settings', [ReceiptSettingController::class, 'update']);
        Route::get('/reports', ReportController::class);
        Route::get('/debts', [SaleController::class, 'debts']);
        Route::post('/sales/{sale}/payments', [SaleController::class, 'pay']);
        Route::get('/suppliers', [SupplierController::class, 'index']);
        Route::get('/suppliers/{supplier}', [SupplierController::class, 'show']);
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update']);
        Route::post('/suppliers', [StockInController::class, 'storeSupplier']);
    });
});
