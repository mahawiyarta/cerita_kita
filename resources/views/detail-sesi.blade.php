{{-- Dikerjakan oleh: Asha E --}}
@extends('layouts.app')

@section('title', 'Detail Sesi - CeritaKita')

@push('styles')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&display=swap">
    @vite('resources/css/pages/detail-sesi.css')
@endpush

@section('content')
    @php
        $back = route('sesi-saya', ['tab' => $session['tab']]);
        $fields = [
            ['date.png', 'Tanggal', [explode(', ', $session['jadwal'], 2)[0]]],
            ['time.png', 'Waktu', [$session['waktu_detail']]],
            ['duration.png', 'Durasi', [$session['durasi']]],
            ['type.png', 'Jenis Sesi', [$session['jenis']]],
            ['location.png', 'Lokasi', $session['lokasi']],
        ];
    @endphp

    <div class="session-detail">
        <header class="session-detail-header">
            <a href="{{ $back }}" aria-label="Kembali ke Sesi Saya">
                <img src="{{ asset('images/sesi-saya/back.svg') }}" alt="">
            </a>
            <h1>Detail Sesi</h1>
        </header>

        <section class="session-detail-content">
            <div class="session-detail-provider">
                <div class="session-detail-photo">
                    <img src="{{ asset('images/sesi-saya/rizky-amalia.jpg') }}"
                         alt="" width="80" height="80">
                </div>
                <div>
                    <h2>{{ $session['psikolog'] }}</h2>
                    <p class="session-detail-rating">
                        <img src="{{ asset('images/detail-sesi/rating.svg') }}" alt="Rating">
                        {{ $session['rating'] }}
                    </p>
                </div>
            </div>

            <dl class="session-detail-fields">
                @foreach ($fields as [$icon, $label, $lines])
                    <div class="session-detail-field">
                        <img src="{{ asset('images/detail-sesi/' . $icon) }}" alt="" width="24" height="24">
                        <div>
                            <dt>{{ $label }}</dt>
                            @foreach ($lines as $line)
                                <dd>{{ $line }}</dd>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </dl>

            <div class="session-detail-notes">
                <h2>Catatan</h2>
                <div class="session-detail-note-box" aria-label="Belum ada catatan sesi"></div>
                <p class="session-detail-demo">Data demo · {{ $session['status'] }}</p>
            </div>

            <a class="session-detail-return" href="{{ $back }}">Kembali ke Sesi Saya</a>
        </section>
    </div>
@endsection
