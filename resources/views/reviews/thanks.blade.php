{{-- Dikerjakan oleh: Asha --}}
@extends('layouts.app')
@section('title', 'Ulasan Berhasil Dikirim')
@section('content')
    <div class="asha-screen asha-thanks">
        <div class="asha-content">
            <img src="{{ asset('images/uc-asha/review-thanks.svg') }}" alt="">
            <h1>Terima Kasih!</h1>
            <p class="asha-success-copy">Ulasanmu sangat berarti bagi kami dan psikolog untuk terus memberikan layanan terbaik</p>
            <div class="asha-footer"><a href="{{ route('home') }}" class="asha-primary">Kembali ke Home</a></div>
        </div>
    </div>
@endsection
