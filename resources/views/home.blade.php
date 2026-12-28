@extends('layouts.app')

@section('title', 'Home - Cerita Kita')

@push('styles')
    @vite('resources/css/pages/home.css')
@endpush

@section('content')

<section class="home-page">
    <div class="home-container">
        <header class="home-header">
            <h1 class="home-greeting">
                Halo, {{ auth()->check() ? explode(' ', auth()->user()->nama)[0] : 'Teman' }}!
            </h1>
            <div class="home-streak">
                <img
                    src="{{ asset('icons/streak.svg') }}"
                    alt=""
                >
                <span id="home-streak-text">{{ $streak }} Days Streak</span>
            </div>
        </header>
        <div class="home-content">
            <section class="home-mood-section">
                <h2 class="home-section-title">
                    Apa kabarmu hari ini?
                </h2>
                <div class="home-mood-list">
                    @foreach ($skalaMood as $skala)
                        <button
                            type="button"
                            @class(['home-mood-option', 'selected' => $catatanHariIni?->skala_id === $skala->id])
                            data-mood="{{ $skala->nilai }}"
                            data-skala-id="{{ $skala->id }}"
                            aria-pressed="{{ $catatanHariIni?->skala_id === $skala->id ? 'true' : 'false' }}"
                        >
                            <span class="home-mood-icon">
                                <img
                                    src="{{ asset('icons/emoji' . $skala->nilai . '.svg') }}"
                                    alt=""
                                >
                            </span>
                            <span class="home-mood-label">
                                {{ $skala->deskripsi }}
                            </span>
                        </button>
                    @endforeach
                </div>
                <div class="home-mood-tags">
                    @foreach ($labelUtama as $label)
                        <button
                            type="button"
                            @class(['home-mood-tag', 'selected' => in_array($label->id, $labelHariIni)])
                            data-label-id="{{ $label->id }}"
                            aria-pressed="{{ in_array($label->id, $labelHariIni) ? 'true' : 'false' }}"
                        >
                            {{ $label->nama }}
                        </button>
                    @endforeach
                    <button
                        type="button"
                        class="home-mood-tag"
                        id="add-mood-tag"
                        aria-label="Lihat label emosi lainnya"
                        aria-haspopup="dialog"
                        aria-controls="home-mood-dialog"
                    >
                        <img
                            src="{{ asset('icons/plus.svg') }}"
                            alt=""
                            width="16"
                            height="16"
                        >
                    </button>
                </div>
                <p
                    id="home-selected-extra"
                    class="home-selected-extra"
                    aria-live="polite"
                    hidden
                ></p>
                <dialog
                    id="home-mood-dialog"
                    class="home-mood-dialog"
                    aria-labelledby="home-mood-dialog-title"
                >
                    <div class="home-mood-dialog-content">
                        <div class="home-mood-dialog-header">
                            <div>
                                <h3 id="home-mood-dialog-title">
                                    Pilih Emosi Lainnya
                                </h3>
                                <p>
                                    Kamu bisa memilih lebih dari satu emosi.
                                </p>
                            </div>
                            <button
                                type="button"
                                id="close-mood-dialog"
                                class="home-mood-dialog-close"
                                aria-label="Tutup pilihan emosi"
                            >
                                &times;
                            </button>
                        </div>
                        <div class="home-mood-dialog-tags">
                            @foreach ($labelLainnya as $label)
                                <button
                                    type="button"
                                    @class(['home-mood-tag home-extra-mood-tag', 'selected' => in_array($label->id, $labelHariIni)])
                                    data-label-id="{{ $label->id }}"
                                    aria-pressed="{{ in_array($label->id, $labelHariIni) ? 'true' : 'false' }}"
                                >
                                    {{ $label->nama }}
                                </button>
                            @endforeach
                        </div>
                        <button
                            type="button"
                            id="finish-mood-dialog"
                            class="home-mood-dialog-done"
                        >
                            Selesai
                        </button>
                    </div>
                </dialog>
                <button
                    type="button"
                    id="home-checkin-button"
                    class="home-checkin-button"
                >
                    {{ $catatanHariIni ? 'Perbarui check in' : 'Check in' }}
                </button>
                <p
                    id="home-checkin-feedback"
                    role="status"
                    aria-live="polite"
                    class="mt-2 text-center text-xs text-gray-500"
                ></p>
            </section>
            <section class="home-chart-section">
                <h2 class="home-section-title">
                    Tren Emosimu Minggu Ini
                </h2>
                <div
                    class="home-chart"
                    role="img"
                    aria-label="Contoh grafik emosi mingguan dari Senin sampai Minggu"
                >
                    <div class="home-chart-scale" aria-hidden="true">
                        @for ($i = 5; $i >= 1; $i--)
                            <img
                                src="{{ asset('icons/emoji' . $i . '.svg') }}"
                                alt=""
                            >
                        @endfor
                    </div>
                    <div class="home-chart-bars" id="home-chart-bars"></div>
                </div>
                <p
                    class="home-chart-description"
                    id="home-chart-description"
                    aria-live="polite"
                >
                    Memuat tren emosimu&hellip;
                </p>
            </section>
            <section class="home-breathing-section">
            <a
                href="{{ route('breathing-space') }}"
                class="home-breathing-card"
                aria-label="Masuk ke Breathing Space"
            >
                <img
                    src="{{ asset('images/breathing_space2.png') }}"
                    alt=""
                    class="home-breathing-image"
                >
                <h2 class="home-breathing-title">
                    Breathing Space
                </h2>
            </a>
            </section>
            <form
                method="POST"
                action="{{ route('logout') }}"
                class="logout-form"
            >
                @csrf
                <button type="submit" class="logout-button">
                    Keluar
                </button>
            </form>
        </div>
        <nav
            class="home-bottom-nav"
            aria-label="Navigasi utama"
        >
            <a
                href="{{ route('home') }}"
                class="home-nav-item active"
                aria-current="page"
            >
                <img
                    src="{{ asset('icons/home.svg') }}"
                    alt=""
                >
                <span>Home</span>
            </a>
            <a
                href="{{ route('psikolog') }}"
                class="home-nav-item"
            >
                <img
                    src="{{ asset('icons/psikolog.svg') }}"
                    alt=""
                >
                <span>Psikolog</span>
            </a>
            <a
                href="{{ route('chat-option') }}"
                class="home-nav-item"
            >
                <img
                    src="{{ asset('icons/chat.svg') }}"
                    alt=""
                >
                <span>Chat</span>
            </a>    
            <a
                href="{{ route('journal') }}"
                class="home-nav-item"
            >
                <img
                    src="{{ asset('icons/journal.svg') }}"
                    alt=""
                >
                <span>Journal</span>
            </a> 
            <a
                href="{{ route('profile') }}"
                class="home-nav-item"
            >
                <img
                    src="{{ asset('icons/profile.svg') }}"
                    alt=""
                >
                <span>Profile</span>
            </a>
        </nav>
    </div>
