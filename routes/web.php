<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GeminiChatController;
use App\Http\Controllers\SessionController;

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
Route::view('/journal', 'journal')->name('journal');
Route::view('/journal-summary', 'journal-summary')->name('journal-summary');
Route::view('/decision', 'decision')->name('decision');
Route::view('/decision-summary', 'decision-summary')->name('decision-summary');
Route::view('/action-plan', 'action-plan')->name('action-plan');
Route::view('/psikolog', 'psikolog')->name('psikolog');
Route::view('/profile', 'profile')->name('profile');
Route::get('/sesi-saya', [SessionController::class, 'index'])->name('sesi-saya');
Route::get('/sesi-saya/{id}', [SessionController::class, 'show'])
    ->whereNumber('id')
    ->name('sesi-saya.show');
Route::post(
    '/chat/curhat/send',
    [GeminiChatController::class, 'send']
)
    ->middleware('throttle:10,1')
    ->name('chat.send');