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

            @if (session('success'))<p role="status">{{ session('success') }}</p>@endif
            @foreach ($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
            <ul class="sessions-list">
                @forelse ($sessions as $session)
                    @php
                        [$date, $time] = array_pad(explode(', ', $session['jadwal'], 2), 2, '');
                    @endphp
                    <li class="sessions-card">
                        <a class="sessions-summary" href="{{ route('sesi-saya.show', ['id' => $session['id']]) }}">
                            @if ($session['psikolog'] === 'Rizky Amalia, M.Psi')
                                <img class="sessions-avatar" src="{{ asset('images/sesi-saya/rizky-amalia.jpg') }}"
                                     alt="" width="56" height="56">
                            @endif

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
                                <a class="btn-primary rounded p-2 text-center" href="{{ route('sesi-saya.edit-reschedule', $session['id']) }}">Reschedule Sesi</a>
                                <button type="button" data-cancel-dialog="cancel-session-{{ $session['id'] }}">Batalkan Sesi</button>
                                <dialog id="cancel-session-{{ $session['id'] }}" class="asha-modal"
                                        aria-labelledby="cancel-title-{{ $session['id'] }}">
                                    <div class="asha-modal-icon asha-warning-icon"><img src="{{ asset('images/uc-asha/cancel-warning.svg') }}" alt=""></div>
                                    <h2 id="cancel-title-{{ $session['id'] }}">Yakin mau membatalkan sesi konsultasi ini?</h2>
                                    <p class="asha-modal-copy">Sesi akan dibatalkan dan slotnya akan dilepas.</p>
                                    <form method="dialog">
                                        <button class="asha-primary" autofocus>Gak Jadi, Kembali</button>
                                    </form>
                                    <form method="post" action="{{ route('sesi-saya.cancel', $session['id']) }}" class="mt-3">
                                        @csrf
                                        @method('PATCH')
                                        <button class="asha-outline asha-danger" name="konfirmasi" value="1">Iya, Tetap Batalkan</button>
                                    </form>
                                </dialog>
                            </div>
                        @elseif ($session['reviewable'])
                            <a class="mt-2 block underline" href="{{ route('sesi-saya.reviews.create', $session['id']) }}">Beri Ulasan</a>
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

        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-cancel-dialog]').forEach(button => {
            button.addEventListener('click', () => document.getElementById(button.dataset.cancelDialog).showModal());
        });
    </script>
@endpush
