<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\TranslationController;

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('translations', TranslationController::class);
    Route::get('export', [TranslationController::class, 'export']);
});

// For testing purposes, adding a public route to generate a token
Route::post('/login', function (Request $request) {
    $user = \App\Models\User::firstOrCreate(
        ['email' => 'test@example.com'],
        ['name' => 'Test User', 'password' => bcrypt('password')]
    );
    return response()->json(['token' => $user->createToken('test-token')->plainTextToken]);
})->name('login');
