<?php

use App\Http\Controllers\Api\ShopController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\TreeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/trees', [TreeController::class, 'store']);
    Route::get('/trees', [TreeController::class, 'index']);
    Route::get('/trees/{tree}', [TreeController::class, 'show']);
    Route::put('/trees/{tree}', [TreeController::class, 'update']);
    Route::delete('/trees/{tree}', [TreeController::class, 'destroy']);
    Route::post('/trees/{tree}/care', [TreeController::class, 'care']);

    Route::post('/trees/{tree}/harvest', [TreeController::class, 'harvest']);

    Route::get('/shop/items', [ShopController::class, 'items']);
    Route::post('/shop/items/{item}/buy', [ShopController::class, 'buy']);
    Route::get('/inventory', [ShopController::class, 'inventory']);
    Route::post('/inventory/{item}/use', [ShopController::class, 'useItem']);
});
