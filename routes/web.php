<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GeminiChatController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\AnonymousModeController;
use App\Http\Controllers\ExportDataController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureCeritaKitaAccount;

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
Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
// Dikerjakan oleh: Asha
Route::middleware(['auth', EnsureCeritaKitaAccount::class])->group(function () {
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');
    Route::get('/anonymous-mode', [AnonymousModeController::class, 'status'])->name('anonymous-mode');
    Route::get('/anonymous-mode/data', [AnonymousModeController::class, 'data'])->name('anonymous-mode.data');
    Route::post('/anonymous-mode', [AnonymousModeController::class, 'activate'])->name('anonymous-mode.activate');
    Route::get('/ekspor-data', [ExportDataController::class, 'index'])->name('ekspor-data');
    Route::post('/ekspor-data', [ExportDataController::class, 'prosesEkspor'])->name('ekspor-data.process');
    Route::get('/ekspor-data/download', [ExportDataController::class, 'downloadFile'])->name('ekspor-data.download');

    Route::get('/sessions', [SessionController::class, 'index'])->name('sesi-saya');
    Route::get('/sessions/{id}', [SessionController::class, 'show'])->whereNumber('id')->name('sesi-saya.show');
    Route::get('/sessions/{id}/reschedule', [SessionController::class, 'editReschedule'])->whereNumber('id')->name('sesi-saya.edit-reschedule');
    Route::post('/sessions/{id}/reschedule/hold', [SessionController::class, 'holdRescheduleSlot'])->whereNumber('id')->name('sesi-saya.hold-slot');
    Route::patch('/sessions/{id}/reschedule', [SessionController::class, 'reschedule'])->whereNumber('id')->name('sesi-saya.reschedule');
    Route::patch('/sessions/{id}/cancel', [SessionController::class, 'cancel'])->whereNumber('id')->name('sesi-saya.cancel');
    Route::get('/sessions/{id}/reviews/create', [ReviewController::class, 'create'])->whereNumber('id')->name('sesi-saya.reviews.create');
    Route::post('/sessions/{id}/reviews', [ReviewController::class, 'store'])->whereNumber('id')->name('sesi-saya.reviews.store');

    Route::get('/sesi-saya', [SessionController::class, 'index']);
    Route::get('/sesi-saya/{id}', [SessionController::class, 'show'])->whereNumber('id');
});

Route::post(
    '/chat/curhat/send',
    [GeminiChatController::class, 'send']
)
    ->middleware('throttle:10,1')
    ->name('chat.send');
