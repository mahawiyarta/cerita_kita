<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GeminiChatController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MoodController;

Route::get('/', function () {
    return redirect()->route('login');
})->name('intro');

Route::view('/login', 'login')->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('login.attempt');
Route::post('/login/anonim', [AuthController::class, 'loginAnonymous'])
    ->name('login.anonymous');
// Sementara, sampai dashboard psikolog (UC-9) dibuat
Route::get('/psikolog/dashboard', fn () => 'Dashboard Psikolog')
    ->middleware('auth')
    ->name('psikolog.dashboard');
Route::get('/home', [MoodController::class, 'index'])->name('home');
Route::middleware('auth')->group(function () {
    Route::post('/mood', [MoodController::class, 'store'])
        ->name('mood.store');
    Route::get('/mood/tren', [MoodController::class, 'weeklyTrend'])
        ->name('mood.tren');
});
Route::view('/breathing-space', 'breathing-space')->name('breathing-space');
Route::view('/music', 'music')->name('music');
Route::view('/after-breathing', 'after-breathing')->name('after-breathing');
Route::view('/chat-option', 'chat-option')->name('chat-option');
Route::view('/chat-interface', 'chat-interface')->name('chat-interface');
Route::view('/journal', 'journal')->name('journal');
Route::view('/journal-summary', 'journal-summary')->name('journal-summary');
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