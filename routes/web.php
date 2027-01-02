<?php

use App\Http\Controllers\BreathingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\GeminiChatController;
use App\Http\Controllers\MusicController;
use App\Http\Controllers\MusikRelaksasiController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
})->name('intro');

Route::view('/login', 'login')->name('login');
Route::view('/home', 'home')->name('home');
Route::get('/breathing-space', [BreathingController::class, 'showBreathingSpace'])
    ->name('breathing-space');
Route::post('/breathing-space/next', [BreathingController::class, 'nextStep'])
    ->name('breathing-space.next');
Route::post('/breathing-space/finish', [BreathingController::class, 'finishExercise'])
    ->name('breathing-space.finish');
Route::get('/music', [MusicController::class, 'index'])->name('music');
Route::get('/after-breathing', function (Request $request): View {
    return view('after-breathing', [
        'duration' => $request->session()->get('breathing_last_duration'),
        'status' => $request->session()->get('breathing_last_status'),
    ]);
})->name('after-breathing');
Route::get('/music-relaksasi', [MusikRelaksasiController::class, 'index'])
    ->name('music-relaksasi.index');
Route::get('/music-relaksasi/{music}', [MusikRelaksasiController::class, 'show'])
    ->name('music-relaksasi.show');
Route::post('/music-relaksasi/play', [MusikRelaksasiController::class, 'playMusic'])
    ->name('music-relaksasi.play');
Route::post('/music-relaksasi/control', [MusikRelaksasiController::class, 'control'])
    ->name('music-relaksasi.control');
Route::post('/music-relaksasi/finish', [MusikRelaksasiController::class, 'finish'])
    ->name('music-relaksasi.finish');
Route::get('/chat-option', [ChatController::class, 'showModes'])
    ->name('chat-option');
Route::get('/chat-interface', [ChatController::class, 'showConversation'])
    ->name('chat-interface');
Route::post('/chat/conversations', [ChatController::class, 'createConversation'])
    ->name('chat.conversations.store');
Route::get('/chat/conversations/resume', [ChatController::class, 'resumeConversation'])
    ->name('chat.conversations.resume');
Route::get('/chat/conversations/{conversation}/greeting', [ChatController::class, 'greeting'])
    ->name('chat.conversations.greeting');
Route::post(
    '/chat/conversations/{conversation}/messages',
    [ChatController::class, 'sendMessage'],
)
    ->middleware('throttle:10,1')
    ->name('chat.conversations.messages');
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
