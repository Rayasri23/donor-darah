<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DonorController;
use App\Http\Controllers\DonationRequestController;
use App\Http\Controllers\AdminImportController;
use App\Http\Controllers\API\EventApiController;
use App\Http\Controllers\API\StokDarahApiController;
use App\Http\Controllers\API\LokasiDonorController;
use App\Http\Controllers\API\GraphController;
use App\Http\Controllers\API\LocationSearchController;

/*
|--------------------------------------------------------------------------
| AUTH (SANCTUM)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| DONATION REQUEST (WAJIB LOGIN)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/donation-requests', [DonationRequestController::class, 'create']);
    Route::post('/donation-requests/{id}/respond', [DonationRequestController::class, 'respond']);
    Route::get('/donation-requests/{id}', [DonationRequestController::class, 'show']);
    Route::get('/donation-requests', [DonationRequestController::class, 'index']);
    
    // Real-time tracking endpoints
    Route::put('/donation-requests/{id}/location', [DonationRequestController::class, 'updateDonorLocation']);
    Route::put('/donation-requests/{id}/status', [DonationRequestController::class, 'updateStatus']);
    Route::get('/donation-requests/{id}/tracking', [DonationRequestController::class, 'getTrackingData']);
    Route::put('/donation-requests/{id}/complete', [DonationRequestController::class, 'complete']);
    
    // FCM Token update
    Route::post('/fcm-token', [AuthController::class, 'updateFcmToken']);
    
    // User location
    Route::post('/user-location', [DonorController::class, 'saveLocation']);
});

/*
|--------------------------------------------------------------------------
| AUTH
|--------------------------------------------------------------------------
*/
Route::post('/register', [AuthController::class, 'registerApi']);
Route::post('/login', [AuthController::class, 'loginApi']);
Route::get('/users/{id}', [AuthController::class, 'getProfileApi']);
Route::put('/users/{id}', [AuthController::class, 'updateProfileApi']);
Route::get('/users', [AuthController::class, 'getAllUsers']);

/*
|--------------------------------------------------------------------------
| DATA
|--------------------------------------------------------------------------
*/
Route::get('/stokdarah', [StokDarahApiController::class, 'index']);
Route::get('/event', [EventApiController::class, 'index']);
Route::get('/lokasi-donor', [LokasiDonorController::class, 'index']);
Route::get('/donors/nearby', [DonorController::class, 'nearby']);

/*
|--------------------------------------------------------------------------
| GRAPH / MAP
|--------------------------------------------------------------------------
*/
Route::get('/graph/area', [GraphController::class, 'area']);
Route::get('/route/{start}/{end}', [GraphController::class, 'route']);
Route::get('/route-by-coordinates', [GraphController::class, 'routeByCoordinates']);
Route::get('/route-alternatives', [GraphController::class, 'routeAlternatives']);
Route::get('/nearest-road-node', [GraphController::class, 'nearestRoadNode']);
Route::get('/graph/debug-route', [GraphController::class, 'debugRoute']);
Route::get('/search-locations', [LocationSearchController::class, 'search']);
Route::get('/road-names', [LocationSearchController::class, 'search']);

/*
|--------------------------------------------------------------------------
| ADMIN
|--------------------------------------------------------------------------
*/
Route::post('/admin/import-map', [AdminImportController::class, 'importMap']);
