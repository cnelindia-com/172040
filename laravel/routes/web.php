<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\AdminController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// Google Auth Routes
Route::get('/auth/google', [GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);

// Test Mail Route
Route::get('/test-mail', function () {
    try {
        Mail::raw('Laravel SMTP is working!', function ($message) {
            $message->to('devesh.yadav@cnel.in')
                    ->subject('Laravel SMTP Test')
                    ->from(config('mail.from.address'), config('mail.from.name'));
        });
        return "Mail Sent Successfully";
    } catch (\Exception $e) {
        return "Mail Error: " . $e->getMessage();
    }
});

// Admin Routes
Route::prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::delete('/user/{id}', [AdminController::class, 'deleteUser'])->name('admin.deleteUser');
    Route::post('/user/{id}/suspend', [AdminController::class, 'suspendUser'])->name('admin.suspendUser');
    Route::get('/search', [AdminController::class, 'searchUsers'])->name('admin.searchUsers');
});