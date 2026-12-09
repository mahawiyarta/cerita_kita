<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GeminiChatController;

Route::get('/', function () {
    return view('login');
})->name('login');

Route::get('/home', function () {
    return view('home');
})->middleware('role:mahasiswa')->name('home');

Route::get('/psikolog/dashboard', function () {
    return view('psikolog-dashboard');
})->middleware('role:psikolog')->name('psikolog.dashboard');

Route::get('/psikolog/kelola-jadwal', function () {
    return view('kelola-jadwal');
})->middleware('role:psikolog')->name('psikolog.kelola-jadwal');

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
Route::view('/profile', 'profile')->middleware('role:mahasiswa')->name('profile');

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

Route::post('/login', [AuthController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('login.store');

Route::post('/login/anonymous', [AuthController::class, 'anonymous'])
    ->name('login.anonymous');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

Route::post(
    '/chat/curhat/send',
    [GeminiChatController::class, 'send']
)
    ->middleware('throttle:10,1')
    ->name('chat.send');