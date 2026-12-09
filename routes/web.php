<?php

use App\Http\Controllers\BreathingController;
use App\Http\Controllers\GeminiChatController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
})->name('intro');

// =====================================================
// AUTENTIKASI
// =====================================================

Route::view('/login', 'login')->name('login');

Route::post('/login', [AuthController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('login.store');

// =====================================================
// HALAMAN UTAMA
// =====================================================

Route::view('/home', 'home')->name('home');
Route::get('/breathing-space', [BreathingController::class, 'index'])
    ->name('breathing-space');
Route::post('/breathing-space/start', [BreathingController::class, 'start'])
    ->name('breathing-space.start');
Route::post('/breathing-space/finish', [BreathingController::class, 'finish'])
    ->name('breathing-space.finish');
Route::view('/music', 'music')->name('music');

Route::view('/after-breathing', 'after-breathing')
    ->name('after-breathing');

Route::view('/chat-option', 'chat-option')
    ->name('chat-option');

Route::view('/chat-interface', 'chat-interface')
    ->name('chat-interface');

// =====================================================
// UC-4 JURNAL DAN REFLEKSI
// =====================================================

Route::middleware('auth')->group(function () {

    // -------------------------------------------------
    // UC-4.1 JURNAL
    // -------------------------------------------------

    Route::get('/journal', [JurnalController::class, 'index'])
        ->name('journal');

    Route::post('/journal', [JurnalController::class, 'simpanJurnal'])
        ->middleware('throttle:20,1')
        ->name('journal.store');

    Route::post('/journal/draft', [JurnalController::class, 'simpanDraft'])
        ->middleware('throttle:120,1')
        ->name('journal.draft');


    // -------------------------------------------------
    // UC-4.2 REFLEKSI HARIAN
    // -------------------------------------------------

    // Menampilkan kategori dan pertanyaan refleksi
    Route::get('/refleksi-harian', [
        RefleksiHarianController::class,
        'loadKategoriPertanyaan'
    ])->name('refleksi.form');

    // Menyimpan jawaban refleksi
    Route::post('/refleksi-harian', [
        RefleksiHarianController::class,
        'simpanRefleksi'
    ])
        ->middleware('throttle:20,1')
        ->name('refleksi.simpan');

    // Menampilkan halaman konfirmasi
    Route::get('/refleksi-harian/konfirmasi', [
        RefleksiHarianController::class,
        'tampilkanHalamanKonfirmasi'
    ])->name('refleksi.konfirmasi');

    // Menampilkan rangkasan refleksi
    Route::get('/refleksi-harian/rangkasan', [
        RefleksiHarianController::class,
        'tampilkanHalamanRangkasan'
    ])->name('refleksi.rangkasan');


    // -------------------------------------------------
    // ROUTE LAMA
    // -------------------------------------------------

    Route::get('/journal-summary', [
        RefleksiHarianController::class,
        'index'
    ])->name('journal-summary');


    // -------------------------------------------------
    // LOGOUT
    // -------------------------------------------------

    Route::post('/logout', [AuthController::class, 'destroy'])
        ->name('logout');

});

// =====================================================
// HALAMAN LAINNYA
// =====================================================

Route::view('/decision', 'decision')->name('decision');

Route::view('/decision-summary', 'decision-summary')
    ->name('decision-summary');

Route::view('/action-plan', 'action-plan')
    ->name('action-plan');

Route::view('/psikolog', 'psikolog')->name('psikolog');

Route::view('/profile', 'profile')->name('profile');

// =====================================================
// GEMINI CHAT
// =====================================================

Route::post('/chat/curhat/send', [
    GeminiChatController::class,
    'send'
])
    ->middleware('throttle:10,1')
    ->name('chat.send');
