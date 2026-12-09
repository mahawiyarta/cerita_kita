@extends('layouts.app')
@section('title', 'Dashboard Psikolog - CeritaKita')
@push('styles')
    @vite('resources/css/pages/psikolog-dashboard.css')
@endpush
@section('content')

@php
    $psikolog = [
        'nama' => 'Rizky Amalia, M.Psi.',
        'foto' => 'images/psikolog1.png',
        'jumlah_sesi' => 3,
        'booking_baru' => 2,
        'rating' => '4.9',
    ];
    $menus = [
        [
            'nama' => 'Kelola Jadwal',
            'deskripsi' => 'Atur jadwal praktik Anda.',
            'ikon' => 'calendar',
            'route' => 'psikolog.kelola-jadwal',
        ],
        [
            'nama' => 'Daftar Sesi',
            'deskripsi' => 'Lihat sesi konsultasi.',
            'ikon' => 'sessions',
            'route' => 'psikolog.daftar-sesi',
        ],
        [
            'nama' => 'Kelola Booking',
            'deskripsi' => 'Kelola permintaan konsultasi.',
            'ikon' => 'booking',
            'route' => 'psikolog.kelola-booking',
        ],
        [
            'nama' => 'Catatan Konsultasi',
            'deskripsi' => 'Kelola hasil konsultasi.',
            'ikon' => 'notes',
            'route' => 'psikolog.catatan-konsultasi',
        ],
        [
            'nama' => 'Rating & Ulasan',
            'deskripsi' => 'Lihat umpan balik mahasiswa.',
            'ikon' => 'rating',
            'route' => 'psikolog.rating-ulasan',
        ],
        [
            'nama' => 'Profil Praktik',
            'deskripsi' => 'Kelola informasi praktik.',
            'ikon' => 'profile',
            'route' => 'psikolog.profil-praktik',
        ],
    ];
@endphp

<section class="psych-dashboard-page">
    <div class="psych-dashboard-container">
        <header class="psych-dashboard-header">
            <div class="psych-dashboard-brand">
                CeritaKita
            </div>
            <div class="psych-dashboard-header-divider"></div>
            <div class="psych-dashboard-welcome">
                <div>
                    <p class="psych-welcome-label">
                        Selamat datang,
                    </p>
                    <h1 class="psych-dashboard-name">
                        {{ $psikolog['nama'] }}
                    </h1>
                    <p class="psych-dashboard-subtitle">
                        Ruang Praktik Psikolog
                    </p>
                </div>
                <img
                    src="{{ asset($psikolog['foto']) }}"
                    alt="Foto profil psikolog"
                    class="psych-dashboard-avatar"
                >
            </div>
        </header>
        <main class="psych-dashboard-content">
            <section class="psych-dashboard-section">
                <h2 class="psych-section-title">
                    Ringkasan Hari Ini
                </h2>
                <div class="psych-stats-grid">
                    <article class="psych-stat-card">
                        <strong>
                            {{ $psikolog['jumlah_sesi'] }}
                        </strong>
                        <span>Sesi hari ini</span>
                    </article>
                    <article class="psych-stat-card">
                        <strong>
                            {{ $psikolog['booking_baru'] }}
                        </strong>
                        <span>Booking baru</span>
                    </article>
                    <article class="psych-stat-card">
                        <strong>
                            {{ $psikolog['rating'] }}
                        </strong>
                        <span>Rating</span>
                    </article>
                </div>
            </section>
            <section class="psych-dashboard-section">
                <h2 class="psych-section-title">
                    Menu Praktik
                </h2>
                <div class="psych-menu-grid">
                    @foreach ($menus as $menu)
                        <a
                            class="psych-menu-card"
                            @if (\Illuminate\Support\Facades\Route::has($menu['route']))
                                href="{{ route($menu['route']) }}"
                            @else
                                aria-disabled="true"
                            @endif
                        >
                            <div class="psych-menu-icon">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    @switch($menu['ikon'])
                                        @case('calendar')
                                            <rect x="3" y="5" width="18" height="16" rx="2"/>
                                            <path d="M16 3v4M8 3v4M3 10h18"/>
                                            @break
                                        @case('sessions')
                                            <rect x="5" y="4" width="14" height="17" rx="2"/>
                                            <path d="M9 4V2h6v2M9 10h6M9 14h6M9 18h4"/>
                                            @break
                                        @case('booking')
                                            <rect x="3" y="5" width="18" height="16" rx="2"/>
                                            <path d="M8 3v4M16 3v4M3 10h18M8 15l3 3 5-5"/>
                                            @break
                                        @case('notes')
                                            <path d="M12 20H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h10"/>
                                            <path d="m17 8 3 3M11 17l1-4 7-7 3 3-7 7-4 1Z"/>
                                            @break
                                        @case('rating')
                                            <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/>
                                            @break
                                        @case('profile')
                                            <circle cx="12" cy="8" r="4"/>
                                            <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                                            @break
                                    @endswitch
                                </svg>
                            </div>
                            <h3>{{ $menu['nama'] }}</h3>
                            <p>{{ $menu['deskripsi'] }}</p>
                        </a>
                    @endforeach
                </div>
            </section>
            <form
                method="POST"
                action="{{ route('logout') }}"
                class="logout-form"
            >
                @csrf
                <button type="submit" class="logout-button">
                    Keluar
                </button>
            </form>
        </main>
    </div>
</section>

@endsection