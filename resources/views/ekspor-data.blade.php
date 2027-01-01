{{-- Dikerjakan oleh: Asha --}}
@extends('layouts.app')
@section('title', 'Ekspor Data')
@section('content')
    <div class="asha-screen asha-export @if ($selecting ?? false) asha-export-select @endif @isset($file) asha-export-complete @endisset">
        <div class="asha-content">
            @foreach ($errors->all() as $error)<p class="asha-errors" role="alert">{{ $error }}</p>@endforeach

            @isset($file)
                <header class="asha-export-hero">
                    <img class="asha-export-emblem asha-export-emblem-large" src="{{ asset('images/uc-asha/export-ok.svg') }}" alt="">
                    <h1>Ekspor Berhasil!</h1>
                    <p>File data kamu sudah siap dan dapat diunduh sekarang.</p>
                </header>
                <div class="asha-export-group asha-export-result">
                    @foreach ([
                        ['result-file', 'Nama File', $file->nama_file],
                        ['date', 'Tanggal Ekspor', Illuminate\Support\Carbon::parse($file->created_at)->locale('id')->translatedFormat('j M Y, H.i')],
                        ['size', 'Ukuran File', \Illuminate\Support\Number::fileSize($size)],
                    ] as [$icon, $label, $value])
                        <div class="asha-export-row">
                            <img src="{{ asset("images/uc-asha/export-$icon.svg") }}" alt="">
                            <div class="min-w-0 break-words"><strong>{{ $label }}</strong><small>{{ $value }}</small></div>
                        </div>
                    @endforeach
                </div>
                <div class="asha-footer space-y-5">
                    <a id="download-file" class="asha-primary" href="{{ route('ekspor-data.download', ['id' => $file->id]) }}">
                        <img src="{{ asset('images/uc-asha/export-download.svg') }}" alt=""> Unduh File
                    </a>
                    <a class="asha-outline" href="{{ route('home') }}">Kembali ke Home</a>
                </div>
                <dialog id="download-dialog" class="export-download-dialog" aria-labelledby="download-heading">
                    <form method="dialog">
                        <button aria-label="Tutup"><img src="{{ asset('images/uc-asha/export-close.svg') }}" alt=""></button>
                    </form>
                    <img class="asha-export-emblem" src="{{ asset('images/uc-asha/export-dialog-download.svg') }}" alt="">
                    <h2 id="download-heading">Mengunduh File...</h2>
                    <p id="download-message" role="status">File {{ $file->nama_file }} sedang diunduh.</p>
                    <progress max="100" aria-label="Progres unduhan"></progress>
                    <span id="download-percent"></span>
                </dialog>
            @else
                <a class="asha-export-back" href="{{ ($selecting ?? false) ? route('ekspor-data') : route('profile') }}"
                   aria-label="Kembali"><img src="{{ asset('images/uc-asha/export-back.svg') }}" alt=""></a>
                @if ($selecting ?? false)
                    <header class="asha-export-hero">
                        <img class="asha-export-emblem" src="{{ asset('images/uc-asha/export-select.svg') }}" alt="">
                        <h1>Pilih Jenis Data</h1>
                        <p>Tentukan data yang ingin kamu ekspor.</p>
                    </header>
                    <form id="export-form" method="post" action="{{ route('ekspor-data.process') }}" class="flex flex-1 flex-col">
                        @csrf
                        <fieldset class="asha-export-options">
                            <legend class="sr-only">Jenis data</legend>
                            @foreach ([
                                'chat' => ['chat', 'Chat', 'Riwayat percakapan dengan AI.'],
                                'jurnal' => ['journal', 'Jurnal', 'Catatan dan tulisan pribadimu.'],
                                'refleksi' => ['reflection', 'Refleksi', 'Hasil refleksi dan evaluasi diri.'],
                                'mood' => ['mood', 'Mood', 'Riwayat check-in emosimu.'],
                            ] as $key => [$icon, $label, $description])
                                <label class="asha-export-row">
                                    <input type="checkbox" name="jenis[]" value="{{ $key }}" @checked(in_array($key, (array) old('jenis', ['chat', 'jurnal', 'refleksi', 'mood'])))>
                                    <span class="export-check"><img src="{{ asset('images/uc-asha/export-check.svg') }}" alt=""></span>
                                    <img src="{{ asset("images/uc-asha/export-$icon.svg") }}" alt="">
                                    <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span>
                                </label>
                            @endforeach
                        </fieldset>
                        <fieldset class="asha-export-formats">
                            <legend class="font-bold">Pilih Format File</legend>
                            @foreach (['pdf' => 'PDF', 'csv' => 'CSV'] as $key => $label)
                                <label><input type="radio" name="format" value="{{ $key }}" @checked(old('format', 'pdf') === $key) required>
                                <span class="export-radio"><img src="{{ asset('images/uc-asha/export-radio.svg') }}" alt=""></span>
                                {{ $label }}</label>
                            @endforeach
                        </fieldset>
                        <p id="export-error" role="alert" class="asha-errors" hidden></p>
                        <div class="asha-footer"><button class="asha-primary">Ekspor Data</button></div>
                    </form>
                    <dialog id="export-progress" aria-labelledby="progress-heading">
                        <div class="export-illustration" aria-hidden="true">
                            <img src="{{ asset('images/uc-asha/export-track.svg') }}" alt="">
                            <img src="{{ asset('images/uc-asha/export-progress.svg') }}" alt="">
                            <img src="{{ asset('images/uc-asha/export-document.svg') }}" alt="">
                            <span><img src="{{ asset('images/uc-asha/export-process-download.svg') }}" alt=""></span>
                        </div>
                        <h2 id="progress-heading">Memproses Ekspor Data...</h2>
                        <p>Mohon tunggu sebentar, kami sedang menyiapkan file-mu.</p>
                    </dialog>
                @else
                    <header class="asha-export-hero">
                        <img class="asha-export-emblem" src="{{ asset('images/uc-asha/export-file.svg') }}" alt="">
                        <h1>Ekspor Data</h1>
                        <p>Unduh data pribadimu, seperti riwayat chat, jurnal, refleksi, dan mood.</p>
                    </header>
                    <div class="asha-export-group">
                        <div class="asha-export-row">
                            <img src="{{ asset('images/uc-asha/export-shield.svg') }}" alt="">
                            <div><strong>Privasi Terjaga</strong><small>File hanya dapat diunduh dari akunmu.</small></div>
                        </div>
                        <div class="asha-export-row">
                            <img src="{{ asset('images/uc-asha/export-layers.svg') }}" alt="">
                            <div><strong>Format Data</strong><small>Tersedia dalam format PDF atau CSV.</small></div>
                        </div>
                    </div>
                    <div class="asha-footer"><a class="asha-primary" href="{{ route('ekspor-data', ['step' => 'pilih']) }}">Mulai Ekspor</a></div>
                @endif
            @endisset
        </div>
    </div>
