{{-- Dikerjakan oleh: Asha --}}
@extends('layouts.app')
@section('title', 'Ekspor Data')
@section('content')
    <div class="asha-screen asha-export @isset($file) asha-export-complete @endisset">
        <div class="asha-content">
            @foreach ($errors->all() as $error)<p class="asha-errors" role="alert">{{ $error }}</p>@endforeach

            @isset($file)
                <header class="asha-export-hero mt-10">
                    <img class="asha-export-emblem asha-export-emblem-large" src="{{ asset('images/uc-asha/export-ok.svg') }}" alt="">
                    <h1>Ekspor Berhasil!</h1>
                    <p>File data kamu sudah siap dan dapat diunduh sekarang.</p>
                </header>
                <div class="asha-export-group asha-export-result">
                    @foreach ([
                        ['result-file', 'Nama File', $file->nama_file],
                        ['date', 'Tanggal Ekspor', now('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i')],
                        ['size', 'Ukuran File', \Illuminate\Support\Number::fileSize($size)],
                    ] as [$icon, $label, $value])
                        <div class="asha-export-row">
                            <img src="{{ asset("images/uc-asha/export-$icon.svg") }}" alt="">
                            <div class="min-w-0 break-words"><strong>{{ $label }}</strong><small>{{ $value }}</small></div>
                        </div>
                    @endforeach
                </div>
                <div class="asha-footer space-y-4">
                    <a class="asha-primary" href="{{ route('ekspor-data.download', ['id' => $file->id]) }}">
                        <img src="{{ asset('images/uc-asha/export-download.svg') }}" alt=""> Unduh File
                    </a>
                    <a class="asha-outline" href="{{ route('home') }}">Kembali ke Home</a>
                </div>
            @else
                <a class="asha-export-back" href="{{ ($selecting ?? false) ? route('ekspor-data') : route('profile') }}"
                   aria-label="Kembali"><img src="{{ asset('images/uc-asha/export-back.svg') }}" alt=""></a>
                @if ($selecting ?? false)
                    <header class="asha-export-hero">
                        <img class="asha-export-emblem" src="{{ asset('images/uc-asha/export-select.svg') }}" alt="">
                        <h1>Pilih Jenis Data</h1>
                        <p>Tentukan data yang ingin kamu ekspor.</p>
                    </header>
                    <form method="post" action="{{ route('ekspor-data.process') }}" class="flex flex-1 flex-col">
                        @csrf
                        <fieldset class="asha-export-options">
                            <legend class="sr-only">Jenis data</legend>
                            @foreach ([
                                'semua' => ['layers', 'Jurnal dan Mood', 'Gabungkan catatan mood dan jurnal.'],
                                'jurnal' => ['journal', 'Jurnal', 'Catatan dan tulisan pribadimu.'],
                                'mood' => ['mood', 'Mood', 'Riwayat check-in emosimu.'],
                            ] as $key => [$icon, $label, $description])
                                <label class="asha-export-row">
                                    <input type="radio" name="jenis" value="{{ $key }}" @checked(old('jenis', 'semua') === $key) required>
                                    <img src="{{ asset("images/uc-asha/export-$icon.svg") }}" alt="">
                                    <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span>
                                </label>
                            @endforeach
                        </fieldset>
                        <fieldset class="asha-export-formats">
                            <legend class="font-bold">Pilih Format File</legend>
                            @foreach (['json' => 'JSON', 'csv' => 'CSV'] as $key => $label)
                                <label><input type="radio" name="format" value="{{ $key }}" @checked(old('format', 'json') === $key) required> {{ $label }}</label>
                            @endforeach
                        </fieldset>
                        <div class="asha-footer"><button class="asha-primary">Ekspor Data</button></div>
                    </form>
                @else
                    <header class="asha-export-hero">
                        <img class="asha-export-emblem" src="{{ asset('images/uc-asha/export-file.svg') }}" alt="">
                        <h1>Ekspor Data</h1>
                        <p>Unduh catatan jurnal dan riwayat mood pribadimu.</p>
                    </header>
                    <div class="asha-export-group">
                        <div class="asha-export-row">
                            <img src="{{ asset('images/uc-asha/export-shield.svg') }}" alt="">
                            <div><strong>Privasi Terjaga</strong><small>File hanya dapat diunduh dari akunmu.</small></div>
                        </div>
                        <div class="asha-export-row">
                            <img src="{{ asset('images/uc-asha/export-layers.svg') }}" alt="">
                            <div><strong>Format Data</strong><small>Tersedia dalam format JSON atau CSV.</small></div>
                        </div>
                    </div>
                    <div class="asha-footer"><a class="asha-primary" href="{{ route('ekspor-data', ['step' => 'pilih']) }}">Mulai Ekspor</a></div>
                @endif
            @endisset
        </div>
    </div>
@endsection
