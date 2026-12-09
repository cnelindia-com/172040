<?php

use App\Http\Controllers\AdminController;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PasswordController;

use App\Http\Controllers\Api\CountryController;

use App\Http\Controllers\Api\CityController;

use App\Http\Controllers\Api\ImageController;
use Laravel\Socialite\Contracts\Factory;
use App\Http\Controllers\Auth\GoogleAuthController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function() {
    return 'Welcome to Laravel!';
});

Route::get('/test-api', function () {
    die('API WORKS');
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/googlelogin', [AuthController::class, 'googlelogin']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/auth/google', [GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
Route::get('/googleset', [AuthController::class, 'googleRedirect']);
Route::get('/google/callback', [AuthController::class, 'googleCallback']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/upload-profile-image', [AuthController::class, 'uploadProfileImage']);
    Route::get('/profile-image', [AuthController::class, 'getProfileImage']);
    Route::delete('/delete-profile-image', [AuthController::class, 'deleteProfileImage']);
    Route::put('/update-profile', [AuthController::class, 'updateProfile']);
});

Route::get('/countries', [CountryController::class, 'index']);
Route::get('/countries/{id}', [CountryController::class, 'show']);

Route::post('/cities', [CityController::class, 'store']);
Route::post('/cities/cordinates', [CityController::class, 'getCoordinates']);
Route::get('/city-suggest', [CityController::class, 'suggest']);
Route::post('/detect-location', [CityController::class, 'getCurrentLatLng']);

Route::get('/user-images', [ImageController::class, 'getUserImages']);
Route::get('/images', [ImageController::class, 'index']);
Route::get('/images/{id}', [ImageController::class, 'show']);
Route::post('/images/delete', [ImageController::class, 'deleteByImageId']);
Route::get('/imagegroupedbylocation', [ImageController::class, 'groupedByLocation']);
Route::get('images/grouped-by-rounded-location', [ImageController::class, 'groupedByRoundedLocation']);
Route::get('images/location', [ImageController::class, 'imagesAtLocation']);
Route::post('/upload-unknown', [ImageController::class, 'uploadunknown']);
Route::get('/images/location/near', [ImageController::class, 'nearLocation']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/upload-images', [ImageController::class, 'upload']);
    Route::put('/images/{id}/location', [ImageController::class, 'updateLocation']);
    Route::get('/images/status/pending', [ImageController::class, 'pendingImages']);
    Route::get('/images/approved', [ImageController::class, 'approvedImages']);
    Route::get('/images/rejected', [ImageController::class, 'rejectedImages']);
    Route::post('/images/{id}/approve', [ImageController::class, 'approve']);
    Route::post('/images/{id}/reject', [ImageController::class, 'reject']);
});

Route::get('/images/status/{status}', [ImageController::class, 'imagesByStatus']);

Route::middleware('auth:sanctum')->get('/profile', [AuthController::class, 'profile']);
Route::middleware('auth:sanctum')->get('/users', [AuthController::class, 'users']);
Route::middleware('auth:sanctum')->get('/users/{id}', [AuthController::class, 'userDetails']);

Route::post('/admin/images/{id}/update-location', [ImageController::class, 'updateLocation']);
Route::post('/check-google-username', [AuthController::class, 'checkGoogleUsername']);
Route::post('/admin/login', [AuthController::class, 'adminLogin']);

Route::post('/forgot-password', [PasswordController::class, 'forgotPassword']);
Route::post('/reset-password', [PasswordController::class, 'resetPassword']);

Route::middleware(['auth:sanctum', 'is_admin'])->group(function () {
    Route::get('/admin/users', [AuthController::class, 'users']);
    Route::get('/admin/users/{id}', [AuthController::class, 'userDetails']);

    // ── Admin management ──
    Route::get('/admin/admins',                   [AdminController::class, 'admins']);
    Route::post('/admin/admins',                  [AdminController::class, 'storeAdmin']);
    Route::put('/admin/admins/{id}/credentials',  [AdminController::class, 'updateAdminCredentials']);
    Route::delete('/admin/admins/{id}',           [AdminController::class, 'removeAdmin']);
});

// ── Admin Dashboard Routes ──
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/admin/stats',                    [AdminController::class, 'stats']);
    Route::get('/admin/users',                    [AdminController::class, 'users']);
    Route::get('/admin/users/{id}',               [AdminController::class, 'userDetail']);
    Route::get('/admin/users/{id}/images',        [AdminController::class, 'userImages']);
    Route::delete('/admin/users/{id}',            [AdminController::class, 'deleteUser']);
    Route::post('/admin/users/{id}/suspend',      [AdminController::class, 'suspendUser']);
    Route::get('/admin/fraud-signals',            [AdminController::class, 'fraudSignals']);
    Route::get('/admin/uploads',                  [AdminController::class, 'uploads']);
    Route::post('/admin/uploads/{id}/status',     [AdminController::class, 'updateUploadStatus']);
    Route::post('/admin/bulk-upgrade',            [AdminController::class, 'bulkUpgrade']);

    // ── User Activity Log (User Log Immed) ── NEW
    Route::get('/admin/user-activity-log',        [AdminController::class, 'userActivityLog']);
});