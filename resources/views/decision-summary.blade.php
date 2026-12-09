@extends('layouts.app')

@section('title', 'Timbang & Putuskan - CeritaKita')

@push('styles')
    @vite('resources/css/pages/decision-summary.css')
@endpush

@section('content')

<section class="decision-summary-page">
    <div class="decision-summary-container">
        <header class="decision-summary-header">
            <a
                href="{{ route('decision') }}"
                class="decision-summary-back"
                aria-label="Kembali ke Pilih Kategori"
            >
                <img
                    src="{{ asset('icons/arrow_back.svg') }}"
                    alt=""
                >
            </a>
            <h1>Timbang &amp; Putuskan</h1>
        </header>
        <div class="decision-summary-content">
            <p
                id="decision-summary-status"
                class="sr-only"
                role="status"
                aria-live="polite"
            ></p>
            @if ($sesi === null)
                <div class="decision-summary-empty">
                    <h2 class="decision-summary-title">
                        Belum Ada Sesi
                    </h2>
                    <p class="decision-summary-empty-text">
                        Sesi Decision Support belum dimulai.
                        Mulai dari halaman Decision &amp; Crisis
                        Support untuk menimbang keputusanmu.
                    </p>
                    <a
                        href="{{ route('decision') }}"
                        class="decision-summary-button"
                    >
                        Mulai Decision Support
                    </a>
                </div>
            @elseif ($mode === 'ringkasan')
                <h2 class="decision-summary-title">
                    Ringkasan Pertimbangan
                </h2>
                @if (session('status'))
                    <p
                        class="decision-summary-notice success"
                        role="status"
                        aria-live="polite"
                    >
                        {{ session('status') }}
                    </p>
                @endif
                <div class="decision-summary-list">
                    @foreach ($opsi as $item)
                        @php
                            $poinKelebihan = preg_split(
                                '/\r\n|\n|\r/',
                                (string) $item->kelebihan
                            ) ?: [];
                            $poinKekurangan = preg_split(
                                '/\r\n|\n|\r/',
                                (string) $item->kekurangan
                            ) ?: [];
                        @endphp
                        <article
                            class="decision-summary-card"
                            aria-labelledby="ringkasan-pilihan-{{ $item->urutan }}"
                        >
                            <p class="decision-summary-option-label">
                                Pilihan {{ $item->urutan }}
                            </p>
                            <h3
                                id="ringkasan-pilihan-{{ $item->urutan }}"
                                class="decision-summary-option-title"
                            >
                                {{ $item->nama }}
                            </h3>
                            <div class="decision-summary-section">
                                <h4
                                    class="decision-summary-section-title positive"
                                >
                                    Kelebihan
                                </h4>
                                <ul class="decision-summary-points">
                                    @foreach (array_filter(array_map('trim', $poinKelebihan)) as $poin)
                                        <li>{{ $poin }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="decision-summary-section">
                                <h4
                                    class="decision-summary-section-title negative"
                                >
                                    Kekurangan
                                </h4>
                                <ul class="decision-summary-points">
                                    @foreach (array_filter(array_map('trim', $poinKekurangan)) as $poin)
                                        <li>{{ $poin }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="decision-summary-actions">
                    <a
                        href="{{ route('decision-summary', ['sesi' => $sesi->id, 'edit' => 1]) }}"
                        class="decision-summary-button secondary"
                    >
                        Ubah
                    </a>
                    <a
                        href="{{ route('action-plan', ['from' => 'summary']) }}"
                        class="decision-summary-button"
                    >
                        Lanjut
                    </a>
                </div>
            @else
                <h2 class="decision-summary-title">
                    Timbang Keputusan
                </h2>
                <p class="decision-summary-intro">
                    Tuliskan dua pilihan yang sedang kamu timbang
                    beserta kelebihan dan kekurangannya.
                </p>
                @if ($daftarKategori->isEmpty())
                    <p class="decision-summary-notice">
                        Belum ada kategori keputusan pada database.
                        Kamu tetap dapat menyimpan pertimbangan
                        tanpa kategori.
                    </p>
                @endif
                @if ($errors->any())
                    <div
                        class="decision-summary-error-box"
                        role="alert"
                    >
                        <p class="decision-summary-error-box-title">
                            Pertimbangan belum dapat disimpan.
                        </p>
                        <p>
                            Periksa kembali isian yang ditandai.
                        </p>
                    </div>
                @endif
                <form
                    class="decision-summary-form"
                    method="POST"
                    action="{{ route('decision-summary.store') }}"
                >
                    @csrf
                    <input
                        type="hidden"
                        name="sesi_id"
                        value="{{ $sesi->id }}"
                    >
                    <div class="decision-summary-field">
                        <label
                            class="decision-summary-label"
                            for="kategori_id"
                        >
                            Kategori Keputusan
                        </label>
                        <select
                            class="decision-summary-select"
                            id="kategori_id"
                            name="kategori_id"
                            @error('kategori_id') aria-invalid="true" aria-describedby="kategori_id_error" @enderror
                        >
                            <option value="">Tanpa kategori</option>
                            @foreach ($daftarKategori as $kategori)
                                <option
                                    value="{{ $kategori->id }}"
                                    @selected((string) old('kategori_id', $sesi->kategori_id) === (string) $kategori->id)
                                >
                                    {{ $kategori->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('kategori_id')
                            <p
                                class="decision-summary-error"
                                id="kategori_id_error"
                            >
                                {{ $message }}
                            </p>
                        @enderror
                    </div>
                    @for ($i = 1; $i <= 2; $i++)
                        @php
                            $namaField = 'opsi.' . $i . '.nama';
                            $kelebihanField = 'opsi.' . $i . '.kelebihan';
                            $kekuranganField = 'opsi.' . $i . '.kekurangan';
                        @endphp
                        <fieldset class="decision-summary-card">
                            <legend class="decision-summary-option-label">
                                Pilihan {{ $i }}
                            </legend>
                            <div class="decision-summary-field">
                                <label
                                    class="decision-summary-label"
                                    for="opsi_{{ $i }}_nama"
                                >
                                    Nama Pilihan
                                </label>
                                <input
                                    class="decision-summary-input"
                                    id="opsi_{{ $i }}_nama"
                                    type="text"
                                    name="opsi[{{ $i }}][nama]"
                                    value="{{ old('opsi.' . $i . '.nama', $nilaiOpsi[$i]['nama']) }}"
                                    maxlength="150"
                                    autocomplete="off"
                                    required
                                    @if ($errors->has($namaField)) aria-invalid="true" aria-describedby="opsi_{{ $i }}_nama_error" @endif
                                >
                                @error($namaField)
                                    <p
                                        class="decision-summary-error"
                                        id="opsi_{{ $i }}_nama_error"
                                    >
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                            <div class="decision-summary-field">
                                <label
                                    class="decision-summary-label"
                                    for="opsi_{{ $i }}_kelebihan"
                                >
                                    Kelebihan Pilihan {{ $i }}
                                </label>
                                <p
                                    class="decision-summary-hint"
                                    id="opsi_{{ $i }}_kelebihan_hint"
                                >
                                    Tulis satu poin per baris.
                                </p>
                                <textarea
                                    class="decision-summary-textarea"
                                    id="opsi_{{ $i }}_kelebihan"
                                    name="opsi[{{ $i }}][kelebihan]"
                                    maxlength="5000"
                                    aria-describedby="opsi_{{ $i }}_kelebihan_hint{{ $errors->has($kelebihanField) ? ' opsi_' . $i . '_kelebihan_error' : '' }}"
                                    required
                                    @if ($errors->has($kelebihanField)) aria-invalid="true" @endif
                                >{{ old('opsi.' . $i . '.kelebihan', $nilaiOpsi[$i]['kelebihan']) }}</textarea>
                                @error($kelebihanField)
                                    <p
                                        class="decision-summary-error"
                                        id="opsi_{{ $i }}_kelebihan_error"
                                    >
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                            <div class="decision-summary-field">
                                <label
                                    class="decision-summary-label"
                                    for="opsi_{{ $i }}_kekurangan"
                                >
                                    Kekurangan Pilihan {{ $i }}
                                </label>
                                <p
                                    class="decision-summary-hint"
                                    id="opsi_{{ $i }}_kekurangan_hint"
                                >
                                    Tulis satu poin per baris.
                                </p>
                                <textarea
                                    class="decision-summary-textarea"
                                    id="opsi_{{ $i }}_kekurangan"
                                    name="opsi[{{ $i }}][kekurangan]"
                                    maxlength="5000"
                                    aria-describedby="opsi_{{ $i }}_kekurangan_hint{{ $errors->has($kekuranganField) ? ' opsi_' . $i . '_kekurangan_error' : '' }}"
                                    required
                                    @if ($errors->has($kekuranganField)) aria-invalid="true" @endif
                                >{{ old('opsi.' . $i . '.kekurangan', $nilaiOpsi[$i]['kekurangan']) }}</textarea>
                                @error($kekuranganField)
                                    <p
                                        class="decision-summary-error"
                                        id="opsi_{{ $i }}_kekurangan_error"
                                    >
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </fieldset>
                    @endfor
                    <button
                        type="submit"
                        class="decision-summary-button"
                    >
                        Simpan Pertimbangan
                    </button>
                </form>
            @endif
        </div>
    </div>
</section>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.querySelector(
                '.decision-summary-form'
            );
            const statusBox = document.getElementById(
                'decision-summary-status'
            );

            if (!form) {
                return;
            }

            const submitButton = form.querySelector(
                'button[type="submit"]'
            );
            const defaultLabel = submitButton
                ? submitButton.textContent.trim()
                : '';

            form.addEventListener('submit', function () {
                if (!form.checkValidity()) {
                    return;
                }

                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.setAttribute('aria-busy', 'true');
                    submitButton.textContent = 'Menyimpan…';
                }

                if (statusBox) {
                    statusBox.textContent =
                        'Menyimpan pertimbangan, mohon tunggu.';
                }
            });

            window.addEventListener('pageshow', function () {
                if (!submitButton) {
                    return;
                }

                submitButton.disabled = false;
                submitButton.removeAttribute('aria-busy');
                submitButton.textContent = defaultLabel;
            });
        });
    </script>
@endpush
