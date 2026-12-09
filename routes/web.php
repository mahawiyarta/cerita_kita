<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GeminiChatController;
use App\Http\Controllers\PsychologistController;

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

Route::view('/breathing-space', 'breathing-space')
    ->name('breathing-space');

Route::view('/music', 'music')
    ->name('music');

Route::view('/after-breathing', 'after-breathing')
    ->name('after-breathing');

Route::view('/chat-option', 'chat-option')
    ->name('chat-option');

Route::view('/chat-interface', 'chat-interface')
    ->name('chat-interface');

Route::post('/chat/curhat/send', [GeminiChatController::class, 'send'])
    ->middleware('throttle:10,1')
    ->name('chat.send');

Route::view('/journal', 'journal')
    ->name('journal');

Route::view('/journal-summary', 'journal-summary')
    ->name('journal-summary');

Route::view('/decision', 'decision')
    ->name('decision');

Route::view('/decision-summary', 'decision-summary')
    ->name('decision-summary');

Route::view('/action-plan', 'action-plan')
    ->name('action-plan');

Route::view('/psikolog/dashboard', 'psikolog-dashboard')
    ->middleware('role:psikolog')
    ->name('psikolog.dashboard');

Route::view('/psikolog/kelola-jadwal', 'kelola-jadwal')
    ->middleware('role:psikolog')
    ->name('psikolog.kelola-jadwal');

Route::view('/psikolog', 'psikolog')
    ->middleware('role:mahasiswa')
    ->name('psikolog');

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