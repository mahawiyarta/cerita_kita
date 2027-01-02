<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BreathingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\GeminiChatController;
use App\Http\Controllers\MusicController;
use App\Http\Controllers\MusikRelaksasiController;
use App\Http\Controllers\PsychologistController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::view('/login', 'login')->name('login');

Route::post('/login', [AuthController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('login.store');

Route::post('/login/anonymous', [AuthController::class, 'anonymous'])
    ->name('login.anonymous');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

Route::view('/home', 'home')
    ->middleware('role:mahasiswa')
    ->name('home');

Route::view('/profile', 'profile')
    ->middleware('role:mahasiswa')
    ->name('profile');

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

Route::post(
    '/chat/curhat/send',
    [GeminiChatController::class, 'send']
)
    ->middleware('throttle:10,1')
    ->name('chat.send');

Route::view('/journal', 'journal')->name('journal');

Route::view('/journal-summary', 'journal-summary')->name('journal-summary');

Route::view('/decision', 'decision')->name('decision');

Route::view('/decision-summary', 'decision-summary')->name('decision-summary');

Route::view('/action-plan', 'action-plan')->name('action-plan');

Route::view('/psikolog/dashboard', 'psikolog-dashboard')
    ->middleware('role:psikolog')
    ->name('psikolog.dashboard');

Route::view('/psikolog/kelola-jadwal', 'kelola-jadwal')
    ->middleware('role:psikolog')
    ->name('psikolog.kelola-jadwal');

Route::get('/psikolog', [
    PsychologistController::class,
    'indexPage'])
    ->middleware('role:mahasiswa')
    ->name('psikolog');

Route::get('/psikolog/{id}', [
    PsychologistController::class,
    'showPage'])
    ->whereNumber('id')
    ->middleware('role:mahasiswa')
    ->name('psikolog-detail');

Route::get('/psikolog/data', [
    PsychologistController::class,
    'index'])
    ->middleware('role:mahasiswa')
    ->name('psikolog.data');

Route::get('/psikolog/{psikologId}/data', [
    PsychologistController::class,
    'show'])
    ->whereNumber('psikologId')
    ->middleware('role:mahasiswa')
    ->name('psikolog.detail.data');
