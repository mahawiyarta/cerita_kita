<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GeminiChatController;
use App\Http\Controllers\PsychologistController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\PaymentController;
use Illuminate\Http\Request;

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

Route::post(
    '/chat/curhat/send',
    [GeminiChatController::class, 'send']
)
    ->middleware('throttle:10,1')
    ->name('chat.send');

// UC-6.1 Mencari Psikolog
Route::get('/psikolog/data',
    [PsychologistController::class, 'index']
);

// UC-6.2 Detail Psikolog
Route::get('/psikolog/detail/{id}',
    [PsychologistController::class, 'show']
);

// UC-6.3 Memesan Sesi Konsultasi

Route::middleware('auth')->group(function () {

    Route::post('/bookings',
        [BookingController::class, 'store']
    )->name('uc6.booking.store');

    Route::get('/bookings/{id}/success',
        [BookingController::class, 'success']
    )->name('uc6.booking.success');

});

// UC-6.4 Memilih Jadwal Sesi

Route::get('/psychologists/{id}/schedule', [
    ScheduleController::class, 'index'
])->middleware('auth')->name('uc6.schedule.index');


// UC-6.5 Melakukan Pembayaran

Route::middleware('auth')->group(function () {

    Route::get('/bookings/{id}/payment',
        [PaymentController::class, 'summary']
    )->name('uc6.payment.summary');

    Route::post('/bookings/{id}/payments',
        function (Request $request, $id,
                  PaymentController $controller) {
            return $controller->pay(
                $id,
                $request->input('metode')
            );
        }
    )->name('uc6.payment.pay');

    Route::post('/payments/callback',
        function (Request $request,
                  PaymentController $controller) {
            return $controller->handleCallback(
                $request->only(['gateway_ref', 'status'])
            );
        }
    )->name('uc6.payment.callback');

});