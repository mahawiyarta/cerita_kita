<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GeminiChatController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\RefleksiHarianController;

Route::get('/', function () {
    return redirect()->route('login');
})->name('intro');

Route::view('/login', 'login')->name('login');
Route::view('/home', 'home')->name('home');
Route::view('/breathing-space', 'breathing-space')->name('breathing-space');
Route::view('/music', 'music')->name('music');
Route::view('/after-breathing', 'after-breathing')->name('after-breathing');
Route::view('/chat-option', 'chat-option')->name('chat-option');
Route::view('/chat-interface', 'chat-interface')->name('chat-interface');
// Dikerjakan oleh: fachry2005 (UC 4.1 Jurnal dan Refleksi)
Route::middleware('auth')->group(function () {
    Route::get('/journal', [JurnalController::class, 'index'])
        ->name('journal');
    Route::post('/journal', [JurnalController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('journal.store');
    Route::post('/journal/draft', [JurnalController::class, 'saveDraft'])
        ->middleware('throttle:120,1')
        ->name('journal.draft');
});
// Dikerjakan oleh: fachry2005 (UC 4.2 Refleksi Harian)
Route::middleware('auth')->group(function () {
    Route::get('/journal-summary', [RefleksiHarianController::class, 'index'])
        ->name('journal-summary');
});
Route::view('/decision', 'decision')->name('decision');
Route::view('/decision-summary', 'decision-summary')->name('decision-summary');
Route::view('/action-plan', 'action-plan')->name('action-plan');
Route::view('/psikolog', 'psikolog')->name('psikolog');
Route::view('/profile', 'profile')->name('profile');

Route::post(
    '/chat/curhat/send',
    [GeminiChatController::class, 'send']
)
    ->middleware('throttle:10,1')
    ->name('chat.send');