@extends('layouts.app')

@section('title', 'Psikolog - CeritaKita')

@push('styles')
    @vite('resources/css/pages/psikolog.css')
    <style>
        #psikolog-search[hidden] {
            display: none !important;
        }
        #psikolog-search:not([hidden]) {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        #psikolog-search-input {
            flex: 1;
            min-width: 0;
        }
    </style>
@endpush

@section('content')

@php
    $selectedSession = request('jenis_sesi', 'online') ?: 'online';
    $keyword = (string) request('search', '');
@endphp

<section class="psikolog-page">
    <div class="psikolog-container">
        <header class="psikolog-header">
            <h1>Psikolog</h1>
            <div class="psikolog-header-actions">
                <button
                    type="button"
                    id="psikolog-search-toggle"
                    class="psikolog-header-button"
                    aria-label="Cari psikolog"
                    aria-expanded="{{ $keyword !== '' ? 'true' : 'false' }}"
                    aria-controls="psikolog-search"
                >
                    <img
                        src="{{ asset('icons/search.svg') }}"
                        alt=""
                    >
                </button>
                <button
                    type="button"
                    class="psikolog-header-button"
                    title="Riwayat sesi belum tersedia"
                    aria-label="Riwayat sesi belum tersedia"
                    disabled
                >
                    <img
                        src="{{ asset('icons/session.svg') }}"
                        alt=""
                    >
                </button>
            </div>
        </header>
        <main class="psikolog-content">
            <form
                method="GET"
                action="{{ route('psikolog', [], false) }}"
                id="psikolog-search"
                class="psikolog-search"
                role="search"
                @if ($keyword === '') hidden @endif
            >
                <input
                    type="hidden"
                    name="jenis_sesi"
                    id="psikolog-selected-session"
                    value="{{ $selectedSession }}"
                >
                <input
                    type="search"
                    name="search"
                    id="psikolog-search-input"
                    value="{{ $keyword }}"
                    maxlength="100"
                    placeholder="Cari nama atau spesialisasi..."
                    aria-label="Cari nama atau spesialisasi psikolog"
                >
                <button type="submit" class="psikolog-header-button" aria-label="Cari">
                    <img src="{{ asset('icons/search.svg') }}" alt="">
                </button>
            </form>
            <div class="psikolog-progress">
                <div class="psikolog-progress-labels">
                    <span class="psikolog-step">
                        Langkah 1 dari 4
                    </span>
                    <span class="psikolog-step-title">
                        Pilih Psikolog Profesional
                    </span>
                </div>
                <div
                    class="psikolog-progress-track"
                    role="progressbar"
                    aria-label="Progres pemilihan psikolog"
                    aria-valuemin="0"
                    aria-valuemax="4"
                    aria-valuenow="1"
                >
                    <div class="psikolog-progress-fill"></div>
                </div>
            </div>
            <div
                class="psikolog-session-types"
                role="group"
                aria-label="Jenis sesi"
            >
                <button
                    type="button"
                    class="psikolog-session-type{{ $selectedSession === 'online' ? ' active' : '' }}"
                    data-session="online"
                    aria-pressed="{{ $selectedSession === 'online' ? 'true' : 'false' }}"
                >
                    Online
                </button>
                <button
                    type="button"
                    class="psikolog-session-type{{ $selectedSession === 'offline' ? ' active' : '' }}"
                    data-session="offline"
                    aria-pressed="{{ $selectedSession === 'offline' ? 'true' : 'false' }}"
                >
                    Offline
                </button>
                <button
                    type="button"
                    class="psikolog-session-type{{ $selectedSession === 'hybrid' ? ' active' : '' }}"
                    data-session="hybrid"
                    aria-pressed="{{ $selectedSession === 'hybrid' ? 'true' : 'false' }}"
                >
                    Hybrid
                </button>
            </div>
            <div class="psikolog-location">
                <p class="psikolog-location-label">
                    Lokasi Domisili (Untuk Sesi Offline)
                </p>
                <div class="psikolog-location-box">
                    <img
                        src="{{ asset('icons/location.svg') }}"
                        alt=""
                        class="psikolog-location-icon"
                    >
                    <span>
                        Surabaya (Mengikuti lokasi aktifmu)
                    </span>
                    <img
                        src="{{ asset('icons/dropdown.svg') }}"
                        alt=""
                        class="psikolog-dropdown-icon"
                    >
                </div>
            </div>
            <div class="psikolog-list">
                @foreach ($daftarPsikolog as $psikolog)
                    @php
                        $nama = rtrim((string) $psikolog->nama, '.');
                        $fotoRizky = $nama === 'Rizky Amalia, M.Psi';
                        $foto = $fotoRizky
                            ? 'images/psikolog1.png'
                            : 'icons/psikolog3.svg';
                        $tag = $psikolog->profilPraktik->tag_utama
                            ?? 'Belum ada tag';
                        $pilihanTarif = $psikolog->tarifSesi
                            ->filter(fn ($tarif) => $selectedSession === 'hybrid'
                                ? in_array(strtolower(trim($tarif->jenis_sesi)), ['online', 'offline'], true)
                                : strtolower(trim($tarif->jenis_sesi)) === $selectedSession)
                            ->sortBy('tarif_tampil');
                        $tarifTerpilih = $pilihanTarif->first();
                        $formatTarif = fn ($nilai) => $nilai === null
                            ? ''
                            : 'Rp' . number_format($nilai, 0, ',', '.');
                    @endphp
                    <article class="psikolog-card">
                        <a
                            href="{{ route('psikolog-detail', ['id' => $psikolog->id]) }}"
                            class="psikolog-card-top psikolog-detail-link"
                        >
                            <div class="psikolog-avatar{{ $fotoRizky ? '' : ' placeholder' }}">
                                <img
                                    src="{{ asset($foto) }}"
                                    alt="Profil {{ $psikolog->nama }}"
                                >
                            </div>
                            <div class="psikolog-card-info">
                                <div class="psikolog-name-row">
                                    <h2 class="psikolog-name">
                                        {{ $psikolog->nama }}
                                    </h2>
                                    <span class="psikolog-rating">
                                        <img
                                            src="{{ asset('icons/rating.svg') }}"
                                            alt=""
                                        >
                                        {{ $psikolog->rata_rating !== null ? number_format($psikolog->rata_rating, 1, '.', '') : '—' }}
                                    </span>
                                </div>
                                <span class="psikolog-specialty">
                                    {{ $tag }}
                                </span>
                                <p class="psikolog-price">
                                    @if ($tarifTerpilih !== null)
                                        {{ $tarifTerpilih->diskon_diterapkan ? 'Tarif Mahasiswa' : 'Tarif Normal' }}{{ $pilihanTarif->count() > 1 ? ' mulai dari:' : ':' }}
                                        {{ $formatTarif($tarifTerpilih->tarif_tampil) }} / Sesi
                                    @else
                                        Tarif belum tersedia
                                    @endif
                                </p>
                            </div>
                        </a>
                        <a
                            href="{{ route('psikolog-detail', ['id' => $psikolog->id]) }}"
                            class="psikolog-schedule-button"
                        >
                            Pilih Jadwal
                        </a>
                    </article>
                @endforeach
            </div>
            <p
                id="psikolog-no-results"
                class="psikolog-no-results"
                @if ($daftarPsikolog->isNotEmpty()) hidden @endif
                role="status"
            >
                Tidak ada psikolog yang cocok dengan jenis sesi atau pencarianmu.
            </p>
        </main>
        <nav
            class="psikolog-bottom-nav"
            aria-label="Navigasi utama"
        >
            <a
                href="{{ route('home') }}"
                class="psikolog-nav-item"
            >
                <img
                    src="{{ asset('icons/home.svg') }}"
                    alt=""
                >
                <span>Home</span>
            </a>
            <a
                href="{{ route('psikolog') }}"
                class="psikolog-nav-item active"
                aria-current="page"
            >
                <img
                    src="{{ asset('icons/psikolog.svg') }}"
                    alt=""
                >
                <span>Psikolog</span>
            </a>
            <a
                href="{{ route('chat-option') }}"
                class="psikolog-nav-item"
            >
                <img
                    src="{{ asset('icons/chat.svg') }}"
                    alt=""
                >
                <span>Chat</span>
            </a>
            <a
                href="{{ route('journal') }}"
                class="psikolog-nav-item"
            >
                <img
                    src="{{ asset('icons/journal.svg') }}"
                    alt=""
                >
                <span>Journal</span>
            </a>
            <a
                href="{{ route('profile') }}"
                class="psikolog-nav-item"
            >
                <img
                    src="{{ asset('icons/profile.svg') }}"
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
document.addEventListener('DOMContentLoaded', function () {
    const searchToggle = document.getElementById('psikolog-search-toggle');
    const searchForm = document.getElementById('psikolog-search');
    const searchInput = document.getElementById('psikolog-search-input');
    const selectedSession = document.getElementById('psikolog-selected-session');
    const sessionButtons = document.querySelectorAll('.psikolog-session-type');
    const initialKeyword = searchInput.value.trim();
    searchToggle.addEventListener('click', function () {
        const isOpening = searchForm.hidden;
        searchForm.hidden = !isOpening;
        searchToggle.setAttribute('aria-expanded', String(isOpening));
        if (isOpening) {
            searchInput.focus();
        } else {
            searchInput.value = '';
            if (initialKeyword !== '') {
                searchForm.requestSubmit();
            }
        }
    });
    sessionButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            selectedSession.value = button.dataset.session;
            searchForm.requestSubmit();
        });
    });
    searchForm.addEventListener('submit', function () {
        searchInput.value = searchInput.value.trim();
    });
});
</script>

@endpush