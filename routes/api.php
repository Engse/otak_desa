<?php

use App\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Staff\NewsAiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API internal (prefix /api) - stateless, JSON, dengan rate limit.
|--------------------------------------------------------------------------
| Data yang dikembalikan hanya data PUBLIK/agregat. POST /api/ai-chat berada
| di routes/web.php (memakai sesi agar cakupan dokumen mengikuti login).
*/

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/news', [ApiController::class, 'news']);
    Route::get('/documents', [ApiController::class, 'documents']);
    Route::get('/programs', [ApiController::class, 'programs']);
    Route::get('/statistics', [ApiController::class, 'statistics']);
    Route::get('/service/status', [ApiController::class, 'serviceStatus']);
});

Route::post('/complaints', [ApiController::class, 'storeComplaint'])->middleware('throttle:10,1');

// Butuh login staff (sesi) + izin; memakai grup 'web' sehingga CSRF berlaku.
Route::post('/news/ai-draft', [NewsAiController::class, 'draft'])
    ->middleware(['web', 'staff.auth', 'permission:news.create,news.edit', 'throttle:20,1']);
