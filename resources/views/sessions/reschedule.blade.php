{{-- Dikerjakan oleh: Asha --}}
@extends('layouts.app')
@section('title', 'Jadwal Ulang Sesi')
@section('content')
    <div class="asha-screen">
        <x-asha-flow-header :back="route('sesi-saya')" :title="'Pilih Tanggal & Waktu'"/>
        <div class="asha-content">
            <div class="asha-progress">
                <div class="asha-progress-label"><span>Langkah 2 dari 4</span><small>Pilih Tanggal &amp; Waktu</small></div>
                <div class="asha-progress-track" aria-hidden="true"></div>
            </div>

            @foreach ($errors->all() as $error)<p class="asha-errors" role="alert">{{ $error }}</p>@endforeach

            <div class="asha-calendar-head">
                @foreach (['prev' => [-1, 'Bulan sebelumnya'], 'next' => [1, 'Bulan berikutnya']] as $icon => [$offset, $label])
                    @if ($offset === 1)<strong>{{ $month->locale('id')->translatedFormat('F Y') }}</strong>@endif
                    <a href="{{ route('sesi-saya.edit-reschedule', ['id' => $session->id, 'date' => $month->addMonths($offset)->toDateString()]) }}"
                       aria-label="{{ $label }}"><img src="{{ asset("images/uc-asha/month-$icon.svg") }}" alt=""></a>
                @endforeach
            </div>
            <div class="asha-calendar-grid" aria-label="Kalender">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday)
                    <span class="asha-weekday">{{ $weekday }}</span>
                @endforeach
                @foreach ($days as $day)
                    @php($key = $day->toDateString())
                    @if ($availableDates->has($key) && $day->isSameMonth($month))
                        <a href="{{ route('sesi-saya.edit-reschedule', ['id' => $session->id, 'date' => $key]) }}"
                           @if ($key === $date) aria-current="date" @endif>{{ $day->day }}</a>
                    @elseif (! $day->isSameMonth($month))
                        <span class="asha-outside">{{ $day->day }}</span>
                    @else
                        <span aria-disabled="true">{{ $day->day }}</span>
                    @endif
                @endforeach
            </div>

            <h2 class="asha-slot-title">Pilih waktu tersedia</h2>
            <form id="asha-hold-slot" method="post" action="{{ route('sesi-saya.hold-slot', $session->id) }}">
                @csrf
                @if ($slots->isEmpty())
                    <p class="mt-3 text-sm">Belum ada slot yang tersedia pada tanggal ini.</p>
                @else
                    <div class="asha-slots">
                        @foreach ($slots as $slot)
                            <label class="asha-slot">
                                <input type="radio" name="slot_id" value="{{ $slot->id }}" required
                                       @checked((int) old('slot_id', $selected?->id) === (int) $slot->id)>
                                <span>{{ substr($slot->jam_mulai, 0, 5) }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </form>

            <div class="asha-footer">
                @if ($selected && $selected->tanggal === $date)
                    <p class="mb-2 text-xs">Slot {{ substr($selected->jam_mulai, 0, 5) }} WIB ditahan 15 menit.</p>
                    <form method="post" action="{{ route('sesi-saya.reschedule', $session->id) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="slot_id" value="{{ $selected->id }}">
                        <button class="asha-primary">Konfirmasi</button>
                    </form>
                    <button form="asha-hold-slot" class="mt-2 w-full text-center text-xs underline">Tahan slot lain</button>
                @else
                    <button form="asha-hold-slot" class="asha-primary" @disabled($slots->isEmpty())>Pilih &amp; tahan slot</button>
                @endif
            </div>
        </div>
    </div>
@endsection
