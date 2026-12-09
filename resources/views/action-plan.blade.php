@extends('layouts.app')

@section('title', 'Rencana Tindakan - CeritaKita')

@push('styles')
    @vite('resources/css/pages/action-plan.css')
@endpush

@section('content')

@php
    $dariRingkasan = $dariRingkasan ?? false;

    $adaSesi = $dariRingkasan && $sesi !== null;

    $backRoute = $adaSesi
        ? route('decision-summary', ['sesi' => $sesi->id])
        : route('decision');

    $psikologUrl = $adaSesi
        ? route('psikolog', ['sesi' => $sesi->id])
        : route('psikolog');
@endphp

<section class="action-plan-page">
    <div class="action-plan-container">
        <header class="action-plan-header">
            <a
                href="{{ $backRoute }}"
                class="action-plan-back"
                aria-label="{{ $adaSesi
                    ? 'Kembali ke Ringkasan Pertimbangan'
                    : 'Kembali ke halaman sebelumnya' }}"
            >
                <img
                    src="{{ asset('icons/arrow_back.svg') }}"
                    alt=""
                >
            </a>
            <h1>Rencana Tindakan</h1>
        </header>
        <div class="action-plan-content">
            @if ($dariRingkasan)
                <p class="action-plan-step">
                    Langkah 3 dari 3
                </p>
            @endif
            <div class="action-plan-illustration">
                <img
                    src="{{ asset('images/consultation.png') }}"
                    alt="Ilustrasi perempuan tersenyum dengan simbol hati, menggambarkan dukungan emosional"
                >
            </div>
            <div class="action-plan-introduction">
                <h2 class="action-plan-title">
                    Langkah kecil hari ini,<br>
                    membawa perubahan besar.
                </h2>
                <p class="action-plan-description">
                    Buat rencana tindakan yang realistis
                    dan sesuai dengan kebutuhanmu saat ini.
                </p>
            </div>
            @if ($dariRingkasan)
                <article
                    class="action-plan-card action-plan-recommendation"
                    aria-labelledby="action-plan-recommendation-title"
                >
                    <div class="action-plan-card-heading">
                        <h3
                            class="action-plan-card-title"
                            id="action-plan-recommendation-title"
                        >
                            Rekomendasi Tindakan
                        </h3>
                        <span class="action-plan-badge">
                            Dari pertimbanganmu
                        </span>
                    </div>
                    @if ($rekomendasi->isEmpty())
                        <p class="action-plan-card-description">
                            Rekomendasi belum tersedia untuk sesi ini.
                            Kembali ke Ringkasan Pertimbangan untuk
                            memproses pertimbanganmu kembali.
                        </p>
                    @else
                        <p class="action-plan-card-description">
                            Langkah berikut disusun dari pertimbangan
                            yang kamu isi pada langkah sebelumnya.
                        </p>
                        <ol class="action-plan-steps">
                            @foreach ($rekomendasi as $langkah)
                                <li>
                                    <img
                                        src="{{ asset('icons/check.svg') }}"
                                        alt=""
                                    >
                                    <span>{{ $langkah->isi }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </article>
            @endif
            <article
                class="action-plan-card"
                aria-labelledby="action-plan-consultation-title"
            >
                <div class="action-plan-card-heading">
                    <h3
                        class="action-plan-card-title"
                        id="action-plan-consultation-title"
                    >
                        Konsultasi dengan Psikolog
                    </h3>
                    <span class="action-plan-badge">
                        Direkomendasikan
                    </span>
                </div>
                <p class="action-plan-card-description">
                    Dapatkan perspektif profesional
                    untuk membantumu mempertimbangkan
                    keputusan dengan lebih jernih.
                </p>
                <ul class="action-plan-benefits">
                    <li>
                        <img
                            src="{{ asset('icons/check.svg') }}"
                            alt=""
                        >
                        <span>
                            Ruang aman dan rahasia
                        </span>
                    </li>
                    <li>
                        <img
                            src="{{ asset('icons/check.svg') }}"
                            alt=""
                        >
                        <span>
                            Bantuan sesuai dengan
                            kondisi kebutuhanmu
                        </span>
                    </li>
                    <li>
                        <img
                            src="{{ asset('icons/check.svg') }}"
                            alt=""
                        >
                        <span>
                            Membantu mengurangi kecemasan
                            dan kebingungan
                        </span>
                    </li>
                </ul>
                <a
                    href="{{ $psikologUrl }}"
                    class="action-plan-consultation-button"
                >
                    Cari &amp; Pilih Psikolog
                </a>
            </article>
            @if ($adaSesi)
                <a
                    href="{{ route('decision-summary', ['sesi' => $sesi->id, 'edit' => 1]) }}"
                    class="action-plan-home-button"
                >
                    Kembali Pertimbangkan Pilihan
                </a>
            @else
                <a
                    href="{{ route('home') }}"
                    class="action-plan-home-button"
                >
                    Kembali ke Home
                </a>
            @endif
        </div>
    </div>
</section>

@endsection
