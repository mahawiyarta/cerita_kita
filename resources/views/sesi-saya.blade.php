{{-- Dikerjakan oleh: Asha E --}}
@extends('layouts.app')

@section('title', 'Sesi Saya - CeritaKita')

@section('content')
    <section>
        <a href="{{ route('profile') }}">Kembali ke Profil</a>
        <h1>Sesi Saya</h1>
        <p>Data demo — contoh sesi konsultasi</p>

        <ul>
            @forelse ($sessions as $session)
                <li>{{ $session['label'] }} — {{ $session['status'] }}</li>
            @empty
                <li>Belum ada sesi konsultasi.</li>
            @endforelse
        </ul>
    </section>
@endsection