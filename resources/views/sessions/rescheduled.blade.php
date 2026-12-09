{{-- Dikerjakan oleh: Asha --}}
@extends('layouts.app')
@section('title', 'Jadwal Berhasil Diubah')
@section('content')
    <div class="asha-screen asha-success">
        <div class="asha-content">
            <img class="asha-success-mark" src="{{ asset('images/uc-asha/reschedule-check.svg') }}" alt="">
            <h1>Jadwal Berhasil Diubah</h1>
            <p class="asha-success-copy">Sesi konsultasi kamu telah dijadwalkan ulang</p>

            <div class="asha-confirm-card">
                <div class="asha-provider">
                    @if ($session['psikolog'] === 'Rizky Amalia, M.Psi')
                        <img src="{{ asset('images/uc-asha/reschedule-photo.jpg') }}" alt="">
                    @endif
                    <div>
                        <strong>{{ $session['psikolog'] }}</strong>
                        @if ($rating !== null)
                            <span class="asha-confirm-rating">
                                <img src="{{ asset('images/uc-asha/reschedule-rating.svg') }}" alt="Rating">
                                {{ number_format((float) $rating, 1) }}
                            </span>
                        @endif
                    </div>
                </div>
                <ul>
                    @foreach ([
                        ['date.png', 'Tanggal ' . explode(', ', $session['jadwal'], 2)[0]],
                        ['time.png', 'Waktu ' . $session['waktu_detail']],
                        ['type.png', $session['jenis']],
                        ['location.svg', implode(', ', $session['lokasi'])],
                    ] as [$image, $label])
                        <li><img src="{{ asset('images/uc-asha/reschedule-' . $image) }}" alt=""><span>{{ $label }}</span></li>
                    @endforeach
                </ul>
            </div>
            <div class="asha-footer"><a href="{{ route('sesi-saya') }}" class="asha-primary">Kembali ke Sesi Saya</a></div>
        </div>
    </div>
@endsection