@endsection

@push('scripts')
    @if ($selecting ?? false)
        <script>
            const exportForm = document.querySelector('#export-form');
            const progressDialog = document.querySelector('#export-progress');
            const exportError = document.querySelector('#export-error');
            progressDialog.addEventListener('cancel', event => event.preventDefault());
            exportForm.addEventListener('submit', event => {
                if (!exportForm.querySelector('input[type="checkbox"]:checked')) {
                    event.preventDefault();
                    exportError.textContent = 'Pilih minimal satu jenis data.';
                    exportError.hidden = false;
                    return;
                }
                exportError.hidden = true;
                progressDialog.showModal();
            });
            window.addEventListener('pageshow', () => progressDialog.close());
        </script>
    @elseif (isset($file))
        <script>
            const download = document.querySelector('#download-file');
            const dialog = document.querySelector('#download-dialog');
            const message = document.querySelector('#download-message');
            const heading = document.querySelector('#download-heading');
            const progress = dialog.querySelector('progress');
            const percent = document.querySelector('#download-percent');
            const filename = @js($file->nama_file);

            download.addEventListener('click', async event => {
                event.preventDefault();
                if (download.hasAttribute('aria-busy')) return;
                download.setAttribute('aria-busy', 'true');
                heading.textContent = 'Mengunduh File...';
                message.textContent = 'File ' + filename + ' sedang diunduh.';
                progress.removeAttribute('value');
                progress.hidden = false;
                percent.textContent = '';
                dialog.showModal();
                try {
                    const response = await fetch(download.href, { cache: 'no-store' });
                    if (response.redirected) {
                        window.location.assign(response.url);
                        return;
                    }
                    if (!response.ok || !response.headers.get('Content-Disposition')?.includes('attachment')) {
                        throw new Error();
                    }
                    const file = await response.blob();
                    const link = document.createElement('a');
                    link.href = URL.createObjectURL(file);
                    link.download = filename;
                    link.click();
                    setTimeout(() => URL.revokeObjectURL(link.href), 30000);
                    progress.value = 100;
                    percent.textContent = '100%';
                    heading.textContent = 'Unduhan selesai';
                    message.textContent = 'File ' + filename + ' siap disimpan.';
                } catch {
                    progress.hidden = true;
                    heading.textContent = 'Unduhan gagal';
                    message.textContent = 'Tutup dialog dan coba unduh lagi.';
                } finally {
                    download.removeAttribute('aria-busy');
                }
            });
        </script>
    @endif
@endpush
