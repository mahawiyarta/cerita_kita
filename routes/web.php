
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DecisionsController;
use App\Http\Controllers\GeminiChatController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\RefleksiHarianController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\PaymentController;
use Illuminate\Http\Request;

// =====================================================
// INTRO
// =====================================================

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

// =====================================================
// UC-4 DAN UC-5.1
// AUTENTIKASI WAJIB
// =====================================================

Route::middleware('auth')->group(function () {

    // =================================================
    // UC-4.1 JURNAL
    // =================================================

    Route::get('/journal', [
        JurnalController::class,
        'index'
    ])->name('journal');

    Route::post('/journal', [
        JurnalController::class,
        'simpanJurnal'
    ])
        ->middleware('throttle:20,1')
        ->name('journal.store');

    Route::post('/journal/draft', [
        JurnalController::class,
        'simpanDraft'
    ])
        ->middleware('throttle:120,1')
        ->name('journal.draft');


    // =================================================
    // UC-4.2 REFLEKSI HARIAN
    // =================================================

    Route::get('/refleksi-harian', [
        RefleksiHarianController::class,
        'loadKategoriPertanyaan'
    ])->name('refleksi.form');

    Route::post('/refleksi-harian', [
        RefleksiHarianController::class,
        'simpanRefleksi'
    ])
        ->middleware('throttle:20,1')
        ->name('refleksi.simpan');

    Route::get('/refleksi-harian/konfirmasi', [
        RefleksiHarianController::class,
        'tampilkanHalamanKonfirmasi'
    ])->name('refleksi.konfirmasi');

    Route::get('/refleksi-harian/rangkasan', [
        RefleksiHarianController::class,
        'tampilkanHalamanRangkasan'
    ])->name('refleksi.rangkasan');

    // Ringkasan jurnal
    Route::get('/journal-summary', [
        RefleksiHarianController::class,
        'index'
    ])->name('journal-summary');


    // =================================================
    // UC-5.1 DECISION & CRISIS SUPPORT
    // =================================================

    // Halaman pilih kategori
    Route::view('/decision', 'decision')
        ->name('decision');

    // Membuat sesi Decision Support
    Route::post('/decisions', [
        DecisionsController::class,
        'startSession'
    ])
        ->middleware('throttle:20,1')
        ->name('decisions.start');

    // Form Timbang Keputusan
    Route::get('/decision-summary', [
        DecisionsController::class,
        'tampilkanFormTimbangKeputusan'
    ])->name('decision-summary');

    // Menyimpan opsi pertimbangan.
    Route::post('/decision-summary', [
        DecisionsController::class,
        'saveOptions'
    ])
        ->whereNumber('id')
        ->middleware('throttle:20,1')
        ->name('decisions.options');


    // =================================================
    // LOGOUT
    // =================================================

    Route::post('/logout', [
        AuthController::class,
        'destroy'
    ])->name('logout');

});

// =====================================================
// HALAMAN LAINNYA
// =====================================================

Route::get('/action-plan', [
    DecisionsController::class,
    'tampilkanRencanaTindakan'
])->name('action-plan');

Route::view('/psikolog', 'psikolog')
    ->name('psikolog');

Route::view('/profile', 'profile')
    ->name('profile');

// =====================================================
// DETAIL PSIKOLOG
// Dipertahankan dari branch main
// =====================================================

Route::get('/psikolog/{id}', function ($id) {

    $psychologists = [

        1 => [
            'name' => 'Rizky Amalia, M.Psi',
            'image' => 'images/psikolog1.png',
            'rating' => '4.9',
            'reviews' => 120,
            'specialty' => 'Anxiety & Academic Stress',
            'experience' => 6,
            'language' => 'Indonesia',
            'sessions' => '424+',
            'specializations' => [
                'Kecemasan',
                'Stres',
                'Burnout',
                'Self-esteem',
                'Overthinking',
                'Mood',
            ],
            'about' => 'Saya percaya setiap cerita berharga dan setiap langkah kecil berarti. Saya siap mendampingi kamu dengan empati dan ruang yang aman.',
            'method' => 'CBT, Personal-Centered',
            'location' => 'Surabaya',
            'session_type' => 'Offline',
        ],

        2 => [
            'name' => 'Dr. Aris Setiawan',
            'image' => 'icons/psikolog3.svg',
            'rating' => '4.8',
            'reviews' => 98,
            'specialty' => 'Trauma & Self-Love',
            'experience' => 8,
            'language' => 'Indonesia',
            'sessions' => '350+',
            'specializations' => [
                'Trauma',
                'Self-love',
                'Kecemasan',
                'Stres',
                'Self-esteem',
                'Mood',
            ],
            'about' => 'Saya siap mendampingi kamu dalam memahami pengalaman, mengenali emosi, dan membangun hubungan yang lebih baik dengan diri sendiri.',
            'method' => 'CBT, Mindfulness',
            'location' => 'Surabaya',
            'session_type' => 'Online',
        ],

        3 => [
            'name' => 'Nina Safitri, M.Psi',
            'image' => 'icons/psikolog3.svg',
            'rating' => '5.0',
            'reviews' => 85,
            'specialty' => 'Relationship & Burnout',
            'experience' => 5,
            'language' => 'Indonesia',
            'sessions' => '280+',
            'specializations' => [
                'Relationship',
                'Burnout',
                'Stres',
                'Kecemasan',
                'Overthinking',
                'Mood',
            ],
            'about' => 'Saya ingin menyediakan ruang yang nyaman bagi kamu untuk bercerita, memahami perasaan, dan menemukan langkah yang sesuai dengan kebutuhanmu.',
            'method' => 'CBT, Person-Centered',
            'location' => 'Surabaya',
            'session_type' => 'Hybrid',
        ],

    ];

    abort_unless(isset($psychologists[$id]), 404);

    return view('psikolog-detail', [
        'psychologist' => $psychologists[$id],
        'psychologistId' => $id,
    ]);

})->whereNumber('id')->name('psikolog-detail');


// =====================================================
// GEMINI CHAT
// =====================================================

Route::post('/chat/curhat/send', [
    GeminiChatController::class,
    'send'
])
    ->middleware('throttle:10,1')
    ->name('chat.send');

// =====================================================
// UC-6.3 MEMESAN SESI KONSULTASI
// =====================================================

Route::middleware('auth')->group(function () {

    Route::post('/bookings',
        [BookingController::class, 'store']
    )->name('uc6.booking.store');

    Route::get('/bookings/{id}/success',
        [BookingController::class, 'success']
    )->name('uc6.booking.success');

});

// =====================================================
// UC-6.4 MEMILIH JADWAL SESI
// =====================================================

Route::get('/psychologists/{id}/schedule', [
    ScheduleController::class, 'index'
])->middleware('auth')->name('uc6.schedule.index');

// =====================================================
// UC-6.5 MELAKUKAN PEMBAYARAN
// =====================================================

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