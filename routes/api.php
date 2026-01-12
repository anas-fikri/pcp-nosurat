<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\LetterApiController;
use App\Http\Controllers\API\ChatbotApiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.
|
*/

// Public routes
Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

// Chatbot API (public, no auth)
Route::prefix('chatbot')->group(function () {
    Route::post('/chat', [ChatbotApiController::class, 'chat']);
    Route::get('/suggestions', [ChatbotApiController::class, 'suggestions']);
});

// Protected API routes
Route::middleware('auth:sanctum')->group(function () {
    
    // Current user
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    
    // Letters API
    Route::prefix('letters')->name('api.letters.')->group(function () {
        Route::get('/', [LetterApiController::class, 'index'])->name('index');
        Route::post('/', [LetterApiController::class, 'store'])->name('store');
        Route::get('/{letter}', [LetterApiController::class, 'show'])->name('show');
        Route::put('/{letter}', [LetterApiController::class, 'update'])->name('update');
        Route::delete('/{letter}', [LetterApiController::class, 'destroy'])->name('destroy');
        Route::post('/preview-number', [LetterApiController::class, 'previewNumber'])->name('preview-number');
    });
    
    // Dropdown data
    Route::get('/letter-types', [LetterApiController::class, 'getLetterTypes'])->name('api.letter-types');
    Route::get('/departments', [LetterApiController::class, 'getDepartments'])->name('api.departments');
});
