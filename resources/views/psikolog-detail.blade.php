@extends('layouts.app')
@section('title', 'Detail Psikolog - CeritaKita')
@push('styles')
    @vite('resources/css/pages/psikolog-detail.css')
    <style>
        .psychologist-detail-button:disabled {
            opacity: .55;
            cursor: not-allowed;
        }
    </style>
@endpush
@section('content')

@unless(isset($errorMessage))
@php
    $nama = rtrim((string) $dataPsikolog->nama, '.');
    $profil = $dataPsikolog->profilPraktik;
    $jenisSesi = $dataPsikolog->tarifSesi
        ->pluck('jenis_sesi')
        ->map(fn ($jenis) => strtolower(trim($jenis)));
    $online = $jenisSesi->contains('online');
    $offline = $jenisSesi->contains('offline');
    $tipeSesi = $online && $offline
        ? 'Hybrid'
        : ($online ? 'Online' : ($offline ? 'Offline' : 'Belum tersedia'));
    $psychologist = [
        'name' => $dataPsikolog->nama,
        'image' => $nama === 'Rizky Amalia, M.Psi'
            ? 'images/psikolog1.png'
            : 'icons/psikolog3.svg',
        'rating' => $rataRating !== null ? number_format($rataRating, 1, '.', '') : '—',
        'reviews' => $jumlahUlasan,
        'sessions' => $jumlahSesi,
        'specialty' => $profil->tag_utama ?? 'Belum ada tag',
        'experience' => $dataPsikolog->pengalaman_tahun,
        'language' => $profil->bahasa ?? 'Belum diisi',
        'specializations' => $dataPsikolog->spesialisasi->pluck('nama'),
        'about' => $dataPsikolog->bio,
        'method' => $profil->metode_terapi ?? 'Belum diisi',
        'location' => $dataPsikolog->lokasi_praktik,
        'session_type' => $tipeSesi,
    ];
@endphp
@endunless

