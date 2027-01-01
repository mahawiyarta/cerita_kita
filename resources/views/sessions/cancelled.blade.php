{{-- Dikerjakan oleh: Asha --}}
@extends('layouts.app')
@section('title', 'Sesi Dibatalkan')
@section('content')
    <div class="asha-screen asha-cancelled">
        <div class="asha-content">
            <h1>Sesi Dibatalkan</h1>
            <img class="asha-cancelled-hero" src="{{ asset('images/uc-asha/cancel-calendar.png') }}" alt="">
            <h2>Sesi Berhasil Dibatalkan</h2>
            <p class="mt-2">Sesi kamu dengan {{ $session['psikolog'] }} pada {{ $session['tanggal'] }} telah dibatalkan.</p>

            <aside class="asha-cancel-panel">
                <img src="{{ asset('images/uc-asha/cancel-info.svg') }}" alt="">
                <p>Slot sesi ini sudah dilepas. Pembatalan kurang dari 24 jam sebelum sesi dimulai tidak mendapat pengembalian dana. Hubungi layanan CeritaKita untuk informasi lebih lanjut.</p>
            </aside>
            <aside class="asha-cancel-panel asha-cancel-panel-help">
                <h3>Butuh bantuan lain saat ini?</h3>
                <p>Kalau kamu masih merasa cemas atau butuh teman ngobrol, kamu bisa membuka fitur mandiri.</p>
                <a class="asha-inline-link" href="{{ route('breathing-space') }}">
                    <img src="{{ asset('images/uc-asha/cancel-explore.svg') }}" alt=""> Jelajahi Fitur Ketenangan
                </a>
            </aside>
            <nav class="asha-footer" aria-label="Setelah pembatalan">
                <a class="asha-primary" href="{{ route('psikolog') }}">Cari Jadwal Psikolog Lain</a>
                <a class="asha-outline" href="{{ route('chat-option') }}"><img src="{{ asset('images/uc-asha/cancel-chat.svg') }}" alt=""> Obrolan Kilat Bareng AI</a>
                <a class="asha-return" href="{{ route('home') }}">Kembali ke Dashboard</a>
            </nav>
        </div>
    </div>
@endsection
