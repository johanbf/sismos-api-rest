<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthenticationController;
use App\Http\Controllers\Api\IpController;
use App\Http\Controllers\Api\EarthquakeController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\UserActivityController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });

// Rutas de autenticación

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthenticationController::class, 'register']);
    Route::post('login', [AuthenticationController::class, 'login']);
    Route::post('validate-token', [AuthenticationController::class, 'validateToken']);
    
    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthenticationController::class, 'logout']);
        Route::get('me', [AuthenticationController::class, 'me']);
        Route::post('refresh', [AuthenticationController::class, 'refresh']);
    });
});

// Rutas de IP
Route::prefix('ip')->group(function () {
    Route::get('public', [IpController::class, 'getPublicIp']);
    // Route::get('public-local', [IpController::class, 'getPublicIpLocal']);
    Route::get('local', [IpController::class, 'getLocalIp']);
    // Route::get('client', [IpController::class, 'getClientIp']);
    // Route::get('all', [IpController::class, 'getAllIps']);
    // Route::get('server-info', [IpController::class, 'getServerInfo']);
});

// Rutas de Sismos
Route::prefix('earthquakes')->group(function () {
    Route::get('', [EarthquakeController::class, 'getEarthquakes']);
    // Route::get('by-date-range', [EarthquakeController::class, 'getEarthquakesByDateRange']);
    // Route::get('by-magnitude', [EarthquakeController::class, 'getEarthquakesByMagnitude']);
    // Route::get('by-department', [EarthquakeController::class, 'getEarthquakesByDepartment']);
    // Route::get('recent', [EarthquakeController::class, 'getRecentEarthquakes']);
    // Route::get('statistics', [EarthquakeController::class, 'getEarthquakeStatistics']);
});

// Rutas de Departamentos
Route::prefix('departments')->group(function () {
    // Route::get('', [DepartmentController::class, 'index']);
    Route::get('all', [DepartmentController::class, 'all']);
    // Route::get('statistics', [DepartmentController::class, 'statistics']);
    Route::get('search', [DepartmentController::class, 'search']);
    // Route::get('by-population', [DepartmentController::class, 'getByPopulation']);
    // Route::get('by-area', [DepartmentController::class, 'getByArea']);
    // Route::get('by-region/{region}', [DepartmentController::class, 'getByRegion']);
    // Route::get('code/{code}', [DepartmentController::class, 'getByCode']);
    // Route::get('{id}', [DepartmentController::class, 'show']);
});

// Rutas de Actividades de Usuario (requieren autenticación)
Route::prefix('user-activities')->middleware('auth:api')->group(function () {
    Route::post('', [UserActivityController::class, 'store']);
    Route::get('', [UserActivityController::class, 'index']);
    Route::get('statistics', [UserActivityController::class, 'statistics']);
    Route::get('by-ip', [UserActivityController::class, 'getByIp']);
});
