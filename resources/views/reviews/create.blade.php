{{-- Dikerjakan oleh: Asha --}}
@extends('layouts.app')
@section('title', 'Beri Ulasan')
@section('content')
    <div class="asha-screen asha-review">
        <x-asha-flow-header :back="route('sesi-saya', ['tab' => 'selesai'])" title="Beri Ulasan"/>
        <form method="post" action="{{ route('sesi-saya.reviews.store', $session->id) }}" class="asha-content">
            @csrf
            @foreach ($errors->all() as $error)<p class="asha-errors" role="alert">{{ $error }}</p>@endforeach
            <fieldset>
                <legend><h2>Bagaimana pengalamanmu dengan sesi ini?</h2></legend>
                <div class="asha-rating" style="--asha-rating-filled: url('{{ asset('images/uc-asha/reschedule-rating.svg') }}')">
                    @for ($rating = 1; $rating <= 5; $rating++)
                        <label>
                            <input type="radio" name="rating" value="{{ $rating }}" aria-label="{{ $rating }} dari 5"
                                   @checked((int) old('rating') === $rating) required>
                            <img src="{{ asset("images/uc-asha/review-star-$rating.svg") }}" alt="">
                        </label>
                    @endfor
                </div>
            </fieldset>
            <label for="komentar"><h2>Tulis ulasan (Opsional)</h2></label>
            <textarea id="komentar" name="komentar" maxlength="2000" class="asha-review-input"
                      placeholder="Ceritakan pengalamanmu …">{{ old('komentar') }}</textarea>
            <div class="asha-footer"><button class="asha-primary">Kirim Ulasan</button></div>
        </form>
    </div>
@endsection