<section class="psychologist-detail-page">
    <div class="psychologist-detail-container">
        <header class="psychologist-detail-header">
            <a
                href="{{ route('psikolog') }}"
                class="psychologist-detail-back"
                aria-label="Kembali ke daftar psikolog"
            >
                <img
                    src="{{ asset('icons/arrow_back.svg') }}"
                    alt=""
                >
            </a>
        </header>
        @if (isset($errorMessage))
            <main class="psychologist-detail-content">
                <section class="psychologist-detail-section" role="alert">
                    <h1>Detail psikolog</h1>
                    <p>{{ $errorMessage }}</p>
                    @if ($errorStatus === 500)
                        <a class="psychologist-detail-button"
                            href="{{ route('psikolog-detail', ['id' => $psikologId]) }}">
                            Coba Lagi
                        </a>
                    @else
                        <a href="{{ route('psikolog') }}">Kembali ke daftar psikolog</a>
                    @endif
                </section>
            </main>
        @else
        <main class="psychologist-detail-content">
            <div class="psychologist-detail-profile">
                <div class="psychologist-detail-avatar">
                    <img
                        src="{{ asset($psychologist['image']) }}"
                        alt="Profil {{ $psychologist['name'] }}"
                    >
                </div>
                <div class="psychologist-detail-review">
                    <img
                        src="{{ asset('icons/rating2.svg') }}"
                        alt="Rating"
                    >
                    <strong>
                        {{ $psychologist['rating'] }}
                    </strong>
                    <span>
                        @if ($psychologist['reviews'] > 0)
                            ({{ $psychologist['reviews'] }} ulasan)
                        @else
                            (Belum ada ulasan)
                        @endif
                    </span>
                </div>
                <h1 class="psychologist-detail-name">
                    {{ $psychologist['name'] }}
                </h1>
                <div class="psychologist-detail-rating">
                    <img
                        src="{{ asset('icons/rating.svg') }}"
                        alt=""
                    >
                    <span>
                        {{ $psychologist['rating'] }}
                    </span>
                </div>
                <span class="psychologist-detail-category">
                    {{ $psychologist['specialty'] }}
                </span>
            </div>
            <div class="psychologist-detail-stats">
                <div class="psychologist-detail-stat">
                    <span>
                        Pengalaman {{ $psychologist['experience'] }}
                        Tahun
                    </span>
                </div>
                <div class="psychologist-detail-stat">
                    <span>
                        Bahasa
                        {{ $psychologist['language'] }}
                    </span>
                </div>
                <div class="psychologist-detail-stat">
                    <span>
                        Sesi {{ $psychologist['sessions'] }}
                    </span>
                </div>
            </div>
            <section class="psychologist-detail-section">
                <h2>Spesialisasi</h2>
                <div class="psychologist-detail-specializations">
                    @forelse ($psychologist['specializations'] as $specialization)
                        <span class="psychologist-detail-chip">
                            {{ $specialization }}
                        </span>
                    @empty
                        <p>Belum ada spesialisasi.</p>
                    @endforelse
                </div>
            </section>
            <section class="psychologist-detail-section">
                <h2>Tentang Saya</h2>
                <p class="psychologist-detail-about">
                    {{ $psychologist['about'] }}
                </p>
            </section>
            <section class="psychologist-detail-section">
                <h2>Informasi</h2>
                <div class="psychologist-detail-information">
                    <p>
                        Metode Terapi:
                        {{ $psychologist['method'] }}
                    </p>
                    <p>
                        Lokasi Praktik:
                        {{ $psychologist['location'] }}
                    </p>
                    <p>
                        Sesi:
                        {{ $psychologist['session_type'] }}
                    </p>
                </div>
            </section>
            <section class="psychologist-detail-section">
                <h2>Tarif Konsultasi</h2>
                <div class="psychologist-detail-information">
                    @forelse ($dataPsikolog->tarifSesi as $tarif)
                        <p>
                            {{ ucfirst(strtolower(trim($tarif->jenis_sesi))) }}
                            · {{ $tarif->durasi_menit }} menit
                        </p>
                        <p>
                            @if ($tarif->diskon_diterapkan)
                                Tarif Mahasiswa:
                                <strong>Rp{{ number_format($tarif->tarif_tampil, 0, ',', '.') }}</strong>
                                <del>Rp{{ number_format($tarif->tarif_normal, 0, ',', '.') }}</del>
                            @else
                                Tarif Normal:
                                <strong>Rp{{ number_format($tarif->tarif_normal, 0, ',', '.') }}</strong>
                            @endif
                        </p>
                    @empty
                        <p>Tarif belum tersedia.</p>
                    @endforelse
                </div>
            </section>
        </main>
        <footer class="psychologist-detail-footer">
            <button
                type="button"
                id="choose-schedule-button"
                class="psychologist-detail-button"
                @disabled($jadwalPenuh || $dataPsikolog->tarifSesi->isEmpty())
            >
                Pilih Jadwal
            </button>
            <p
                id="schedule-feedback"
                class="psychologist-detail-feedback"
                role="status"
            >
                @if ($jadwalPenuh)
                    Belum ada jadwal yang tersedia.
                @elseif ($dataPsikolog->tarifSesi->isEmpty())
                    Tarif konsultasi belum tersedia.
                @else
                    {{ $jumlahSlot }} jadwal tersedia.
                @endif
            </p>
        </footer>
        @endif
    </div>
</section>

@endsection

@push('scripts')

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const scheduleButton = document.getElementById(
            'choose-schedule-button'
        );
        const feedback = document.getElementById(
            'schedule-feedback'
        );
        if (!scheduleButton || !feedback) return;
        scheduleButton.addEventListener('click', function () {
            feedback.textContent =
                'Halaman pemilihan jadwal akan ditambahkan pada tahap berikutnya.';
        });
    });
</script>

@endpush