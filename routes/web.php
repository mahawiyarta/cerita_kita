<?php

use App\Http\Controllers\BreathingController;
use App\Http\Controllers\GeminiChatController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
})->name('intro');

Route::view('/login', 'login')->name('login');
Route::view('/home', 'home')->name('home');
Route::get('/breathing-space', [BreathingController::class, 'index'])
    ->name('breathing-space');
Route::post('/breathing-space/start', [BreathingController::class, 'start'])
    ->name('breathing-space.start');
Route::post('/breathing-space/finish', [BreathingController::class, 'finish'])
    ->name('breathing-space.finish');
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
