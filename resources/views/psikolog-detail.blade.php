@extends('layouts.app')
@section('title', 'Detail Psikolog - CeritaKita')
@push('styles')
    @vite('resources/css/pages/psikolog-detail.css')
@endpush
@section('content')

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
                        ({{ $psychologist['reviews'] }} ulasan)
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
                    @foreach ($psychologist['specializations'] as $specialization)
                        <span class="psychologist-detail-chip">
                            {{ $specialization }}
                        </span>
                    @endforeach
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
        </main>
        <footer class="psychologist-detail-footer">
            <button
                type="button"
                id="choose-schedule-button"
                class="psychologist-detail-button"
            >
                Pilih Jadwal
            </button>
            <p
                id="schedule-feedback"
                class="psychologist-detail-feedback"
                role="status"
            ></p>
        </footer>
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
        scheduleButton.addEventListener('click', function () {
            feedback.textContent =
                'Halaman pemilihan jadwal akan ditambahkan pada tahap berikutnya.';
        });
    });
</script>

@endpush