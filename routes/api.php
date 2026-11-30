<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
});

Route::middleware('throttle:password-reset')->group(function () {
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/forgot-password/create', [AuthController::class, 'createResetPasswordMail']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

Route::get('/reset-password/verify', [AuthController::class, 'verifyResetToken']);

Route::middleware('jwt.auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::get('/stats', [AuthController::class, 'stats']);
});

Route::get('/hello', function () {
    return response()->json(['message' => 'Hello World']);
});

Route::post('/test-email', function (Illuminate\Http\Request $request) {
    $request->validate(['email' => 'required|email']);
    
    \App\Jobs\SendEmailJob::dispatch(
        $request->email,
        'Test Email from Laravel (Queued)',
        'Test email from Laravel via Mailtrap (processed by queue worker)!',
        'hello@example.com',
        'Laravel App'
    );
    
    return response()->json(['message' => 'Test email queued for ' . $request->email]);
});