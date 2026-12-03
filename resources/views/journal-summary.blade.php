{{-- Dikerjakan oleh: fachry2005 --}}
@extends('layouts.app')

@section('title', 'Refleksi Hari Ini - Cerita Kita')

@push('styles')
    @vite('resources/css/pages/journal-summary.css')
@endpush

@section('content')

<section class="journal-summary-page">
    <div class="journal-summary-container">
        <header class="journal-summary-header">
            <a
                href="{{ route('journal') }}"
                class="journal-summary-back"
                aria-label="Kembali ke jurnal"
            >
                <img
                    src="{{ asset('icons/arrow_back.svg') }}"
                    alt=""
                >
            </a>
            <h1>Refleksi Hari Ini</h1>
        </header>
        <main class="journal-summary-content">
            <div class="journal-summary-illustration">
                <img
                    src="{{ asset('images/summary.png') }}"
                    alt="Ilustrasi ringkasan jurnal"
                >
            </div>
            <div class="journal-summary-card">
                @if ($entri === null)
                    <p>
                        Kamu belum punya entri jurnal.
                        Tulis refleksimu lebih dulu, lalu ringkasannya
                        akan muncul di sini.
                    </p>
                @else
                    <p class="journal-summary-text">
                        @if ($ringkasan !== null)
                            {{ $ringkasan }}
                        @else
                            Ringkasan untuk entri ini belum tersedia.
                        @endif
                    </p>
                    <p>
                        @if ($moods->isEmpty())
                            Mood: belum ada catatan mood pada tanggal ini.
                        @else
                            Mood:
                            @foreach ($moods as $mood)
                                <span class="journal-summary-mood-item">
                                    <strong>{{ $mood->label }}</strong>
                                    ({{ $mood->deskripsi }})
                                </span>
                            @endforeach
                        @endif
                    </p>
                    <p>
                        Dari entri jurnal terakhir ({{ $tanggalJurnal }}).
                    </p>
                @endif
            </div>
            <div class="journal-summary-actions">
                <a
                    href="{{ route('decision') }}"
                    class="journal-summary-button"
                >
                    Decision &amp; Crisis Support
                </a>
                <a
                    href="{{ route('chat-option') }}"
                    class="journal-summary-button"
                >
                    Chat Dengan AI
                </a>
            </div>
        </main>
    </div>
</section>

@endsection
