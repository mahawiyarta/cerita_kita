@extends('layouts.app')

@section('title', 'Sesi Selesai - Cerita Kita')

@push('styles')
    @vite('resources/css/pages/after-breathing.css')
@endpush

@section('content')

<section class="after-breathing-page">
    <div class="after-breathing-container">
        <div class="after-breathing-content">
            <img
                src="{{ asset('images/after_breathing.png') }}"
                alt="Ilustrasi seseorang yang sedang duduk tenang di tengah alam"
                class="after-breathing-image"
            >
            <h1 class="after-breathing-title">
                Sesi Selesai, Kerjamu Bagus!
            </h1>
            <p class="after-breathing-description">
                Gimana rasanya? Pikiranmu sekarang
                harusnya sudah terasa sedikit lebih lega.
            </p>
            @if ($duration !== null)
                <p class="after-breathing-summary">
                    @if ($status === 'dihentikan')
                        Latihan dihentikan setelah
                    @else
                        Kamu berlatih selama
                    @endif
                    {{ intdiv($duration, 60) }} menit
                    {{ $duration % 60 }} detik.
                </p>
            @endif
            <div class="after-breathing-actions">
                <a
                    href="{{ route('journal') }}"
                    class="after-breathing-button after-breathing-journal"
                >
                    Tulis Perasaanmu di Jurnal
                </a>
                <a
                    href="{{ route('chat-option') }}"
                    class="after-breathing-button after-breathing-chat"
                >
                    Chat dengan AI
                </a>
            </div>
            <a
                href="{{ route('home') }}"
                class="after-breathing-home"
            >
                Kembali ke Home
            </a>
        </div>
    </div>
</section>

@endsection