</section>
@include('components.modal-checkin')

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const urlCheckIn = "{{ route('moods.store') }}";
    const urlTren = "{{ route('moods.weekly-trend') }}";
    const sudahLogin = @json(auth()->check());
    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        .getAttribute('content');

    const moodOptions =
        document.querySelectorAll('.home-mood-option');
    const semuaLabel =
        document.querySelectorAll('.home-mood-tag[data-label-id]');
    const checkinButton =
        document.getElementById('home-checkin-button');
    const feedback =
        document.getElementById('home-checkin-feedback');
    const streakText =
        document.getElementById('home-streak-text');
    const addMoodTagButton =
        document.getElementById('add-mood-tag');
    const checkinModal =
        document.getElementById('checkin-modal');
    const checkinModalClose =
        document.getElementById('checkin-modal-close');
    const moodDialog =
        document.getElementById('home-mood-dialog');
    const closeMoodDialog =
        document.getElementById('close-mood-dialog');
    const finishMoodDialog =
        document.getElementById('finish-mood-dialog');
    const selectedExtraText =
        document.getElementById('home-selected-extra');
    const chartBars =
        document.getElementById('home-chart-bars');
    const chartDescription =
        document.getElementById('home-chart-description');

    let skalaTerpilih =
        document.querySelector('.home-mood-option.selected')?.dataset.skalaId ?? null;
    let previousFocus = null;

    moodOptions.forEach(function (option) {
        option.addEventListener('click', function () {
            moodOptions.forEach(function (item) {
                item.classList.remove('selected');
                item.setAttribute('aria-pressed', 'false');
            });
            option.classList.add('selected');
            option.setAttribute('aria-pressed', 'true');
            skalaTerpilih = option.dataset.skalaId;
            feedback.textContent = '';
        });
    });

    // Satu catatan mood boleh punya lebih dari satu label emosi,
    // sesuai tabel catatan_mood_label_emosi.
    semuaLabel.forEach(function (tag) {
        tag.addEventListener('click', function () {
            const terpilih = tag.classList.toggle('selected');
            tag.setAttribute('aria-pressed', String(terpilih));
            perbaruiLabelTerpilih();
            feedback.textContent = '';
        });
    });

    function labelTerpilih() {
        return Array.from(
            document.querySelectorAll(
                '.home-mood-tag[data-label-id].selected'
            )
        ).map(function (tag) {
            return Number(tag.dataset.labelId);
        });
    }

    function perbaruiLabelTerpilih() {
        const tambahan = Array.from(
            document.querySelectorAll('.home-extra-mood-tag.selected')
        ).map(function (tag) {
            return tag.textContent.trim();
        });
        if (tambahan.length > 0) {
            selectedExtraText.hidden = false;
            selectedExtraText.textContent =
                'Emosi tambahan: ' + tambahan.join(', ');
        } else {
            selectedExtraText.hidden = true;
            selectedExtraText.textContent = '';
        }
    }

    addMoodTagButton.addEventListener('click', function () {
        moodDialog.showModal();
    });
    closeMoodDialog.addEventListener('click', function () {
        moodDialog.close();
    });
    finishMoodDialog.addEventListener('click', function () {
        moodDialog.close();
    });

    function openCheckinModal() {
        previousFocus = document.activeElement;
        checkinModal.hidden = false;
        document.body.style.overflow = 'hidden';
        checkinModalClose.focus();
    }
    function closeCheckinModal() {
        checkinModal.hidden = true;
        document.body.style.overflow = '';
        if (previousFocus) {
            previousFocus.focus();
        }
    }

    checkinButton.addEventListener('click', function () {
        if (!sudahLogin) {
            feedback.textContent =
                'Login dengan akunmu untuk menyimpan check-in.';
            return;
        }
        if (!skalaTerpilih) {
            feedback.textContent =
                'Silakan pilih skala moodmu terlebih dahulu.';
            return;
        }
        const label = labelTerpilih();
        if (label.length === 0) {
            feedback.textContent =
                'Silakan pilih minimal satu label emosi.';
            return;
        }

        checkinButton.disabled = true;
        feedback.textContent = 'Menyimpan...';

        fetch(urlCheckIn, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                skala_id: skalaTerpilih,
                label_emosi_id: label
            })
        }).then(function (response) {
            return response.json().then(function (hasil) {
                return { ok: response.ok, hasil: hasil };
            });
        }).then(function (balasan) {
            if (!balasan.ok) {
                feedback.textContent =
                    balasan.hasil.pesan ||
                    balasan.hasil.message ||
                    'Check in gagal disimpan.';
                checkinButton.disabled = false;
                return;
            }
            feedback.textContent = '';
            streakText.textContent =
                balasan.hasil.streak + ' Days Streak';
            checkinButton.textContent = 'Perbarui check in';
            checkinButton.disabled = false;
            openCheckinModal();
            muatTren();
        }).catch(function () {
            feedback.textContent =
                'Tidak bisa terhubung ke server.';
            checkinButton.disabled = false;
        });
    });

    checkinModalClose.addEventListener('click', function () {
        closeCheckinModal();
    });
    checkinModal.addEventListener('click', function (event) {
        if (event.target === checkinModal) {
            closeCheckinModal();
        }
    });
    document.addEventListener('keydown', function (event) {
        if (checkinModal.hidden) {
            return;
        }
        if (event.key === 'Escape') {
            closeCheckinModal();
            return;
        }
        if (event.key === 'Tab') {
            event.preventDefault();
            checkinModalClose.focus();
        }
    });

    function gambarGrafik(harian) {
        chartBars.innerHTML = '';
        harian.forEach(function (hari) {
            const kolom = document.createElement('div');
            kolom.className = 'home-chart-day';

            if (hari.nilai !== null) {
                const batang = document.createElement('span');
                batang.className = 'home-chart-bar';
                batang.style.height =
                    Math.round(hari.nilai * 21) + 'px';
                kolom.appendChild(batang);
            }

            const label = document.createElement('span');
            label.className = 'home-chart-day-label';
            label.textContent = hari.hari;
            kolom.appendChild(label);

            chartBars.appendChild(kolom);
        });
    }

    function muatTren() {
        fetch(urlTren, {
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('gagal');
            }
            return response.json();
        }).then(function (tren) {
            gambarGrafik(tren.harian);
            chartDescription.textContent = tren.ringkasan;
        }).catch(function () {
            chartDescription.textContent =
                'Tren emosi belum bisa ditampilkan.';
        });
    }

    perbaruiLabelTerpilih();
    if (sudahLogin) {
        muatTren();
    } else {
        gambarGrafik(['S', 'S', 'R', 'K', 'J', 'S', 'M'].map(function (hari) {
            return { hari: hari, nilai: null };
        }));
        chartDescription.textContent =
            'Login dengan akunmu untuk melihat tren emosi.';
    }
});
</script>

@endpush
