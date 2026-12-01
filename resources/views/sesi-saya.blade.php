{{-- Dikerjakan oleh: Asha --}}
@extends('layouts.app')

@section('title', 'Sesi Saya - CeritaKita')

@push('styles')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap">
    @vite('resources/css/pages/sesi-saya.css')
@endpush

@section('content')
    <div class="sessions-page">
        <header class="sessions-header">
            <a href="{{ route('profile') }}" aria-label="Kembali ke Profil">
                <img src="{{ asset('images/sesi-saya/back.svg') }}" alt="">
            </a>
            <h1>Manajemen Sesi Saya</h1>
        </header>

        <section class="sessions-content">
            <h2>Kelola jadwal konseling Anda dengan mudah.</h2>

            <nav class="sessions-tabs" aria-label="Status sesi">
                @foreach (['mendatang' => 'Mendatang', 'selesai' => 'Selesai'] as $key => $label)
                    <a href="{{ route('sesi-saya', ['tab' => $key]) }}"
                       @if ($tab === $key) aria-current="page" @endif>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            <ul class="sessions-list" aria-describedby="sessions-demo">
                @forelse ($sessions as $session)
                    @php
                        [$date, $time] = array_pad(explode(', ', $session['jadwal'], 2), 2, '');
                    @endphp
                    <li class="sessions-card">
                        <a class="sessions-summary" href="{{ route('sesi-saya.show', ['id' => $session['id']]) }}">
                            <img class="sessions-avatar" src="{{ asset('images/sesi-saya/rizky-amalia.jpg') }}"
                                 alt="" width="56" height="56">

                            <div class="sessions-info">
                                <h3>Sesi dengan {{ $session['psikolog'] }}</h3>
                                <p class="sessions-date">
                                    <img src="{{ asset('images/sesi-saya/calendar.svg') }}" alt="">
                                    <span><span aria-hidden="true">📅</span> {{ $date }}</span>
                                </p>
                                @if ($time !== '')
                                    <p>
                                        <img src="{{ asset('images/sesi-saya/clock.svg') }}" alt="">
                                        <span><span aria-hidden="true">⏰</span> {{ $time }}</span>
                                    </p>
                                @endif
                                @if ($tab === 'selesai')
                                    <p class="sessions-status">{{ $session['status'] }}</p>
                                @else
                                    <span class="sr-only">{{ $session['status'] }}</span>
                                @endif
                            </div>
                        </a>

                        @if ($tab === 'mendatang')
                            <div class="sessions-actions">
                                <button type="button" disabled>Reschedule Sesi</button>
                                <button type="button" disabled>Batalkan Sesi</button>
                            </div>
                        @endif
                    </li>
                @empty
                    <li class="sessions-card sessions-empty">Belum ada sesi konsultasi di tab ini.</li>
                @endforelse
            </ul>

            @if ($tab === 'mendatang' && count($sessions) > 0)
                <aside class="sessions-preparation">
                    <img src="{{ asset('images/sesi-saya/preparation.svg') }}" alt="">
                    <div>
                        <h3>Persiapan Sesi</h3>
                        <p>Baca catatan sesi terakhir Anda untuk hasil maksimal.</p>
                    </div>
                </aside>
            @endif

            <p class="sessions-demo" id="sessions-demo">Data demo — contoh sesi konsultasi</p>
        </section>
    </div>
@endsection
