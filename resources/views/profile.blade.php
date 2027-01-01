@extends('layouts.app')

@section('title', 'Profil Saya - CeritaKita')

@push('styles')
    @vite('resources/css/pages/profile.css')
@endpush

@section('content')

<section class="profile-page">
    <div class="profile-container">
        <header class="profile-header">
            <h1>Profil Saya</h1>
        </header>
        <main class="profile-content">
            @if (session('success'))<p role="status">{{ session('success') }}</p>@endif
            @foreach ($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
            <section class="profile-card">
                <img
                    src="{{ asset('images/uc-asha/profile-decoration.svg') }}"
                    alt=""
                    class="profile-decoration"
                >
                <div class="profile-card-inner">
                    <div class="profile-avatar {{ $profilePhoto ? 'has-photo' : '' }}">
                        <img
                            src="{{ $profilePhoto ? route('profile.photo') : asset('images/uc-asha/profile-avatar.svg') }}"
                            alt="Foto profil pengguna"
                        >
                    </div>
                    <div class="profile-user-info">
                        <h2 class="profile-user-name">
                            {{ $name }}
                        </h2>
                        <p class="profile-user-email">
                            {{ $email ?? ($anonymous ? 'Identitas disembunyikan' : '') }}
                        </p>
                        @if (! $anonymous)
                            <a href="{{ route('profile.edit') }}" class="profile-edit-button">
                                <img src="{{ asset('images/uc-asha/profile-edit.svg') }}" alt="">
                                <span>Edit Profil</span>
                            </a>
                        @endif
                    </div>
                </div>
            </section>
            <section class="profile-menu-card">
                <h2 class="profile-section-title">
                    Aktivitas Saya
                </h2>
                <div class="profile-menu-list">
                    <a
                        href="{{ route('journal') }}"
                        class="profile-menu-item"
                    >
                        <img
                            src="{{ asset('images/uc-asha/profile-journal.svg') }}"
                            alt=""
                            class="profile-menu-icon"
                        >
                        <span class="profile-menu-label">
                            Jurnal Saya
                        </span>
                        <img
                            src="{{ asset('images/uc-asha/profile-arrow.svg') }}"
                            alt=""
                            class="profile-menu-arrow"
                        >
                    </a>
                    @if (! $anonymous)
                    <a class="profile-menu-item" href="{{ route('profile', ['panel' => 'chat']) }}">
                        <img
                            src="{{ asset('images/uc-asha/profile-history.svg') }}"
                            alt=""
                            class="profile-menu-icon"
                        >
                        <span class="profile-menu-label">
                            Riwayat Chat AI
                        </span>
                        <img
                            src="{{ asset('images/uc-asha/profile-arrow.svg') }}"
                            alt=""
                            class="profile-menu-arrow"
                        >
                    </a>
                    @endif
                    <a
                        href="{{ route('decision') }}"
                        class="profile-menu-item"
                    >
                        <img
                            src="{{ asset('images/uc-asha/profile-decision.svg') }}"
                            alt=""
                            class="profile-menu-icon"
                        >
                        <span class="profile-menu-label">
                            Decision &amp; Crisis<br>
                            Support
                        </span>
                        <img
                            src="{{ asset('images/uc-asha/profile-arrow.svg') }}"
                            alt=""
                            class="profile-menu-arrow"
                        >
                    </a>
                </div>
            </section>
            <section class="profile-menu-card">
                <h2 class="profile-section-title">
                    Konsultasi
                </h2>

                <div class="profile-menu-list">
                    <a class="profile-menu-item" href="{{ route('sesi-saya') }}">
                        <img
                            src="{{ asset('images/uc-asha/profile-sessions.svg') }}"
                            alt=""
                            class="profile-menu-icon"
                        >
                        <span class="profile-menu-label">
                            Sesi Saya
                        </span>
                        <img
                            src="{{ asset('images/uc-asha/profile-arrow.svg') }}"
                            alt=""
                            class="profile-menu-arrow"
                        >
                    </a>
                </div>
            </section>
            <section class="profile-menu-card">
                <h2 class="profile-section-title">
                    Privasi &amp; Data
                </h2>
                <div class="profile-menu-list">
                    <a class="profile-menu-item" href="{{ auth()->check() ? route('anonymous-mode') : route('login') }}">
                        <img src="{{ asset('images/uc-asha/profile-anonymous.svg') }}" alt="" class="profile-menu-icon">
                        <span class="profile-menu-label">Anonymous Mode</span>
                        @if ($anonymous)<span class="profile-active">Aktif</span>@endif
                        <img src="{{ asset('images/uc-asha/profile-arrow.svg') }}" alt="" class="profile-menu-arrow">
                    </a>
                    <a class="profile-menu-item" href="{{ route('ekspor-data') }}">
                        <img src="{{ asset('images/uc-asha/profile-export.svg') }}" alt="" class="profile-menu-icon">
                        <span class="profile-menu-label">Export Data</span>
                        <img src="{{ asset('images/uc-asha/profile-arrow.svg') }}" alt="" class="profile-menu-arrow">
                    </a>
                </div>
            </section>
            @foreach ([
                'Pengaturan' => ['notifications' => ['Notifikasi', 'Belum ada notifikasi.'], 'language' => ['Bahasa', 'Bahasa Indonesia']],
                'Bantuan' => ['faq' => ['FAQ', 'Buka Sesi Saya untuk melihat, menjadwalkan ulang, atau membatalkan sesi. Kamu bisa memberi ulasan setelah sesi selesai.'], 'privacy' => ['Kebijakan Privasi', 'Data sesi dan file ekspor hanya bisa diakses oleh pemilik akun. Mode Anonim menyembunyikan identitas di profil dan menonaktifkan ekspor.']],
            ] as $section => $items)
                <section class="profile-menu-card">
                    <h2 class="profile-section-title">{{ $section }}</h2>
                    @foreach ($items as $key => [$label, $description])
                        <button type="button" class="profile-menu-item" data-profile-panel="{{ $key }}">
                            <span class="profile-setting-icon"><img src="{{ asset("images/uc-asha/profile-$key.svg") }}" alt=""></span>
                            <span class="profile-menu-label">{{ $label }}</span>
                            <img src="{{ asset('images/uc-asha/profile-arrow.svg') }}" alt="" class="profile-menu-arrow">
                        </button>
                        <dialog id="{{ $key }}" class="asha-modal" aria-label="{{ $label }}">
                            <h2>{{ $label }}</h2>
                            @if ($key === 'notifications' && $notifications->isNotEmpty())
                                @foreach ($notifications as $notification)
                                    <p class="text-left break-words">{{ $notification->isi }}</p>
                                @endforeach
                            @else
                                <p>{{ $description }}</p>
                            @endif
                            <form method="dialog" class="mt-5"><button class="asha-primary">Tutup</button></form>
                        </dialog>
                    @endforeach
                </section>
            @endforeach
            @if (Route::has('logout'))
                <form method="post" action="{{ route('logout') }}" class="profile-logout">
                    @csrf
                    <button><img src="{{ asset('images/uc-asha/profile-logout.svg') }}" alt="">Keluar Akun</button>
                </form>
            @endif
        </main>
        @if ($history !== null)
            <dialog id="chat-history" class="asha-modal" aria-label="Riwayat Chat AI">
                <h2>Riwayat Chat AI</h2>
                @forelse ($history as $message)
                    <p class="text-left break-words"><strong>{{ $message->pengirim }}</strong><br>{{ $message->isi }}</p>
                @empty
                    <p>Belum ada riwayat chat.</p>
                @endforelse
                <a href="{{ route('profile') }}" class="asha-primary mt-5">Kembali ke Profil</a>
            </dialog>
        @endif
        <nav
            class="profile-bottom-nav"
            aria-label="Navigasi utama"
        >
            <a
                href="{{ route('home') }}"
                class="profile-nav-item"
            >
                <img
                    src="{{ asset('images/uc-asha/profile-nav-home.svg') }}"
                    alt=""
                >
                <span>Home</span>
            </a>
            <a
                href="{{ route('psikolog') }}"
                class="profile-nav-item"
            >
                <img
                    src="{{ asset('images/uc-asha/profile-nav-psychologist.svg') }}"
                    alt=""
                >
                <span>Psikolog</span>
            </a>
            <a
                href="{{ route('chat-option') }}"
                class="profile-nav-item"
            >
                <img
                    src="{{ asset('images/uc-asha/profile-nav-chat.svg') }}"
                    alt=""
                >
                <span>Chat</span>
            </a>
            <a
                href="{{ route('journal') }}"
                class="profile-nav-item"
            >
                <img
                    src="{{ asset('images/uc-asha/profile-nav-journal.svg') }}"
                    alt=""
                >
                <span>Journal</span>
            </a>
            <a
                href="{{ route('profile') }}"
                class="profile-nav-item active"
                aria-current="page"
            >
                <img
                    src="{{ asset('images/uc-asha/profile-nav-profile.svg') }}"
                    alt=""
                >
                <span>Profile</span>
            </a>
        </nav>
    </div>
</section>

@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-profile-panel]').forEach(button => {
            button.addEventListener('click', () => document.getElementById(button.dataset.profilePanel).showModal());
        });
        document.querySelector('#chat-history')?.showModal();
    </script>
@endpush
