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
                <p class="decision-summary-step">
                    Langkah 2 dari 3
                </p>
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
                @if ($opsi->count() < 2)
                    <p class="decision-summary-notice" role="status">
                        Ringkasan belum lengkap. Isi dua pilihan
                        pertimbangan terlebih dahulu.
                    </p>
                    <div class="decision-summary-actions">
                        <a
                            href="{{ route('decision-summary', ['sesi' => $sesi->id, 'edit' => 1]) }}"
                            class="decision-summary-button"
                        >
                            Isi Pertimbangan
                        </a>
                    </div>
                @else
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
                                $daftarKelebihan = array_values(
                                    array_filter(
                                        array_map('trim', $poinKelebihan),
                                        fn (string $poin): bool => $poin !== ''
                                    )
                                );
                                $daftarKekurangan = array_values(
                                    array_filter(
                                        array_map('trim', $poinKekurangan),
                                        fn (string $poin): bool => $poin !== ''
                                    )
                                );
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
                                    @if ($daftarKelebihan === [])
                                        <p class="decision-summary-points">
                                            Belum ada kelebihan yang ditulis.
                                        </p>
                                    @else
                                        <ul class="decision-summary-points">
                                            @foreach ($daftarKelebihan as $poin)
                                                <li>{{ $poin }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                                <div class="decision-summary-section">
                                    <h4
                                        class="decision-summary-section-title negative"
                                    >
                                        Kekurangan
                                    </h4>
                                    @if ($daftarKekurangan === [])
                                        <p class="decision-summary-points">
                                            Belum ada kekurangan yang ditulis.
                                        </p>
                                    @else
                                        <ul class="decision-summary-points">
                                            @foreach ($daftarKekurangan as $poin)
                                                <li>{{ $poin }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <div class="decision-summary-actions">
                        <a
                            href="{{ route('action-plan', ['from' => 'summary', 'sesi' => $sesi->id]) }}"
                            class="decision-summary-button"
                        >
                            Lanjut
                        </a>
                        <a
                            href="{{ route('decision-summary', ['sesi' => $sesi->id, 'edit' => 1]) }}"
                            class="decision-summary-edit-link"
                        >
                            Ubah pertimbangan
                        </a>
                    </div>
                @endif
            @else
                <h2 class="decision-summary-title">
                    Timbang Keputusan
                </h2>
                <p class="decision-summary-intro">
                    Tuliskan dua pilihan yang sedang kamu timbang
                    beserta kelebihan dan kekurangannya.
                </p>
                @if ($daftarKategori->isEmpty())
                    <p class="decision-summary-notice" role="status">
                        Belum ada kategori keputusan pada database,
                        sehingga pertimbangan belum dapat diproses.
                        Hubungi pengelola atau coba lagi nanti.
                    </p>
                @endif
                <div
                    class="decision-summary-error-box"
                    id="decision-summary-error-box"
                    role="alert"
                    @if ($errors->any())
                    @else
                        hidden
                    @endif
                >
                    <p class="decision-summary-error-box-title">
                        Pertimbangan belum dapat diproses.
                    </p>
                    <ul
                        class="decision-summary-error-list"
                        id="decision-summary-error-list"
                    >
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
                <form
                    class="decision-summary-form"
                    method="POST"
                    action="{{ route('decisions.options', ['id' => $sesi->id]) }}"
                    novalidate
                >
                    @csrf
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
                            required
                            @error('kategori_id') aria-invalid="true" aria-describedby="kategori_id_error" @enderror
                            @if ($daftarKategori->isEmpty()) disabled @endif
                        >
                            <option value="" disabled @selected(old('kategori_id', $sesi->kategori_id) === null || old('kategori_id', $sesi->kategori_id) === '')>
                                Pilih kategori
                            </option>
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
                        @if ($daftarKategori->isEmpty()) disabled @endif
                    >
                        Proses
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

            if (!form) {
                return;
            }

            const submitButton = form.querySelector(
                'button[type="submit"]'
            );
            const defaultLabel = submitButton
                ? submitButton.textContent.trim()
                : '';
            const statusBox = document.getElementById(
                'decision-summary-status'
            );
            const errorBox = document.getElementById(
                'decision-summary-error-box'
            );
            const errorList = document.getElementById(
                'decision-summary-error-list'
            );

            const fieldDariKey = function (key) {
                const opsi = key.match(
                    /^opsi\.(\d+)\.(nama|kelebihan|kekurangan)$/
                );

                if (opsi) {
                    return document.getElementById(
                        'opsi_' + opsi[1] + '_' + opsi[2]
                    );
                }

                if (key === 'kategori_id') {
                    return document.getElementById('kategori_id');
                }

                return null;
            };

            const sembunyikanKesalahan = function () {
                if (errorBox) {
                    errorBox.hidden = true;
                }

                if (errorList) {
                    errorList.replaceChildren();
                }

                form.querySelectorAll('[aria-invalid="true"]')
                    .forEach(function (field) {
                        field.removeAttribute('aria-invalid');
                    });
            };

            const tampilkanKesalahan = function (pesan, daftar) {
                if (!errorBox || !errorList) {
                    return;
                }

                const messages = Array.isArray(daftar) && daftar.length
                    ? daftar
                    : [pesan];

                errorList.replaceChildren();

                messages.forEach(function (isi) {
                    const item = document.createElement('li');
                    item.textContent = isi;
                    errorList.appendChild(item);
                });

                errorBox.hidden = false;
            };

            const setBusy = function (busy) {
                if (!submitButton) {
                    return;
                }

                submitButton.disabled = busy;
                submitButton.textContent = busy
                    ? 'Memproses…'
                    : defaultLabel;

                if (busy) {
                    submitButton.setAttribute('aria-busy', 'true');
                } else {
                    submitButton.removeAttribute('aria-busy');
                }
            };

            form.addEventListener('submit', async function (event) {
                event.preventDefault();

                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }

                sembunyikanKesalahan();
                setBusy(true);

                if (statusBox) {
                    statusBox.textContent =
                        'Memproses pertimbangan, mohon tunggu.';
                }

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(form),
                        credentials: 'same-origin',
                    });

                    if (response.redirected) {
                        window.location.assign(response.url);
                        return;
                    }

                    const contentType =
                        response.headers.get('content-type') || '';
                    const data = contentType.includes('application/json')
                        ? await response.json()
                        : null;

                    if (response.ok && data && data.success) {
                        if (statusBox) {
                            statusBox.textContent =
                                'Rekomendasi langkah berhasil disusun.';
                        }

                        window.location.assign(
                            data.redirect || window.location.href
                        );
                        return;
                    }

                    if (response.status === 422 && data && data.errors) {
                        const daftar = Object.values(data.errors)
                            .flat()
                            .filter(function (isi) {
                                return typeof isi === 'string';
                            });

                        tampilkanKesalahan(
                            'Kategori dan minimal dua opsi '
                                + 'pertimbangan wajib diisi.',
                            daftar
                        );

                        Object.keys(data.errors).forEach(function (key) {
                            const field = fieldDariKey(key);

                            if (field) {
                                field.setAttribute('aria-invalid', 'true');
                            }
                        });

                        const pertama = Object.keys(data.errors)
                            .map(fieldDariKey)
                            .find(function (field) {
                                return field !== null;
                            });

                        if (pertama) {
                            pertama.focus();
                        }

                        if (statusBox) {
                            statusBox.textContent =
                                'Pertimbangan belum dapat diproses.';
                        }

                        return;
                    }

                    tampilkanKesalahan(
                        (data && (data.message || data.error))
                            || 'Pertimbangan gagal diproses. '
                                + 'Silakan coba lagi.'
                    );

                    if (statusBox) {
                        statusBox.textContent =
                            'Pertimbangan belum dapat diproses.';
                    }
                } catch (error) {
                    tampilkanKesalahan(
                        'Tidak dapat menghubungi server. '
                            + 'Periksa koneksi lalu coba lagi.'
                    );

                    if (statusBox) {
                        statusBox.textContent =
                            'Pertimbangan belum dapat diproses.';
                    }
                } finally {
                    setBusy(false);
                }
            });

            window.addEventListener('pageshow', function () {
                setBusy(false);
            });
        });
    </script>
@endpush
